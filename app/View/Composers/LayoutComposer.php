<?php

namespace App\View\Composers;

use App\Models\MonitoringReport;
use App\Models\PraMonitoringReport;
use App\Models\ReMonitoringReport;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Menyiapkan data bersama untuk layout MARSLite:
 * status halaman penilaian, jumlah laporan belum tersinkron, serta notifikasi pending & edit.
 */
class LayoutComposer
{
    private const MODEL_MAP = [
        'monitoring' => MonitoringReport::class,
        'pra-monitoring' => PraMonitoringReport::class,
        're-monitoring' => ReMonitoringReport::class,
    ];

    public function compose(View $view): void
    {
        $isAssessmentPage = request()->is('*/assessment') || request()->is('*/assessment/*') || request()->is('*/temuan');
        $assessmentType = null;
        $assessmentId = null;
        $assessmentSubmitted = false;

        if ($isAssessmentPage && preg_match('#^(monitoring|pra-monitoring|re-monitoring)/(\d+)/#', request()->path().'/', $m)) {
            $assessmentType = $m[1];
            $assessmentId = (int) $m[2];
            $report = self::MODEL_MAP[$assessmentType]::withoutGlobalScopes()->find($assessmentId);
            $assessmentSubmitted = $report !== null && $report->submit_at !== null;
        }

        $loggedIn = auth()->check();

        $view->with([
            'isAssessmentPage' => $isAssessmentPage,
            'assessmentType' => $assessmentType,
            'assessmentId' => $assessmentId,
            'assessmentSubmitted' => $assessmentSubmitted,
            'pendingSyncCount' => $loggedIn ? $this->pendingSyncCount() : 0,
            'pendingReports' => $loggedIn ? $this->pendingReports() : collect(),
            'editingReports' => $loggedIn ? $this->editingReports() : collect(),
        ]);
    }

    private function pendingSyncCount(): int
    {
        $user = auth()->user();
        $isAdmin = (bool) $user?->isAdmin();
        $total = 0;

        foreach (self::MODEL_MAP as $modelClass) {
            $total += $modelClass::withoutGlobalScopes()
                ->whereNotNull('submit_at')
                ->whereNull('synced_at')
                ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->count();
        }

        return $total;
    }

    private function pendingReports(): Collection
    {
        $user = auth()->user();
        $isAdmin = (bool) $user?->isAdmin();
        $items = collect();

        foreach (self::MODEL_MAP as $modelClass) {
            $rows = $modelClass::withoutGlobalScopes()
                ->whereNotNull('checkin_at')
                ->whereNull('submit_at')
                ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->with(['gerai', 'user'])
                ->latest('checkin_at')
                ->get();

            $items = $items->concat($rows);
        }

        return $items->sortByDesc(fn ($r) => $r->checkin_at ?? $r->created_at)->values();
    }

    private function editingReports(): Collection
    {
        $user = auth()->user();
        $isAdmin = (bool) $user?->isAdmin();
        $items = collect();

        foreach (self::MODEL_MAP as $modelClass) {
            $rows = $modelClass::withoutGlobalScopes()
                ->whereNotNull('editing_user_id')
                ->when(! $isAdmin, fn ($q) => $q->where('editing_user_id', $user->id))
                ->with(['gerai', 'editingUser'])
                ->latest('editing_at')
                ->get();

            $items = $items->concat($rows);
        }

        return $items->sortByDesc(fn ($r) => $r->editing_at ?? $r->updated_at)->values();
    }
}
