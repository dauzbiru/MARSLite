<?php

namespace App\Services\Sync;

use App\Models\MonitoringReport;
use App\Models\PraMonitoringReport;
use App\Models\ReMonitoringReport;
use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PrimarySyncClient
{
    public function isConfigured(): bool
    {
        return $this->baseUrl() !== '' && $this->token() !== '';
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.mars_primary.url', ''), '/');
    }

    public function ping(): array
    {
        $response = $this->http()->get($this->baseUrl().'/api/sync/ping');
        $response->throw();

        return $response->json() ?? [];
    }

    /**
     * Tarik master data dari server utama MARS dan simpan dengan ID yang sama.
     *
     * @return array<string, int>
     */
    public function pullMaster(): array
    {
        $response = $this->http()->get($this->baseUrl().'/api/sync/master');
        $response->throw();
        $data = $response->json();

        $tables = [
            'users',
            'gerais',
            'categories',
            'items',
            'criteria',
            'semester_periods',
            'penjelasan_formulir',
            'pgs',
            'ai_finding_standards',
        ];

        $counts = [];

        DB::transaction(function () use ($tables, $data, &$counts) {
            foreach ($tables as $table) {
                $rows = $data[$table] ?? [];
                $counts[$table] = count($rows);

                if ($rows === []) {
                    continue;
                }

                $allowedColumns = array_flip(Schema::getColumnListing($table));

                // Hapus baris yang sudah tidak ada di server utama agar referensi bersih,
                // lalu upsert dengan ID asli dari server utama.
                $ids = array_column($rows, 'id');
                DB::table($table)->whereNotIn('id', $ids)->delete();

                foreach (array_chunk($rows, 200) as $chunk) {
                    $normalized = array_map(
                        fn ($row) => $this->normalizeRow(array_intersect_key((array) $row, $allowedColumns)),
                        $chunk
                    );
                    DB::table($table)->upsert($normalized, ['id']);
                }
            }

            if (Schema::hasTable('synced_monitoring_periods') && array_key_exists('existing_monitoring_periods', $data)) {
                $existingPeriods = $data['existing_monitoring_periods'] ?? [];
                $counts['existing_monitoring_periods'] = count($existingPeriods);
                DB::table('synced_monitoring_periods')->delete();

                $periodRows = [];
                foreach ($existingPeriods as $row) {
                    $geraiId = (int) ($row['gerai_id'] ?? 0);
                    $label = trim((string) ($row['periode_label'] ?? ''));
                    if ($geraiId > 0 && $label !== '') {
                        $periodRows[] = [
                            'gerai_id' => $geraiId,
                            'periode_label' => $label,
                        ];
                    }
                }

                foreach (array_chunk($periodRows, 400) as $chunk) {
                    DB::table('synced_monitoring_periods')->insertOrIgnore($chunk);
                }
            }
        });

        return $counts;
    }

    /**
     * Kirim semua laporan yang sudah disubmit tetapi belum tersinkron ke server utama.
     *
     * @return array{synced: int, failed: int, errors: array<int, string>}
     */
    public function pushPendingReports(?int $onlyUserId = null): array
    {
        $targets = [
            'monitoring' => MonitoringReport::withoutGlobalScope('no_pairing'),
            'pra-monitoring' => PraMonitoringReport::withoutGlobalScope('no_pairing'),
            're-monitoring' => ReMonitoringReport::query(),
        ];

        $synced = 0;
        $failed = 0;
        $errors = [];

        foreach ($targets as $reportType => $query) {
            $reports = $query->whereNotNull('submit_at')
                ->whereNull('synced_at')
                ->when($onlyUserId !== null, fn ($q) => $q->where('user_id', $onlyUserId))
                ->with(['results', 'temuanGeraiBlocks.photos'])
                ->orderBy('id')
                ->get();

            foreach ($reports as $report) {
                try {
                    $result = $this->pushSingleReport($reportType, $report);
                    $report->update([
                        'synced_at' => now(),
                        'primary_report_id' => $result['report_id'] ?? null,
                        'sync_error' => null,
                    ]);
                    $synced++;
                } catch (\Throwable $e) {
                    $failed++;
                    $message = $e->getMessage();
                    $report->update(['sync_error' => $message]);
                    $errors[] = strtoupper($reportType)." #{$report->id}: {$message}";
                }
            }
        }

        return [
            'synced' => $synced,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    /**
     * @param  MonitoringReport|PraMonitoringReport|ReMonitoringReport  $report
     */
    private function pushSingleReport(string $reportType, $report): array
    {
        $temuanBlocks = [];
        $photoAttachments = [];

        foreach ($report->temuanGeraiBlocks as $bIdx => $block) {
            $photosMeta = [];
            foreach ($block->photos as $pIdx => $photo) {
                if (! $photo->foto || ! Storage::disk('local')->exists($photo->foto)) {
                    continue;
                }
                $key = "p_{$bIdx}_{$pIdx}";
                $photosMeta[] = [
                    'key' => $key,
                    'sort_order' => $photo->sort_order,
                ];
                $photoAttachments[$key] = [
                    'contents' => Storage::disk('local')->get($photo->foto),
                    'filename' => basename($photo->foto),
                ];
            }

            $temuanBlocks[] = [
                'user_id' => $block->user_id,
                'keterangan' => $block->keterangan,
                'sort_order' => $block->sort_order,
                'photos' => $photosMeta,
            ];
        }

        $reportArray = $report->only($report->getFillable());
        unset($reportArray['synced_at'], $reportArray['primary_report_id'], $reportArray['sync_error']);

        $payload = [
            'report' => $reportArray,
            'results' => $report->results->map(fn ($r) => [
                'item_id' => $r->item_id,
                'user_id' => $r->user_id,
                'criterion_id' => $r->criterion_id,
                'notes' => $r->notes,
            ])->values()->all(),
            'temuan_blocks' => $temuanBlocks,
        ];

        $request = $this->http()->asMultipart();

        if ($report->ttd_petugas && Storage::disk('public')->exists($report->ttd_petugas)) {
            $request->attach('ttd_petugas', Storage::disk('public')->get($report->ttd_petugas), basename($report->ttd_petugas));
        }

        if ($report->ttd_pimpinan && Storage::disk('public')->exists($report->ttd_pimpinan)) {
            $request->attach('ttd_pimpinan', Storage::disk('public')->get($report->ttd_pimpinan), basename($report->ttd_pimpinan));
        }

        foreach ($photoAttachments as $key => $file) {
            $request->attach("photos[{$key}]", $file['contents'], $file['filename']);
        }

        $response = $request->post($this->baseUrl().'/api/sync/reports', [
            'report_type' => $reportType,
            'sync_uuid' => $report->sync_uuid,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
        ]);

        $response->throw();

        return $response->json() ?? [];
    }

    private function http(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('MARS_PRIMARY_URL atau MARS_SYNC_TOKEN belum diisi di .env.');
        }

        return Http::withToken($this->token())
            ->acceptJson()
            ->timeout((int) config('services.mars_primary.timeout', 60));
    }

    private function token(): string
    {
        return (string) (Setting::getApiKey('mars_sync_token', 'services.mars_primary.token') ?? '');
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        foreach ($row as $key => $value) {
            if (is_array($value)) {
                $row[$key] = json_encode($value);
            }
        }

        return $row;
    }
}
