<?php

namespace App\Http\Controllers;

use App\Http\Requests\TemuanGerai\StoreTemuanGeraiPhotoRequest;
use App\Http\Requests\TemuanGerai\UpdateTemuanGeraiBlockRequest;
use App\Models\TemuanGeraiBlock;
use App\Models\TemuanGeraiPhoto;
use App\Services\TemuanGerai\TemuanGeraiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TemuanGeraiController extends Controller
{
    protected function modelMap(): array
    {
        return app(TemuanGeraiService::class)->modelMap();
    }

    protected function resolveReport(string $type, int $id, bool $forWrite = false)
    {
        return app(TemuanGeraiService::class)->resolveReport($type, $id, $forWrite);
    }

    public function index(Request $request, TemuanGeraiService $service)
    {
        return view('temuan-gerai.index', $service->getIndexData($request));
    }

    protected function periodLabelFor($report, $semesters): ?string
    {
        return app(TemuanGeraiService::class)->periodLabelFor($report, $semesters);
    }

    public function list(string $type, int $reportId, TemuanGeraiService $service)
    {
        $report = $this->resolveReport($type, $reportId);

        return response()->json(['blocks' => $service->listBlocks($report)]);
    }

    public function detail(string $type, int $reportId, TemuanGeraiService $service)
    {
        return view('temuan-gerai.detail', $service->getDetailData($type, $reportId));
    }

    public function storeBlock(string $type, int $reportId, TemuanGeraiService $service)
    {
        $report = $this->resolveReport($type, $reportId, true);
        $block = $service->storeBlock($report);

        return response()->json(['id' => $block->id]);
    }

    public function storePhoto(StoreTemuanGeraiPhotoRequest $request, string $type, int $reportId, TemuanGeraiService $service)
    {
        $report = $this->resolveReport($type, $reportId, true);

        return response()->json($service->storePhoto(
            $report,
            $request->file('foto'),
            $request->filled('block_id') ? (int) $request->input('block_id') : null
        ));
    }

    public function updateBlock(UpdateTemuanGeraiBlockRequest $request, TemuanGeraiBlock $block, TemuanGeraiService $service)
    {
        return response()->json($service->updateBlock($block, $request->input('keterangan')));
    }

    public function destroyPhoto(TemuanGeraiPhoto $photo)
    {
        $this->authorizeBlock($photo->block);
        $photo->deleteFile();
        $photo->delete();

        return response()->json(['success' => true]);
    }

    public function destroyBlock(TemuanGeraiBlock $block)
    {
        $this->authorizeBlock($block);
        $block->delete();

        return response()->json(['success' => true]);
    }

    public function destroyReport(string $type, int $reportId, TemuanGeraiService $service)
    {
        $service->destroyReportTemuan($type, $reportId);

        return redirect('/temuan-gerai')->with('success', 'Data temuan gerai berhasil dihapus.');
    }

    public function foto(TemuanGeraiPhoto $photo)
    {
        $block = $photo->block;
        $type = $block ? array_search($block->reportable_type, $this->modelMap(), true) : false;

        if ($type === false) {
            abort(404);
        }

        $this->resolveReport($type, $block->reportable_id);
        abort_unless($photo->foto && Storage::disk('local')->exists($photo->foto), 404);

        return Storage::disk('local')->response($photo->foto, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function authorizeBlock(TemuanGeraiBlock $block): void
    {
        app(TemuanGeraiService::class)->authorizeBlock($block);
    }
}
