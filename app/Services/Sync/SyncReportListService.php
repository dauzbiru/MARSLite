<?php

namespace App\Services\Sync;

use App\Models\Gerai;
use App\Models\MonitoringReport;
use App\Models\PraMonitoringReport;
use App\Models\ReMonitoringReport;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Menyusun daftar laporan lokal MARSLite (gabungan 3 jenis laporan) untuk halaman Riwayat & Sync.
 */
class SyncReportListService
{
    public const TYPES = [
        'monitoring' => ['label' => 'Monitoring', 'model' => MonitoringReport::class],
        'pra-monitoring' => ['label' => 'Pra-Monitoring', 'model' => PraMonitoringReport::class],
        're-monitoring' => ['label' => 'Re-Monitoring', 'model' => ReMonitoringReport::class],
    ];

    public const STATUSES = [
        'all' => 'Semua Status',
        'pending' => 'Belum Sync',
        'failed' => 'Gagal Sync',
        'synced' => 'Tersinkron',
    ];

    /**
     * @return array{reports: Collection, stats: array<string, int>}
     */
    public function build(User $user, string $type = 'all', string $status = 'all'): array
    {
        $onlyOwn = ! $user->isAdmin();
        $reports = collect();

        foreach (self::TYPES as $prefix => $meta) {
            if ($type !== 'all' && $type !== $prefix) {
                continue;
            }

            $rows = $meta['model']::withoutGlobalScopes()
                ->with(['gerai', 'user'])
                ->whereNotNull('submit_at')
                ->when($onlyOwn, fn ($q) => $q->where('user_id', $user->id))
                ->latest('submit_at')
                ->limit(200)
                ->get();

            $reports = $reports->merge($rows->map(fn ($r) => $this->toRow($prefix, $meta['label'], $r)));
        }

        $reports = $reports->sortByDesc('submit_at')->values();

        $stats = [
            'total' => $reports->count(),
            'pending' => $reports->where('status', 'pending')->count(),
            'failed' => $reports->where('status', 'failed')->count(),
            'synced' => $reports->where('status', 'synced')->count(),
            'users' => User::count(),
            'gerais' => Gerai::count(),
        ];

        if ($status !== 'all') {
            $reports = $reports->where('status', $status)->values();
        }

        return ['reports' => $reports, 'stats' => $stats];
    }

    private function toRow(string $prefix, string $label, $report): object
    {
        $status = $report->synced_at ? 'synced' : ($report->sync_error ? 'failed' : 'pending');

        return (object) [
            'id' => $report->id,
            'prefix' => $prefix,
            'type_label' => $label,
            'kode_gerai' => $report->gerai?->kode_gerai ?? '-',
            'gerai_name' => $report->gerai?->nama_gerai ?? '-',
            'petugas' => $report->petugas_display,
            'nilai' => $report->nilai,
            'grade' => $report->grade,
            'submit_at' => $report->submit_at,
            'synced_at' => $report->synced_at,
            'primary_report_id' => $report->primary_report_id,
            'sync_error' => $report->sync_error,
            'status' => $status,
        ];
    }
}
