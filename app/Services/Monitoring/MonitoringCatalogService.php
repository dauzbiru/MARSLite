<?php

namespace App\Services\Monitoring;

use App\Models\Category;
use App\Models\Item;
use App\Models\Result;
use App\Services\ScoreCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Katalog item/kategori ter-cache beserta utilitas perhitungan skor laporan.
 */
class MonitoringCatalogService
{
    public function getAllItems(): Collection
    {
        return Cache::rememberForever('monitoring.all_items', fn () => Item::with('criteria')->get());
    }

    public function getAllCategories(): Collection
    {
        return Cache::rememberForever('monitoring.all_categories', fn () => Category::whereNull('parent_id')
            ->with('items.criteria')
            ->orderBy('sort')
            ->get());
    }

    public function getResultsForReport(Model $report): Collection
    {
        return Result::where('reportable_type', get_class($report))
            ->where('reportable_id', $report->id)
            ->get()
            ->keyBy('item_id');
    }

    /**
     * @return array{0: float|int, 1: array<int, array{score: float|int, max: float|int}>}
     */
    public function getScoreLoopResults(Collection $categories, Collection $results): array
    {
        $totalScore = 0;
        $catScores = [];
        foreach ($categories as $cat) {
            $catScore = 0;
            $catMax = 0;
            foreach ($cat->items as $item) {
                $result = $results->get($item->id);
                if ($item->bobot) {
                    $catMax += $item->bobot;
                }
                if ($result && $result->criterion_id && $item->bobot) {
                    $val = ScoreCalculator::calculateItemScore($item, $result);
                    $catScore += $val;
                    $totalScore += $val;
                }
            }
            $catScores[$cat->id] = ['score' => $catScore, 'max' => $catMax];
        }

        return [$totalScore, $catScores];
    }
}
