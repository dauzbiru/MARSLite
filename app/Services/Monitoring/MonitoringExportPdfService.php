<?php

namespace App\Services\Monitoring;

use App\Models\Result;
use App\Services\FilenameSanitizer;
use App\Services\FontRegistration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Ekspor PDF Laporan Sementara (DomPDF) untuk Monitoring, Pra-Monitoring, dan Re-Monitoring di MARSLite.
 */
class MonitoringExportPdfService
{
    use FontRegistration;

    public function __construct(
        private readonly MonitoringAccessService $access,
        private readonly MonitoringCatalogService $catalog,
    ) {}

    public function pdf(ReportTypeConfig $config, $id, Request $request)
    {
        $modelClass = $config->modelClass;
        $report = $modelClass::withoutGlobalScopes()->with('gerai', 'user')->findOrFail($id);
        $this->access->authorizeReport($report);

        $revisi = $request->boolean('revisi');
        $dateFmt = $report->checkin_at?->setTimezone('Asia/Jakarta')->format('d-m-y_H.i')
            ?? now()->setTimezone('Asia/Jakarta')->format('d-m-y_H.i');
        $filename = FilenameSanitizer::clean(($revisi ? 'Revisi_' : '')."Laporan_Sementara_{$config->typeDisplay}_{$report->gerai->kode_gerai}_{$dateFmt}");

        $categories = $this->catalog->getAllCategories();

        $results = Result::where('reportable_type', get_class($report))
            ->where('reportable_id', $report->id)
            ->with('criterion')
            ->get()
            ->keyBy('item_id');

        [$totalScore] = $this->catalog->getScoreLoopResults($categories, $results);

        $ttdImages = [];
        foreach (['ttd_petugas', 'ttd_pimpinan'] as $field) {
            $ttdImages[$field] = $this->encodeSignatureThumbnail($report->$field ?? null);
        }

        $fontLoaded = $this->registerArimoFont();
        $pdf = Pdf::loadView('monitoring.pdf', compact('report', 'categories', 'results', 'totalScore', 'fontLoaded', 'ttdImages', 'revisi') + ['prefix' => $config->prefix]);
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOptions([
            'dpi' => 72,
            'defaultFont' => 'sans-serif',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false,
        ]);

        return $pdf->download($filename.'.pdf');
    }

    private function encodeSignatureThumbnail(?string $relativePath): ?string
    {
        if (empty($relativePath)) {
            return null;
        }
        $path = storage_path('app/public/'.$relativePath);
        if (! file_exists($path)) {
            return null;
        }
        $info = @getimagesize($path);
        if (! $info || ! extension_loaded('gd')) {
            return null;
        }
        $src = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($path) : (@imagecreatefrompng($path) ?: null);
        if (! $src) {
            return null;
        }
        $w = $info[0];
        $h = $info[1];
        if ($w > 200 || $h > 200) {
            $ratio = min(200 / $w, 200 / $h);
            $w = (int) round($w * $ratio);
            $h = (int) round($h * $ratio);
            $thumb = imagecreatetruecolor($w, $h);
            imagecopyresampled($thumb, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
            imagedestroy($src);
            $src = $thumb;
        }
        ob_start();
        imagejpeg($src, null, 70);
        $data = ob_get_clean();
        imagedestroy($src);

        return 'data:image/jpeg;base64,'.base64_encode($data);
    }
}
