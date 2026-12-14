<?php

namespace App\Services;

use App\Models\AiFindingStandard;
use App\Models\Setting;
use App\Services\Ai\AiFindingSpreadsheetService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AiFindingStandardService
{
    public const AUTO_LEARN_MODE_SETTING_KEY = 'ai_finding_auto_learn_mode';

    public const MODE_SMART_DEDUPE = 'smart_dedupe';

    public const MODE_LOCKED = 'locked';

    public function __construct(
        private ?AiFindingDeduplicatorService $deduplicator = null,
        private ?AiFindingSpreadsheetService $spreadsheet = null,
    ) {
        $this->deduplicator ??= new AiFindingDeduplicatorService;
        $this->spreadsheet ??= new AiFindingSpreadsheetService;
    }

    public function autoLearnMode(): string
    {
        $mode = (string) Setting::getValue(self::AUTO_LEARN_MODE_SETTING_KEY, self::MODE_SMART_DEDUPE);

        return in_array($mode, [self::MODE_SMART_DEDUPE, self::MODE_LOCKED], true)
            ? $mode
            : self::MODE_SMART_DEDUPE;
    }

    public function extractFindings(string $text): array
    {
        return array_column($this->extractFindingEntries($text), 'finding');
    }

    /**
     * Mengekstrak daftar temuan bernomor beserta jawaban manual dalam tanda kurung "(...)"
     * apabila sudah pernah ditulis oleh petugas di bawah baris temuan terkait.
     *
     * @return list<array{finding: string, existing_answer: ?string}>
     */
    public function extractFindingEntries(string $text): array
    {
        preg_match_all('/(?:^|\R)\s*\d+\.\s*(.+?)(?=\R\s*\d+\.\s|\z)/su', trim($text), $matches);

        return collect($matches[1] ?? [])->map(function (string $block): ?array {
            $lines = preg_split('/\R/u', trim($block)) ?: [];
            $finding = trim((string) array_shift($lines));
            if ($finding === '') {
                return null;
            }

            $rest = trim(implode("\n", $lines));
            $existingAnswer = null;
            if ($rest !== '' && str_starts_with($rest, '(') && str_ends_with($rest, ')')) {
                $normalized = $this->normalizeAnswer($rest);
                if ($normalized !== '') {
                    $existingAnswer = $normalized;
                }
            }

            return [
                'finding' => $finding,
                'existing_answer' => $existingAnswer,
            ];
        })->filter()->values()->all();
    }

    /**
     * Memilih kandidat standar master yang paling relevan untuk kumpulan temuan
     * menggunakan kombinasi kecocokan hash, overlap token kata, dan kemiripan karakter.
     *
     * @param  list<string>  $findings
     * @param  Collection<int, AiFindingStandard>  $standards
     * @return Collection<int, AiFindingStandard>
     */
    public function selectRelevantStandards(array $findings, Collection $standards): Collection
    {
        $maxTotal = max(10, (int) config('ai.max_candidate_standards', 60));
        $perFinding = max(5, (int) config('ai.per_finding_candidates', 15));

        if ($standards->count() <= $maxTotal || $findings === []) {
            return $standards->values();
        }

        $indexedStandards = $standards->map(function (AiFindingStandard $standard): array {
            $lower = mb_strtolower($standard->finding);

            return [
                'model' => $standard,
                'lower' => $lower,
                'tokens' => $this->tokenizeWords($lower),
                'hash' => $standard->normalized_hash ?: $this->normalizedHash($standard->finding),
            ];
        })->all();

        $selectedById = [];
        $maxScoreById = [];

        foreach ($findings as $finding) {
            $findingLower = mb_strtolower($finding);
            $findingTokens = $this->tokenizeWords($findingLower);
            $findingHash = $this->normalizedHash($finding);

            $scoredForFinding = [];
            foreach ($indexedStandards as $entry) {
                /** @var AiFindingStandard $model */
                $model = $entry['model'];
                $score = $this->scoreCandidate(
                    findingLower: $findingLower,
                    findingTokens: $findingTokens,
                    findingHash: $findingHash,
                    candidateLower: $entry['lower'],
                    candidateTokens: $entry['tokens'],
                    candidateHash: $entry['hash'],
                );

                // Bonus kecil berbasis usage_count (maks +6 poin) agar standar yang sering dipakai di lapangan
                // diprioritaskan ketika ada beberapa kandidat dengan skor kemiripan berdekatan.
                $usageBoost = min(6.0, log(1 + max(0, (int) ($model->usage_count ?? 1))) * 2.0);
                $score += $usageBoost;

                $scoredForFinding[] = ['model' => $model, 'score' => $score];
                if (! isset($maxScoreById[$model->id]) || $score > $maxScoreById[$model->id]) {
                    $maxScoreById[$model->id] = $score;
                }
            }

            usort($scoredForFinding, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

            foreach (array_slice($scoredForFinding, 0, $perFinding) as $winner) {
                /** @var AiFindingStandard $winnerModel */
                $winnerModel = $winner['model'];
                $selectedById[$winnerModel->id] = $winnerModel;
            }
        }

        $selected = collect($selectedById)
            ->sortByDesc(fn (AiFindingStandard $s): float => $maxScoreById[$s->id] ?? 0.0)
            ->take($maxTotal)
            ->values();

        if ($selected->count() < $maxTotal) {
            $needed = $maxTotal - $selected->count();
            $alreadyPicked = $selected->pluck('id')->flip();
            $extras = $standards
                ->reject(fn (AiFindingStandard $s): bool => $alreadyPicked->has($s->id))
                ->sortByDesc(fn (AiFindingStandard $s): float => $maxScoreById[$s->id] ?? 0.0)
                ->take($needed);
            $selected = $selected->concat($extras)->values();
        }

        return $selected;
    }

    public function normalizeFinding(string $finding): string
    {
        $finding = trim($finding);
        // Bersihkan penomoran/bullet yang lolos, tanpa menyentuh angka jumlah ("1 buah", "2.5 liter").
        $finding = (string) preg_replace('/^[\-\*\x{2022}\x{25CF}\x{2023}\s]+/u', '', $finding);
        $finding = (string) preg_replace('/^\.\s+/u', '', $finding);
        $finding = (string) preg_replace('/^\d+\.\s+(?=\D)/u', '', $finding);

        return trim($finding);
    }

    public function normalizeAnswer(string $answer): string
    {
        $answer = trim($answer);
        // Master disimpan tanpa tanda kurung luar; pembungkusan "(...)" dilakukan saat ditempel ke textbox.
        if (str_starts_with($answer, '(') && str_ends_with($answer, ')')) {
            $answer = trim(mb_substr($answer, 1, -1));
        }

        return $answer;
    }

    public function displayAnswer(string $answer): string
    {
        $answer = trim($answer);
        if ($answer !== '' && str_starts_with($answer, '(') && str_ends_with($answer, ')')) {
            return $answer;
        }

        return '('.$answer.')';
    }

    public function extractPairs(string $text): array
    {
        preg_match_all('/(?:^|\R)\s*\d+\.\s*(.+?)(?=\R\s*\d+\.\s|\z)/su', trim($text), $matches);

        return collect($matches[1] ?? [])->map(function (string $block): ?array {
            $lines = preg_split('/\R/u', trim($block)) ?: [];
            $finding = $this->normalizeFinding((string) array_shift($lines));
            $answer = trim(implode("\n", $lines));

            if ($finding === '' || $answer === '' || ! str_starts_with($answer, '(') || ! str_ends_with($answer, ')')) {
                return null;
            }

            $answer = $this->normalizeAnswer($answer);

            return $answer === '' ? null : ['finding' => $finding, 'answer' => $answer];
        })->filter()->values()->all();
    }

    public function learnFromText(string $text, ?int $userId, string $reportType, int $reportId): int
    {
        if ($this->autoLearnMode() === self::MODE_LOCKED) {
            return 0;
        }

        $pairs = $this->extractPairs($text);
        if ($pairs === []) {
            return 0;
        }

        $excelNeedsRefresh = false;

        DB::transaction(function () use ($pairs, $userId, $reportType, $reportId, &$excelNeedsRefresh): void {
            foreach ($pairs as $pair) {
                $hash = $this->normalizedHash($pair['finding']);
                $standard = AiFindingStandard::where('normalized_hash', $hash)->first();

                if ($standard) {
                    $changed = $standard->answer !== $pair['answer'] || $standard->finding !== $pair['finding'];
                    $standard->fill([
                        'finding' => $pair['finding'],
                        'answer' => $pair['answer'],
                        'usage_count' => max(1, (int) ($standard->usage_count ?? 1)) + 1,
                        'last_used_at' => now(),
                        'source_report_type' => $reportType,
                        'source_report_id' => $reportId,
                        'updated_by_user_id' => $userId,
                    ])->save();
                    if ($changed) {
                        $excelNeedsRefresh = true;
                    }

                    continue;
                }

                // Smart Deduplication: bila sangat mirip dengan master yang sudah ada,
                // jangan buat baris baru — cukup naikkan usage_count pada master kanonik.
                $similar = $this->deduplicator->findSemanticDuplicate($pair['finding'], $pair['answer'], $this);
                if ($similar) {
                    $similar->fill([
                        'usage_count' => max(1, (int) ($similar->usage_count ?? 1)) + 1,
                        'last_used_at' => now(),
                    ])->save();

                    continue;
                }

                AiFindingStandard::create([
                    'normalized_hash' => $hash,
                    'finding' => $pair['finding'],
                    'answer' => $pair['answer'],
                    'usage_count' => 1,
                    'last_used_at' => now(),
                    'source_report_type' => $reportType,
                    'source_report_id' => $reportId,
                    'created_by_user_id' => $userId,
                    'updated_by_user_id' => $userId,
                ]);
                $excelNeedsRefresh = true;
            }
        });

        if ($excelNeedsRefresh) {
            $this->regenerateExcel();
        }

        return count($pairs);
    }

    public function import(UploadedFile $file, ?int $userId): int
    {
        $rows = $this->spreadsheet->readImportRows($file, $this);
        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File tidak berisi baris data. Isi kolom Temuan dan Jawaban Temuan di bawah baris header.',
            ]);
        }

        DB::transaction(function () use ($rows, $userId): void {
            foreach ($rows as $row) {
                $standard = AiFindingStandard::firstOrNew([
                    'normalized_hash' => $this->normalizedHash($row['finding']),
                ]);
                if (! $standard->exists) {
                    $standard->created_by_user_id = $userId;
                }
                $standard->fill([
                    'finding' => $row['finding'],
                    'answer' => $row['answer'],
                    'updated_by_user_id' => $userId,
                ])->save();
            }
        });

        $this->regenerateExcel();

        return count($rows);
    }

    public function regenerateExcel(): string
    {
        return $this->spreadsheet->regenerateExcel();
    }

    /**
     * Cari standar paling mirip dari koleksi yang sudah dimuat di memori
     * (menghindari query DB berulang saat memproses banyak temuan).
     *
     * @param  Collection<int, AiFindingStandard>  $standards
     * @return array{standard: AiFindingStandard, score: float}|null
     */
    public function findBestStandardInCollection(string $finding, Collection $standards, float $minScore = 55.0): ?array
    {
        $finding = $this->normalizeFinding($finding);
        if ($finding === '' || $standards->isEmpty()) {
            return null;
        }

        $hash = $this->normalizedHash($finding);
        $lower = mb_strtolower($finding);
        $tokens = $this->tokenizeWords($lower);

        $best = null;
        $bestScore = 0.0;
        foreach ($standards as $candidate) {
            $candidateHash = $candidate->normalized_hash ?: $this->normalizedHash($candidate->finding);
            if ($candidateHash === $hash) {
                return ['standard' => $candidate, 'score' => 1000.0];
            }

            $candidateLower = mb_strtolower($candidate->finding);
            $score = $this->scoreCandidate(
                $lower,
                $tokens,
                $hash,
                $candidateLower,
                $this->tokenizeWords($candidateLower),
                $candidateHash,
            );

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $best !== null && $bestScore >= $minScore
            ? ['standard' => $best, 'score' => $bestScore]
            : null;
    }

    /**
     * Cari standar paling mirip untuk satu temuan (cadangan bila AI tidak memberi standard_id).
     *
     * @return array{standard: AiFindingStandard, score: float}|null
     */
    public function findBestStandard(string $finding, float $minScore = 55.0): ?array
    {
        $finding = $this->normalizeFinding($finding);
        if ($finding === '') {
            return null;
        }

        $hash = $this->normalizedHash($finding);
        $exact = AiFindingStandard::where('normalized_hash', $hash)->first();
        if ($exact) {
            return ['standard' => $exact, 'score' => 1000.0];
        }

        $lower = mb_strtolower($finding);
        $tokens = $this->tokenizeWords($lower);

        // Pra-saring: ambil kandidat yang memuat kata-kata terpanjang, agar tidak
        // menghitung skor untuk seluruh ribuan baris master.
        $keywords = collect($tokens)
            ->filter(fn (string $t): bool => mb_strlen($t) >= 5)
            ->sortByDesc(fn (string $t): int => mb_strlen($t))
            ->take(3)
            ->values();

        $query = AiFindingStandard::query();
        if ($keywords->isNotEmpty()) {
            $query->where(function ($q) use ($keywords): void {
                foreach ($keywords as $word) {
                    $q->orWhere('finding', 'like', '%'.$word.'%');
                }
            });
        }

        $candidates = $query->limit(400)->get();
        if ($candidates->isEmpty()) {
            return null;
        }

        $best = null;
        $bestScore = 0.0;
        foreach ($candidates as $candidate) {
            $candidateLower = mb_strtolower($candidate->finding);
            $score = $this->scoreCandidate(
                $lower,
                $tokens,
                $hash,
                $candidateLower,
                $this->tokenizeWords($candidateLower),
                $candidate->normalized_hash ?: $this->normalizedHash($candidate->finding),
            );

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $best !== null && $bestScore >= $minScore
            ? ['standard' => $best, 'score' => $bestScore]
            : null;
    }

    public function normalizedHash(string $finding): string
    {
        $normalized = preg_replace('/^\s*\d+\.\s*/u', '', $finding);
        $normalized = preg_replace('/\s+/u', ' ', mb_strtolower(trim((string) $normalized)));

        return hash('sha256', rtrim((string) $normalized, ".,;:!? \t\n\r\0\x0B"));
    }

    /**
     * @param  list<string>  $findingTokens
     * @param  list<string>  $candidateTokens
     */
    public function computeCandidateScore(
        string $findingLower,
        array $findingTokens,
        string $findingHash,
        string $candidateLower,
        array $candidateTokens,
        string $candidateHash,
    ): float {
        return $this->scoreCandidate(
            $findingLower,
            $findingTokens,
            $findingHash,
            $candidateLower,
            $candidateTokens,
            $candidateHash,
        );
    }

    /**
     * @param  list<string>  $findingTokens
     * @param  list<string>  $candidateTokens
     */
    private function scoreCandidate(
        string $findingLower,
        array $findingTokens,
        string $findingHash,
        string $candidateLower,
        array $candidateTokens,
        string $candidateHash,
    ): float {
        if ($findingHash === $candidateHash) {
            return 1000.0;
        }

        $score = 0.0;
        if ($findingLower !== '' && $candidateLower !== '') {
            if (str_contains($candidateLower, $findingLower) || str_contains($findingLower, $candidateLower)) {
                $score += 45.0;
            }
        }

        $sharedTokens = 0;
        if ($findingTokens !== [] && $candidateTokens !== []) {
            $candidateSet = array_flip($candidateTokens);
            foreach ($findingTokens as $token) {
                if (isset($candidateSet[$token])) {
                    $sharedTokens++;
                } elseif (mb_strlen($token) >= 4) {
                    // Toleransi typo ringan pada prefix kata (4 huruf pertama sama)
                    $prefix = mb_substr($token, 0, 4);
                    foreach ($candidateTokens as $cToken) {
                        if (str_starts_with($cToken, $prefix)) {
                            $sharedTokens += 0.6;
                            break;
                        }
                    }
                }
            }

            $unionCount = max(1, count(array_unique(array_merge($findingTokens, $candidateTokens))));
            $score += ($sharedTokens / $unionCount) * 80.0;
        }

        // Hanya jalankan similar_text jika ada overlap kata/prefix atau kalimat pendek,
        // sehingga tidak membebani CPU untuk ratusan baris yang sama sekali tidak berhubungan.
        if ($sharedTokens > 0 || $score > 0 || mb_strlen($findingLower) < 25) {
            similar_text($findingLower, $candidateLower, $charSimilarity);
            $score += $charSimilarity * 0.5;
        }

        return $score;
    }

    /**
     * @return list<string>
     */
    public function tokenizeWords(string $lowerText): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $lowerText, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            fn (string $word): bool => mb_strlen($word) >= 2
        )));
    }
}
