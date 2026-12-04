<?php

namespace App\Services\Monitoring;

use App\Models\Category;
use App\Models\Gerai;
use App\Models\MonitoringReport;
use App\Models\Pg;
use App\Models\Result;
use App\Models\SemesterPeriod;
use App\Services\ScoreCalculator;
use App\Services\TemuanValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Menangani sesi penilaian item, lock editing (snapshot & rollback),
 * submit laporan beserta penghitungan skor/peringkat, serta halaman detail laporan.
 */
class MonitoringAssessmentService
{
    public function __construct(
        private readonly MonitoringAccessService $access,
        private readonly MonitoringCatalogService $catalog,
    ) {}

    public function assessment(ReportTypeConfig $config, $id)
    {
        $this->access->authorizeWrite();
        $report = $this->access->findReportOrFail($config, $id);

        if ($report->submit_at && ! Auth::user()?->isSuperAdmin() && $report->isLocked()) {
            $editorName = $report->editingUser?->name ?? 'pengguna lain';

            return redirect("/{$config->prefix}/{$report->id}")
                ->with('warning', "Laporan ini sedang diedit oleh {$editorName}. Tunggu hingga selesai atau kunci kedaluwarsa (30 menit).");
        }

        $categories = $this->catalog->getAllCategories();
        $results = $this->catalog->getResultsForReport($report);
        [$totalScore, $catScores] = $this->catalog->getScoreLoopResults($categories, $results);

        $incomplete = TemuanValidationService::validateCompleteness(
            $report,
            $results,
            $this->catalog->getAllItems(),
            $config->hasPenjelasanFormulir2
        );

        $snapshot = null;
        if ($report->submit_at && ! Auth::user()?->isReadOnly()) {
            $lockExpired = $report->editing_user_id
                && $report->editing_at
                && $report->editing_at->lt(now()->subMinutes(30));
            if ($lockExpired) {
                $report->unlockEditing();
            }
            if (! $report->editing_snapshot) {
                return redirect("/{$config->prefix}")
                    ->with('warning', 'Laporan sudah disubmit. Untuk mengubah, buka detail laporan lalu tekan tombol Edit.');
            }
            $snapshot = $report->editing_snapshot;
        }

        return response()
            ->view('monitoring.assessment', compact('report', 'categories', 'results', 'totalScore', 'catScores', 'incomplete', 'snapshot') + ['prefix' => $config->prefix])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function startEdit(ReportTypeConfig $config, $id)
    {
        $this->access->authorizeWrite();
        $report = $this->access->findReportOrFail($config, $id);

        if (! $this->access->reportIsSubmitted($report)) {
            return redirect("/{$config->prefix}/{$report->id}/assessment");
        }

        if (Auth::user()?->isReadOnly()) {
            abort(403, 'Akses ditolak: role read-only tidak dapat mengedit laporan.');
        }

        $lockExpired = $report->editing_user_id
            && $report->editing_at
            && $report->editing_at->lt(now()->subMinutes(30));

        $lockedByOther = $report->editing_user_id
            && (int) $report->editing_user_id !== (int) Auth::id()
            && ! $lockExpired;

        if ($lockedByOther && ! Auth::user()?->isSuperAdmin()) {
            $editorName = $report->editingUser?->name ?? 'pengguna lain';

            return redirect("/{$config->prefix}/{$report->id}")
                ->with('warning', "Laporan ini sedang diedit oleh {$editorName}. Tunggu hingga selesai atau kunci kedaluwarsa (30 menit).");
        }

        if (! $report->editing_user_id || $lockExpired) {
            $results = $this->catalog->getResultsForReport($report);

            $report->lockForEditing([
                'results' => $results->map(fn ($r) => ['item_id' => $r->item_id, 'criterion_id' => $r->criterion_id])->values()->toArray(),
                'finding' => $report->only([
                    'major', 'minor', 'peringatan_awal', 'pengawas', 'rata_rata_aj',
                    'tds', 'mesin_ozon', 'note', 'kondisi_cat', 'kondisi_awning',
                    'kondisi_vinyl', 'kondisi_stiker_kaca', 'ttd_petugas', 'ttd_pimpinan',
                    'penjelasan_isi', 'penjelasan_isi_3',
                ]),
            ]);
        }

        return redirect("/{$config->prefix}/{$report->id}/assessment");
    }

    public function cancelAssessment(ReportTypeConfig $config, $id)
    {
        $report = $this->access->findReportOrFail($config, $id);
        $this->access->authorizeWrite($report, requireActiveSession: false);

        $snapshot = $report->editing_snapshot;
        if (! $snapshot) {
            return redirect("/{$config->prefix}")->with('warning', 'Snapshot tidak ditemukan. Mungkin sudah kedaluwarsa.');
        }

        $modelClass = $config->modelClass;
        DB::transaction(function () use ($modelClass, $report, $snapshot) {
            $fresh = $modelClass::withoutGlobalScope('no_pairing')->whereKey($report->getKey())->lockForUpdate()->first();
            if (! $fresh) {
                return;
            }
            if ($snapshot['results'] !== null) {
                Result::where('reportable_type', get_class($fresh))
                    ->where('reportable_id', $fresh->id)->delete();
                $insertData = [];
                foreach ($snapshot['results'] as $resultData) {
                    $insertData[] = [
                        'reportable_type' => get_class($fresh),
                        'reportable_id' => $fresh->id,
                        'user_id' => $fresh->user_id,
                        'item_id' => $resultData['item_id'],
                        'criterion_id' => $resultData['criterion_id'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if ($insertData) {
                    Result::insert($insertData);
                }
            }

            if (array_key_exists('finding', $snapshot)) {
                $findingData = $snapshot['finding'];
                if ($findingData) {
                    $fresh->update($findingData);
                } else {
                    $fresh->update([
                        'major' => null, 'minor' => null, 'peringatan_awal' => null,
                        'ttd_petugas' => null, 'ttd_pimpinan' => null,
                        'penjelasan_isi' => null, 'penjelasan_isi_3' => null,
                        'pengawas' => null, 'rata_rata_aj' => null, 'tds' => null,
                        'mesin_ozon' => null, 'note' => null,
                        'kondisi_cat' => null, 'kondisi_awning' => null,
                        'kondisi_vinyl' => null, 'kondisi_stiker_kaca' => null,
                    ]);
                }
            }

            $fresh->unlockEditing();
        });

        return redirect("/{$config->prefix}/{$report->id}")->with('success', 'Perubahan berhasil dibatalkan.');
    }

    public function assessmentForm(ReportTypeConfig $config, $id, Category $category)
    {
        $this->access->authorizeWrite();
        $report = $this->access->findReportOrFail($config, $id);
        if ($gate = $this->access->gateSubmittedEditView($config, $report)) {
            return $gate;
        }

        $category->load('items.criteria');
        $results = Result::where('reportable_type', get_class($report))
            ->where('reportable_id', $report->id)
            ->whereIn('item_id', $category->items->pluck('id'))
            ->get()
            ->keyBy('item_id');

        return view('monitoring.assessment-form', compact('report', 'category', 'results') + ['prefix' => $config->prefix]);
    }

    public function saveAssessmentForm(ReportTypeConfig $config, Request $request, $id, ?Category $category = null)
    {
        $report = $this->access->findReportOrFail($config, $id);
        $this->access->authorizeWrite($report);
        $category->load('items.criteria');

        DB::transaction(function () use ($category, $request, $report) {
            foreach ($category->items as $item) {
                $criterionId = $request->input("criterion.{$item->id}");
                if ($criterionId && $item->criteria->contains('id', (int) $criterionId)) {
                    Result::updateOrCreate(
                        [
                            'item_id' => $item->id,
                            'user_id' => $report->user_id,
                            'reportable_type' => get_class($report),
                            'reportable_id' => $report->id,
                        ],
                        ['criterion_id' => $criterionId]
                    );
                }
            }
        });

        return redirect("/{$config->prefix}/{$report->id}/assessment")->with('success', 'Penilaian berhasil disimpan.');
    }

    public function submit(ReportTypeConfig $config, $id)
    {
        $report = $this->access->findReportOrFail($config, $id);
        $this->access->authorizeWrite($report);

        $savedResults = Result::where('reportable_type', get_class($report))
            ->where('reportable_id', $report->id)
            ->where('user_id', $report->user_id)
            ->whereNotNull('criterion_id')
            ->pluck('item_id')
            ->toArray();

        $categories = $this->catalog->getAllCategories();
        $allItemIds = $categories->flatMap(fn ($cat) => $cat->items->filter(fn ($it) => $it->criteria->isNotEmpty())->pluck('id'))->values()->toArray();
        $unfilled = array_diff($allItemIds, $savedResults);

        if (! empty($unfilled)) {
            $unfilledNames = [];
            foreach ($categories as $cat) {
                foreach ($cat->items as $item) {
                    if (in_array($item->id, $unfilled)) {
                        $unfilledNames[] = $cat->name.' → '.$item->name;
                    }
                }
            }

            return back()->with('warning', 'Lengkapi semua penilaian terlebih dahulu:')
                ->with('unfilled', $unfilledNames);
        }

        $results = Result::where('reportable_type', get_class($report))
            ->where('reportable_id', $report->id)
            ->whereNotNull('criterion_id')
            ->get()
            ->keyBy('item_id');

        $incomplete = TemuanValidationService::validateCompleteness(
            $report,
            $results,
            $this->catalog->getAllItems(),
            $config->hasPenjelasanFormulir2
        );

        if (! empty($incomplete)) {
            return back()->with('warning', 'Lengkapi bagian berikut sebelum submit:')
                ->with('incomplete', $incomplete);
        }

        $report->load('results.item.criteria');
        $total = ScoreCalculator::calculateFromResults($report->results);
        $modelClass = $config->modelClass;
        $grade = $modelClass::gradeFromScore($total);

        $updateData = ['nilai' => $total, 'grade' => $grade];
        if (! $report->submit_at) {
            $updateData['submit_at'] = now();
        }
        $report->update($updateData);

        Cache::forget('existing_period_labels');
        $report->unlockEditing();

        return redirect("/{$config->prefix}/{$report->id}")->with('success', 'Laporan berhasil disubmit.');
    }

    public function show(ReportTypeConfig $config, $id)
    {
        $report = $this->access->findReportOrFail($config, $id);
        $categories = $this->catalog->getAllCategories();
        $results = Result::where('reportable_type', get_class($report))
            ->where('reportable_id', $report->id)
            ->with('criterion')
            ->get()
            ->keyBy('item_id');

        [$totalScore] = $this->catalog->getScoreLoopResults($categories, $results);

        $filteredCategories = $categories->map(function ($cat) use ($results) {
            $cat->items = $cat->items->filter(function ($item) use ($results) {
                $r = $results->get($item->id);
                if (! $r || ! $r->criterion_id) {
                    return false;
                }

                return $r->criterion_id !== $item->criteria->first()?->id;
            })->values();

            return $cat;
        })->filter(fn ($cat) => $cat->items->isNotEmpty())->values();

        $allGerais = Cache::rememberForever('gerais.active', fn () => Gerai::active()
            ->get(['id', 'kode_gerai', 'nama_gerai', 'franchisee', 'no_telepon']));
        $allPgs = Cache::rememberForever('pgs.all', fn () => Pg::orderBy('nama_pg')
            ->get(['id', 'nama_pg', 'kota', 'no_telepon']));

        $totalGrade = MonitoringReport::gradeFromScore((float) $totalScore);
        $totalGradeClass = MonitoringReport::gradeTextClass($totalGrade);

        return response()
            ->view('monitoring.show', compact('report', 'filteredCategories', 'results', 'totalScore', 'totalGrade', 'totalGradeClass') + [
                'prefix' => $config->prefix,
                'allGerais' => $allGerais,
                'allPgs' => $allPgs,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function recalculateRankings(string $periodeLabel): void
    {
        // Ranking dihitung ulang di server utama MARS setelah sinkronisasi.
    }
}
