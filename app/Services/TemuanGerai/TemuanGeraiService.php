<?php

namespace App\Services\TemuanGerai;

use App\Models\MonitoringReport;
use App\Models\PraMonitoringReport;
use App\Models\ReMonitoringReport;
use App\Models\SemesterPeriod;
use App\Models\TemuanGeraiBlock;
use App\Models\TemuanGeraiPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TemuanGeraiService
{
    public function modelMap(): array
    {
        return [
            'monitoring' => MonitoringReport::class,
            'pra-monitoring' => PraMonitoringReport::class,
            're-monitoring' => ReMonitoringReport::class,
        ];
    }

    public function resolveReport(string $type, int $id, bool $forWrite = false)
    {
        $class = $this->modelMap()[$type] ?? abort(404);
        $report = $class::withoutGlobalScope('no_pairing')->findOrFail($id);
        $user = Auth::user();

        if ($forWrite) {
            if (! $user || $user->isReadOnly() || ($report->user_id !== Auth::id() && ! $user->isAdmin())) {
                abort(403, 'Anda tidak berhak mengubah data temuan laporan ini.');
            }

            return $report;
        }

        if ($report->user_id !== Auth::id() && ! $user?->isAdmin() && ! $user?->isManajemen()) {
            abort(403, 'Anda tidak berhak mengakses laporan ini.');
        }

        return $report;
    }

    public function authorizeBlock(TemuanGeraiBlock $block): void
    {
        $user = Auth::user();
        if (! $user || $user->isReadOnly() || ($block->user_id !== Auth::id() && ! $user->isAdmin())) {
            abort(403, 'Anda tidak berhak mengubah data ini.');
        }
    }

    public function getIndexData(Request $request): array
    {
        $types = $this->modelMap();

        $selectedType = $request->query('type');
        if ($selectedType !== null && ! isset($types[$selectedType])) {
            $selectedType = null;
        }
        $selectedPeriode = $request->query('periode') ?: null;

        $semesters = SemesterPeriod::orderByDesc('year')->orderByDesc('start_month')->get();
        $classes = $selectedType ? [$types[$selectedType]] : array_values($types);

        $blocks = TemuanGeraiBlock::with(['reportable.gerai', 'reportable.user'])
            ->where(function ($query) {
                $query->whereNotNull('keterangan')->where('keterangan', '!=', '')
                    ->orWhereHas('photos');
            })
            ->whereIn('reportable_type', $classes)
            ->whereHasMorph('reportable', $classes, function ($query) {
                $query->whereNotNull('submit_at');
            })
            ->when(! Auth::user()?->isAdmin() && ! Auth::user()?->isManajemen(), function ($query) {
                $query->where('user_id', Auth::id());
            })
            ->get();

        $rows = $blocks
            ->groupBy(fn ($b) => get_class($b->reportable).'|'.$b->reportable_id)
            ->sortByDesc(fn ($group) => $group->first()->reportable->submit_at?->timestamp ?? 0)
            ->map(function ($group) use ($semesters) {
                $report = $group->first()->reportable;

                return [
                    'report' => $report,
                    'prefix' => match (class_basename($report)) {
                        'PraMonitoringReport' => 'pra-monitoring',
                        'ReMonitoringReport' => 're-monitoring',
                        default => 'monitoring',
                    },
                    'periode' => $this->periodLabelFor($report, $semesters),
                ];
            })
            ->values();

        if ($selectedPeriode) {
            $rows = $rows->where('periode', $selectedPeriode)->values();
        }

        $periods = $semesters->pluck('label')
            ->merge(MonitoringReport::whereNotNull('periode_label')->distinct()->pluck('periode_label'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return [
            'rows' => $rows,
            'types' => array_keys($types),
            'periods' => $periods,
            'selectedType' => $selectedType,
            'selectedPeriode' => $selectedPeriode,
        ];
    }

    public function periodLabelFor($report, $semesters): ?string
    {
        if ($report instanceof MonitoringReport) {
            return $report->periode_label;
        }

        $date = $report->checkin_at;
        if (! $date) {
            return null;
        }

        $period = $semesters->first(fn ($p) => (int) $p->year === (int) $date->year
            && (int) $p->start_month <= (int) $date->month
            && (int) $p->end_month >= (int) $date->month);

        return $period?->label;
    }

    public function listBlocks($report): Collection
    {
        $report->temuanGeraiBlocks()
            ->where(function ($query) {
                $query->whereNull('keterangan')->orWhere('keterangan', '');
            })
            ->doesntHave('photos')
            ->get()
            ->each->delete();

        return $report->temuanGeraiBlocks()
            ->with('photos')
            ->get()
            ->map(function ($block) {
                return [
                    'id' => $block->id,
                    'keterangan' => $block->keterangan,
                    'photos' => $block->photos->map(fn ($p) => [
                        'id' => $p->id,
                        'url' => $p->url(),
                    ]),
                ];
            });
    }

    public function getDetailData(string $type, int $reportId): array
    {
        $report = $this->resolveReport($type, $reportId);

        $blocks = $report->temuanGeraiBlocks()
            ->with('photos')
            ->where(function ($query) {
                $query->whereNotNull('keterangan')->where('keterangan', '!=', '')
                    ->orWhereHas('photos');
            })
            ->get();

        $prefix = match (class_basename($report)) {
            'PraMonitoringReport' => 'pra-monitoring',
            'ReMonitoringReport' => 're-monitoring',
            default => 'monitoring',
        };

        return compact('report', 'blocks', 'prefix', 'type');
    }

    public function storeBlock($report): TemuanGeraiBlock
    {
        return TemuanGeraiBlock::create([
            'reportable_type' => get_class($report),
            'reportable_id' => $report->id,
            'user_id' => Auth::id(),
            'keterangan' => null,
            'sort_order' => $report->temuanGeraiBlocks()->count(),
        ]);
    }

    public function storePhoto($report, UploadedFile $file, ?int $blockId): array
    {
        $block = null;
        if ($blockId !== null) {
            $block = TemuanGeraiBlock::where('reportable_type', get_class($report))
                ->where('reportable_id', $report->id)
                ->find($blockId);
        }
        if (! $block) {
            $block = $this->storeBlock($report);
        }

        $path = $file->store('temuan-gerai');

        $photo = TemuanGeraiPhoto::create([
            'block_id' => $block->id,
            'foto' => $path,
            'sort_order' => $block->photos()->count(),
        ]);

        return [
            'id' => $photo->id,
            'url' => $photo->url(),
            'block_id' => $block->id,
        ];
    }

    public function updateBlock(TemuanGeraiBlock $block, ?string $value): array
    {
        if (trim((string) $value) === '' && $block->photos()->count() === 0) {
            $block->delete();

            return ['deleted' => true];
        }

        $block->update(['keterangan' => $value]);

        return ['success' => true];
    }

    public function destroyReportTemuan(string $type, int $reportId): void
    {
        $report = $this->resolveReport($type, $reportId);
        if (! Auth::user()?->canAction('temuan_gerai', 'delete')) {
            abort(403, 'Anda tidak berhak menghapus data temuan gerai.');
        }

        DB::transaction(function () use ($report) {
            $report->temuanGeraiBlocks()->get()->each->delete();
        });
    }
}
