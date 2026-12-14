<?php

namespace App\Services\Ai;

use App\Models\AiFindingStandard;
use App\Models\Setting;
use App\Services\AiFindingStandardService;
use App\Services\GeminiService;
use Throwable;

class AiFindingCompletionService
{
    public function __construct(
        private readonly AiFindingStandardService $standardService,
        private readonly GeminiService $gemini,
    ) {}

    /**
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function checkTypo(string $text): array
    {
        $apiKey = $this->gemini->apiKey();
        if (! $apiKey) {
            return [
                'status' => 500,
                'payload' => ['error' => 'GEMINI_API_KEY belum dikonfigurasi (isi di menu Pengaturan atau .env)'],
            ];
        }

        $systemInstruction = Setting::getValue('ai_typo_prompt', config('ai.typo_prompt'))
            ."\n\nATURAN WAJIB:\n"
            ."- HANYA perbaiki salah ketik huruf (typo), spasi, tanda baca, huruf kapital awal kalimat, dan penomoran.\n"
            ."- DILARANG mengubah gaya bahasa, memparafrase, mengganti kata dengan sinonim/bahasa formal, atau menambah/menghapus kata.\n"
            .'- Kembalikan JSON murni dengan format: {"corrected": "teks yang sudah dikoreksi"}.';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'corrected' => ['type' => 'STRING'],
            ],
            'required' => ['corrected'],
        ];

        try {
            [$decoded, $model] = $this->gemini->generateJson(
                userPrompt: "Teks yang perlu dikoreksi:\n".$text,
                apiKey: $apiKey,
                maxOutputTokens: (int) config('ai.typo_max_output_tokens', 4096),
                systemInstruction: $systemInstruction,
                responseSchema: $schema,
            );
        } catch (Throwable $e) {
            return [
                'status' => 503,
                'payload' => ['error' => $e->getMessage()],
            ];
        }

        $corrected = is_string($decoded['corrected'] ?? null) ? $decoded['corrected'] : $text;

        return [
            'status' => 200,
            'payload' => [
                'original' => $text,
                'corrected' => $corrected,
                'changed' => $text !== $corrected,
                'model' => $model,
            ],
        ];
    }

    /**
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function completeFindings(string $text): array
    {
        $entries = $this->standardService->extractFindingEntries($text);
        if ($entries === []) {
            return [
                'status' => 422,
                'payload' => ['error' => 'Gunakan format nomor, misalnya: 1. Isi temuan.'],
            ];
        }

        $allStandards = AiFindingStandard::orderByDesc('usage_count')
            ->orderByDesc('updated_at')
            ->get(['id', 'finding', 'answer', 'normalized_hash', 'usage_count']);
        if ($allStandards->isEmpty()) {
            return [
                'status' => 422,
                'payload' => ['error' => 'Master Temuan AI masih kosong. Jalankan Pull Master melalui menu Riwayat & Sync.'],
            ];
        }

        $apiKey = $this->gemini->apiKey();
        if (! $apiKey) {
            return [
                'status' => 500,
                'payload' => ['error' => 'GEMINI_API_KEY belum dikonfigurasi (isi di menu Pengaturan atau .env)'],
            ];
        }

        $systemInstruction = Setting::getValue('ai_finding_prompt', config('ai.finding_prompt'))
            ."\n\nATURAN WAJIB:\n"
            ."- Pertahankan jumlah dan urutan index temuan.\n"
            ."- Field finding HANYA boleh memperbaiki salah ketik huruf (typo), huruf kapital awal kalimat, dan tanda titik akhir. DILARANG memparafrase, mengubah bahasa/susunan kata, mengganti pilihan kata, menambah/menghapus kata, atau menyalin redaksi dari daftar MASTER. Jika tidak ada typo, kembalikan teks temuan persis sama.\n"
            ."- standard_id hanya boleh memakai id dari daftar MASTER yang maknanya paling sesuai.\n"
            ."- Jika tidak ada standar yang sesuai, isi standard_id dengan null.\n"
            .'- Field answer cukup diisi bila standard_id null: tulis tindakan perbaikan yang benar '
            .'dan ringkas (maksimal 20 kata) sesuai kaidah kebersihan/operasional gerai. '
            ."Bila standard_id terisi, kosongkan answer (server memakai jawaban master).\n"
            .'- Kembalikan JSON murni: {"items":[{"index":1,"finding":"temuan setelah koreksi typo saja","standard_id":123,"answer":"..."}]}.';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'index' => ['type' => 'INTEGER'],
                            'finding' => ['type' => 'STRING'],
                            'standard_id' => ['type' => 'INTEGER', 'nullable' => true],
                            'answer' => ['type' => 'STRING'],
                        ],
                        'required' => ['index', 'finding', 'answer'],
                    ],
                ],
            ],
            'required' => ['items'],
        ];

        $batchSize = max(1, (int) config('ai.findings_batch', 10));
        $maxOutputTokens = max(1024, (int) config('ai.findings_max_output_tokens', 4096));

        $aiItems = [];
        $usedModels = [];
        $batchErrors = [];

        foreach (array_chunk($entries, $batchSize, true) as $chunk) {
            $numbers = array_keys($chunk);
            $chunkFindings = array_map(fn (array $entry): string => $entry['finding'], $chunk);

            $candidateStandards = $this->standardService->selectRelevantStandards($chunkFindings, $allStandards);
            if ($candidateStandards->isEmpty()) {
                $candidateStandards = $allStandards->take((int) config('ai.max_candidate_standards', 60));
            }

            $temuanPayload = array_map(
                fn (int $index): array => ['index' => $index + 1, 'finding' => $entries[$index]['finding']],
                $numbers
            );
            $masterPayload = $candidateStandards
                ->map(fn (AiFindingStandard $s) => ['id' => $s->id, 'finding' => $s->finding])
                ->values()
                ->all();

            $userPrompt = 'TEMUAN: '.json_encode($temuanPayload, JSON_UNESCAPED_UNICODE)
                ."\n\nMASTER: ".json_encode($masterPayload, JSON_UNESCAPED_UNICODE);

            try {
                [$decoded, $model] = $this->gemini->generateJson(
                    userPrompt: $userPrompt,
                    apiKey: $apiKey,
                    maxOutputTokens: $maxOutputTokens,
                    systemInstruction: $systemInstruction,
                    responseSchema: $schema,
                );

                $usedModels[$model] = true;
                foreach (($decoded['items'] ?? []) as $item) {
                    $index = (int) ($item['index'] ?? 0);
                    if ($index > 0) {
                        $aiItems[$index] = $item;
                    }
                }
            } catch (Throwable $e) {
                $batchErrors[] = $e->getMessage();
            }
        }

        if ($aiItems === []) {
            $batchErrors[] = 'AI tidak merespons, penjelasan diisi dari master temuan.';
        }

        $model = $usedModels === [] ? 'master temuan' : implode(', ', array_keys($usedModels));

        $masterById = $allStandards->keyBy('id');
        $masterByHash = $allStandards->keyBy(
            fn (AiFindingStandard $s): string => $s->normalized_hash ?: $this->standardService->normalizedHash($s->finding)
        );
        $aiItemsCollection = collect($aiItems);
        $resultLines = [];
        $unmatched = [];

        foreach ($entries as $index => $entry) {
            $number = $index + 1;
            $originalFinding = $entry['finding'];
            $existingAnswer = $entry['existing_answer'];
            $aiItem = $aiItemsCollection->get($number, []);

            $correctedFinding = trim((string) ($aiItem['finding'] ?? $originalFinding));
            $correctedFinding = $this->standardService->normalizeFinding($correctedFinding);
            $correctedFinding = trim((string) preg_replace('/^\d+[.)]\s*/u', '', $correctedFinding));
            if ($correctedFinding === '' || mb_strlen($correctedFinding) > 2000) {
                $correctedFinding = $originalFinding;
            } else {
                $correctedFinding = $this->guardTypoOnlyFinding($originalFinding, $correctedFinding);
            }

