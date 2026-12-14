<?php

namespace App\Services;

use App\Models\AiFindingStandard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Layanan deduplikasi cerdas untuk Master Temuan AI:
 * - Mendeteksi kemiripan semantik/leksikal saat auto-learn agar variasi kalimat/typo tidak membuat baris duplikat.
 * - Mendeteksi kelompok duplikat pada master yang sudah ada untuk digabungkan oleh Superadmin.
 */
class AiFindingDeduplicatorService
{
    private const AUTO_LEARN_FINDING_SIMILARITY = 82.0;

    private const AUTO_LEARN_SAME_ANSWER_MIN_FINDING = 52.0;

    private const DUPLICATE_SCAN_MIN_SIMILARITY = 78.0;

    /**
     * Cari apakah pasangan (finding, answer) yang baru masuk sebenarnya duplikat semantik
     * dari salah satu master yang sudah ada.
     */
    public function findSemanticDuplicate(string $finding, string $answer, AiFindingStandardService $standardService): ?AiFindingStandard
    {
        $findingLower = mb_strtolower($finding);
        $findingTokens = $standardService->tokenizeWords($findingLower);
        $answerNormalized = $this->normalizeComparableText($answer);

        $match = $standardService->findBestStandard($finding, self::AUTO_LEARN_SAME_ANSWER_MIN_FINDING);
        if ($match === null) {
            return null;
        }

        /** @var AiFindingStandard $candidate */
        $candidate = $match['standard'];
        $score = (float) $match['score'];

        // 1. Sangat mirip secara kalimat temuan (typo ringan / imbuhan / urutan kata)
        if ($score >= self::AUTO_LEARN_FINDING_SIMILARITY) {
            return $candidate;
        }

        // 2. Jawaban persis sama atau sangat mirip + temuan berbagi objek/kata kunci yang cukup kuat
        $candidateAnswerNormalized = $this->normalizeComparableText($candidate->answer);
        if ($answerNormalized !== '' && $candidateAnswerNormalized !== '') {
            if ($answerNormalized === $candidateAnswerNormalized) {
                return $candidate;
            }
            similar_text($answerNormalized, $candidateAnswerNormalized, $ansPct);
            if ($ansPct >= 82.0 && $score >= 65.0) {
                return $candidate;
            }
        }

        // 3. Cek overlap token tinggi (misal >= 75% kata penting sama)
        $candidateTokens = $standardService->tokenizeWords(mb_strtolower($candidate->finding));
        if ($findingTokens !== [] && $candidateTokens !== []) {
            $shared = count(array_intersect($findingTokens, $candidateTokens));
            $minLen = min(count($findingTokens), count($candidateTokens));
            if ($minLen >= 2 && ($shared / $minLen) >= 0.80 && $score >= 70.0) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Memindai seluruh Master Temuan AI dan mengelompokkan baris-baris yang terindikasi duplikat.
     *
     * @return list<array{
     *   keeper: array{id: int, finding: string, answer: string, usage_count: int},
     *   duplicates: list<array{id: int, finding: string, answer: string, usage_count: int, reason: string, similarity: int}>
     * }>
     */
    public function findDuplicateGroups(AiFindingStandardService $standardService, int $limitGroups = 40): array
    {
        $standards = AiFindingStandard::orderByDesc('usage_count')
            ->orderByDesc('updated_at')
            ->get(['id', 'finding', 'answer', 'normalized_hash', 'usage_count', 'updated_at']);

        if ($standards->count() < 2) {
            return [];
        }

        $indexed = $standards->map(function (AiFindingStandard $s) use ($standardService): array {
            $lower = mb_strtolower($s->finding);

            return [
                'model' => $s,
                'lower' => $lower,
                'tokens' => $standardService->tokenizeWords($lower),
                'answer_norm' => $this->normalizeComparableText($s->answer),
            ];
        })->values()->all();

        $consumed = [];
        $groups = [];
        $total = count($indexed);

        for ($i = 0; $i < $total; $i++) {
            $base = $indexed[$i];
            /** @var AiFindingStandard $baseModel */
            $baseModel = $base['model'];
            if (isset($consumed[$baseModel->id])) {
                continue;
            }

            $dupes = [];
            for ($j = $i + 1; $j < $total; $j++) {
                $cand = $indexed[$j];
                /** @var AiFindingStandard $candModel */
                $candModel = $cand['model'];
                if (isset($consumed[$candModel->id])) {
                    continue;
                }

                $evaluation = $this->evaluatePairSimilarity($base, $cand, $standardService);
                if ($evaluation !== null) {
                    $consumed[$candModel->id] = true;
                    $dupes[] = [
                        'id' => (int) $candModel->id,
                        'finding' => $candModel->finding,
                        'answer' => $candModel->answer,
                        'usage_count' => (int) ($candModel->usage_count ?? 1),
                        'reason' => $evaluation['reason'],
                        'similarity' => (int) round($evaluation['similarity']),
                    ];
                }
            }

            if ($dupes !== []) {
                $consumed[$baseModel->id] = true;
                $groups[] = [
                    'keeper' => [
                        'id' => (int) $baseModel->id,
                        'finding' => $baseModel->finding,
                        'answer' => $baseModel->answer,
                        'usage_count' => (int) ($baseModel->usage_count ?? 1),
                    ],
                    'duplicates' => $dupes,
                ];

                if (count($groups) >= $limitGroups) {
                    break;
                }
            }
        }

        return $groups;
    }

    /**
     * Menggabungkan daftar kelompok duplikat yang disetujui Superadmin:
     * menjumlahkan `usage_count` ke baris utama (`keeper_id`) dan menghapus `remove_ids`.
     *
     * @param  list<array{keeper_id: int, remove_ids: list<int>}>  $merges
     * @return array{merged_groups: int, removed_count: int}
     */
    public function mergeGroups(array $merges, AiFindingStandardService $standardService): array
    {
        $mergedGroups = 0;
        $removedCount = 0;

        DB::transaction(function () use ($merges, &$mergedGroups, &$removedCount): void {
            foreach ($merges as $group) {
                $keeperId = (int) ($group['keeper_id'] ?? 0);
                $removeIds = array_values(array_filter(
                    array_map('intval', $group['remove_ids'] ?? []),
                    fn (int $id): bool => $id > 0 && $id !== $keeperId
                ));

                if ($keeperId <= 0 || $removeIds === []) {
                    continue;
                }

                $keeper = AiFindingStandard::find($keeperId);
                if (! $keeper) {
                    continue;
                }

                $toRemove = AiFindingStandard::whereIn('id', $removeIds)->get(['id', 'usage_count']);
                if ($toRemove->isEmpty()) {
                    continue;
                }

                $addedUsage = (int) $toRemove->sum(fn (AiFindingStandard $s): int => max(1, (int) ($s->usage_count ?? 1)));
                $keeper->usage_count = max(1, (int) ($keeper->usage_count ?? 1)) + $addedUsage;
                $keeper->save();

                $deleted = AiFindingStandard::whereIn('id', $toRemove->pluck('id'))->delete();
                $removedCount += $deleted;
                $mergedGroups++;
            }
        });

        if ($removedCount > 0) {
            $standardService->regenerateExcel();
        }

        return [
            'merged_groups' => $mergedGroups,
            'removed_count' => $removedCount,
        ];
    }

    /**
     * @param  array{model: AiFindingStandard, lower: string, tokens: list<string>, answer_norm: string}  $a
     * @param  array{model: AiFindingStandard, lower: string, tokens: list<string>, answer_norm: string}  $b
     * @return array{reason: string, similarity: float}|null
     */
    private function evaluatePairSimilarity(array $a, array $b, AiFindingStandardService $standardService): ?array
    {
        $sharedTokens = count(array_intersect($a['tokens'], $b['tokens']));
        $sameAnswer = $a['answer_norm'] !== '' && $a['answer_norm'] === $b['answer_norm'];

        if ($sharedTokens === 0 && ! $sameAnswer) {
            return null;
        }

        $score = $standardService->computeCandidateScore(
            findingLower: $a['lower'],
            findingTokens: $a['tokens'],
            findingHash: $a['model']->normalized_hash ?: '',
            candidateLower: $b['lower'],
            candidateTokens: $b['tokens'],
            candidateHash: $b['model']->normalized_hash ?: '',
        );

        if ($score >= self::DUPLICATE_SCAN_MIN_SIMILARITY) {
            return [
                'reason' => 'Kalimat temuan sangat mirip',
                'similarity' => min(99.0, $score),
            ];
        }

        if ($sameAnswer && $sharedTokens >= 1 && $score >= 48.0) {
            return [
                'reason' => 'Jawaban sama & topik serupa',
                'similarity' => min(95.0, max(75.0, $score + 20.0)),
            ];
        }

        return null;
    }

    private function normalizeComparableText(string $text): string
    {
        $clean = mb_strtolower(trim($text));
        $clean = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $clean);
        $clean = (string) preg_replace('/\s+/u', ' ', $clean);

        return trim($clean);
    }
}
