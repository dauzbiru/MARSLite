<?php

namespace App\Services\Monitoring;

use App\Models\Item;
use App\Models\MonitoringReport;
use App\Models\PenjelasanFormulir;
use App\Services\Analytics\DataAnalyticsService;
use App\Services\Dashboard\DashboardMetricsService;
use App\Services\PenjelasanFormulirValues;
use App\Services\ScoreCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Menangani form Temuan, penyimpanan temuan & tanda tangan, pembaruan metadata info,
 * serta penghapusan laporan beserta blok Temuan Gerai terkait.
 */
class MonitoringTemuanService
{
    public function __construct(
        private readonly MonitoringAccessService $access,
        private readonly MonitoringCatalogService $catalog,
        private readonly MonitoringAssessmentService $assessment,
    ) {}

    public function temuanForm(ReportTypeConfig $config, $id)
    {
        $this->access->authorizeWrite();
        $report = $this->access->findReportOrFail($config, $id);
        if ($gate = $this->access->gateSubmittedEditView($config, $report)) {
            return $gate;
        }

        $results = $this->catalog->getResultsForReport($report);
        $groups = (array) config('mars.penjelasan_groups', []);
        $groupLabels = $this->resolveGroupLabels($groups, $results);

        $penjelasanIsiByLabel = PenjelasanFormulirValues::keyedForLabels($report->penjelasan_isi, $groupLabels);
        $penjelasanItems = $config->hasPenjelasanFormulir2
            ? PenjelasanFormulir::where('formulir', 2)->orderBy('sort')->get()
            : collect();
        $penjelasanItems3 = PenjelasanFormulir::where('formulir', 3)->orderBy('sort')->get();

        $zeroScoreItems = [];
        foreach ($this->catalog->getAllItems() as $item) {
            if (! $item->bobot || $item->criteria->count() <= 1) {
                continue;
            }
            $result = $results->get($item->id);
            if (! $result || ! $result->criterion_id) {
                continue;
            }
            $criteria = $item->criteria;
            $idToIndex = array_flip($criteria->pluck('id')->toArray());
            $idx = $idToIndex[$result->criterion_id] ?? false;
            if ($idx === $criteria->count() - 1) {
                $zeroScoreItems[] = ['id' => $item->id, 'name' => $item->name];
            }
        }

        return view('monitoring.temuan', compact(
            'report',
            'groupLabels',
            'penjelasanIsiByLabel',
            'penjelasanItems',
            'penjelasanItems3',
            'zeroScoreItems'
        ) + ['prefix' => $config->prefix]);
    }

    public function saveTemuan(ReportTypeConfig $config, Request $request, $id, array $data)
    {
        $report = $this->access->findReportOrFail($config, $id);

        if ($config->hasPenjelasanFormulir2 && $request->has('penjelasan_isi')) {
            $data['penjelasan_isi'] = $request->penjelasan_isi;
        }
        if ($request->has('penjelasan_isi_3')) {
            $data['penjelasan_isi_3'] = $request->penjelasan_isi_3;
        }
        if ($request->hasFile('ttd_petugas')) {
            $data['ttd_petugas'] = $request->file('ttd_petugas')->store('ttd', 'public');
        }
        if ($request->hasFile('ttd_pimpinan')) {
            $data['ttd_pimpinan'] = $request->file('ttd_pimpinan')->store('ttd', 'public');
        }

        if (isset($data['peringatan_awal'])) {
            $lines = preg_split('/\r?\n/', $data['peringatan_awal']);
            $counter = 1;
            foreach ($lines as &$line) {
                $trimmed = trim($line);
                if (preg_match('/^(\d+)\.\s*/', $trimmed)) {
                    $rest = preg_replace('/^(\d+)\.\s*/', '', $trimmed);
                    $indent = substr($line, 0, strpos($line, $trimmed[0]));
                    $line = $indent.$counter.'. '.$rest;
                    $counter++;
                }
            }
            $data['peringatan_awal'] = implode("\n", $lines);
        }

        if (! $config->hasTds) {
            unset($data['tds']);
        }

        $report->update($data);

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect("/{$config->prefix}/{$report->id}/assessment")->with('success', 'Temuan monitoring berhasil disimpan.');
    }

    public function updateInfo(ReportTypeConfig $config, Request $request, $id)
    {
        $modelClass = $config->modelClass;
        $report = $modelClass::withoutGlobalScope('no_pairing')->findOrFail($id);

        $report->checkin_at = Carbon::parse($request->input('checkin_at'))->setTimezone('Asia/Jakarta');
        $report->submit_at = $request->filled('submit_at')
            ? Carbon::parse($request->input('submit_at'))->setTimezone('Asia/Jakarta')
            : null;
        if ($config->isPairingCapable) {
            $report->is_pairing = $request->boolean('is_pairing');
        }
        $report->save();

        return back()->with('success', 'Informasi laporan berhasil diperbarui.');
    }

    public function destroy(ReportTypeConfig $config, Request $request, $id)
    {
        $modelClass = $config->modelClass;
        $report = $modelClass::withoutGlobalScope('no_pairing')->findOrFail($id);
        $this->access->authorizeReport($report);
        $this->access->authorizeWrite($report, requireActiveSession: false);

        session()->forget('assessment_snapshot_'.$report->id);

        DB::transaction(function () use ($report) {
            $report->temuanGeraiBlocks()->get()->each(function ($block) {
                $block->delete();
            });
            $report->results()->delete();
            $report->delete();
        });

        Cache::forget('existing_period_labels');

        $from = (string) $request->input('_from', '');
        $redirect = match ($from) {
            'sync', 'detail' => route('sync.index'),
            'list' => $config->reportListRoute,
            default => "/{$config->prefix}",
        };

        return redirect($redirect)->with('success', 'Laporan berhasil dihapus.');
    }

    private function resolveGroupLabels(array $groups, $results): array
    {
        $groupLabels = [];
        $allGroupItems = Item::with('criteria')
            ->whereIn('id', collect($groups)->pluck('item_ids')->flatten())
            ->get()
            ->keyBy('id');

        foreach ($groups as $group) {
            $achieved = 0;
            $maxBobot = 0;
            foreach ($group['item_ids'] as $itemId) {
                $result = $results->get($itemId);
                if (! $result) {
                    continue;
                }
                $item = $allGroupItems->get($itemId);
                if (! $item || ! $item->bobot || $item->criteria->count() <= 1) {
                    continue;
                }
                $achieved += ScoreCalculator::calculateItemScore($item, $result);
                $maxBobot += $item->bobot;
            }
            if ($maxBobot > 0 && (($achieved / $maxBobot) * 100) <= 85) {
                $groupLabels[] = $group['name'];
            }
        }

        if (empty($groupLabels)) {
            $groupLabels[] = 'Non Temuan';
        }

        return $groupLabels;
    }
}