            $standardId = isset($aiItem['standard_id']) ? (int) $aiItem['standard_id'] : 0;
            $standard = $standardId > 0 ? $masterById->get($standardId) : null;

            if (! $standard) {
                $standard = $masterByHash->get($this->standardService->normalizedHash($correctedFinding))
                    ?? $masterByHash->get($this->standardService->normalizedHash($originalFinding));
            }

            if (! $standard) {
                $standard = $this->standardService->findBestStandardInCollection($correctedFinding, $allStandards)['standard'] ?? null;
            }

            $resultLines[] = $number.'. '.$correctedFinding;
            $rawAiAnswer = trim((string) ($aiItem['answer'] ?? ''));
            $aiAnswer = $rawAiAnswer !== '' ? $this->standardService->displayAnswer($rawAiAnswer) : '';

            if ($standard) {
                $resultLines[] = $this->standardService->displayAnswer($standard->answer);
            } elseif (mb_strlen($aiAnswer) >= 8) {
                $resultLines[] = $aiAnswer;
            } elseif ($existingAnswer !== null) {
                $resultLines[] = $this->standardService->displayAnswer($existingAnswer);
            } else {
                $unmatched[] = $number;
            }
        }

        $completed = implode("\n", $resultLines);

        return [
            'status' => 200,
            'payload' => [
                'original' => $text,
                'corrected' => $completed,
                'changed' => trim($text) !== $completed,
                'unmatched' => $unmatched,
                'model' => $model,
                'warning' => $batchErrors === []
                    ? null
                    : 'Sebagian temuan gagal diproses AI: '.implode(' | ', array_unique($batchErrors)),
            ],
        ];
    }

    /**
     * Memastikan perubahan AI pada kalimat temuan hanya sebatas perbaikan typo,
     * spasi, huruf kapital, atau tanda baca — bukan parafrase/ubah gaya bahasa
     * ataupun menyalin redaksi dari daftar MASTER.
     */
    public function guardTypoOnlyFinding(string $original, string $candidate): string
    {
        $origClean = trim((string) preg_replace('/\s+/u', ' ', $original));
        $candClean = trim((string) preg_replace('/\s+/u', ' ', $candidate));

        if ($candClean === '' || $origClean === '') {
            return $original;
        }

        $origCompare = mb_strtolower(rtrim($origClean, ".,;:!? \t"));
        $candCompare = mb_strtolower(rtrim($candClean, ".,;:!? \t"));

        // Hanya ubah huruf besar/kecil atau tanda baca akhir.
        if ($origCompare === $candCompare) {
            return $candidate;
        }

        // Hanya ubah pemisahan spasi (mis. "tandonair" -> "tandon air").
        $origCompact = (string) preg_replace('/[\s\-]+/u', '', $origCompare);
        $candCompact = (string) preg_replace('/[\s\-]+/u', '', $candCompare);
        if ($origCompact === $candCompact) {
            return $candidate;
        }

        similar_text($origCompare, $candCompare, $overallPct);
        if ($overallPct < 75.0) {
            return $original;
        }

        $origWords = preg_split('/[^\p{L}\p{N}]+/u', $origCompare, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $candWords = preg_split('/[^\p{L}\p{N}]+/u', $candCompare, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $wordDiff = abs(count($origWords) - count($candWords));
        if ($wordDiff > 1) {
            return $original;
        }

        if ($wordDiff === 1) {
            return $overallPct >= 88.0 ? $candidate : $original;
        }

        foreach ($origWords as $idx => $origWord) {
            $candWord = $candWords[$idx] ?? '';
            if ($origWord === $candWord) {
                continue;
            }

            // Jangan pernah izinkan perubahan angka (mis. ukuran, TDS, jumlah unit).
            if (ctype_digit($origWord) || ctype_digit($candWord)) {
                return $original;
            }

            $len = max(mb_strlen($origWord), mb_strlen($candWord));
            $maxEdit = $len <= 3 ? 1 : ($len <= 7 ? 2 : 3);

            similar_text($origWord, $candWord, $wordPct);
            $distance = levenshtein($origWord, $candWord);

            if ($distance > $maxEdit || $wordPct < 60.0) {
                return $original;
            }
        }

        return $candidate;
    }
}
