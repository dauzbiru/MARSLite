<?php

namespace App\View\Composers;

use App\Models\MonitoringReport;
use App\Models\PraMonitoringReport;
use App\Models\ReMonitoringReport;
use Illuminate\View\View;

/**
 * Menyiapkan data bersama untuk layout MARSLite:
 * status halaman penilaian (untuk modal foto temuan) dan jumlah laporan yang belum tersinkron.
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

        $view->with([
            'isAssessmentPage' => $isAssessmentPage,
            'assessmentType' => $assessmentType,
            'assessmentId' => $assessmentId,
            'assessmentSubmitted' => $assessmentSubmitted,
            'pendingSyncCount' => auth()->check() ? $this->pendingSyncCount() : 0,
        ]);
    }

    private function pendingSyncCount(): int
    {
        $total = 0;
        foreach (self::MODEL_MAP as $modelClass) {
            $total += $modelClass::withoutGlobalScopes()
                ->whereNotNull('submit_at')
                ->whereNull('synced_at')
                ->count();
        }

        return $total;
    }
}
