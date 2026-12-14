<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GeminiService
{
    private const PREFERRED_MODEL_CACHE_KEY = 'ai:gemini:preferred_model';

    private const SKIP_MODEL_CACHE_PREFIX = 'ai:gemini:skip_model:';

    public function apiKey(): ?string
    {
        return Setting::getApiKey('gemini_api_key', 'services.gemini.key');
    }

    /**
     * Memanggil Gemini API dengan output JSON terstruktur, prioritas model tercepat,
     * dan penonaktifan thinking overhead untuk latensi minimal.
     *
     * @return array{0: array<string, mixed>, 1: string}
     */
    public function generateJson(
        string $userPrompt,
        string $apiKey,
        int $maxOutputTokens = 2048,
        ?string $systemInstruction = null,
        ?array $responseSchema = null,
    ): array {
        $models = $this->orderedModels();
        $maxAttempts = max(1, (int) config('ai.max_attempts', 2));
        $models = array_slice($models, 0, $maxAttempts);
        $connectTimeout = max(2, (int) config('ai.connect_timeout', 5));
        $timeout = max(5, (int) config('ai.timeout', 12));
        $lastError = null;

        foreach ($models as $model) {
            try {
                $payload = $this->buildPayload(
                    model: $model,
                    userPrompt: $userPrompt,
                    maxOutputTokens: $maxOutputTokens,
                    systemInstruction: $systemInstruction,
                    responseSchema: $responseSchema,
                );

                $response = Http::connectTimeout($connectTimeout)
                    ->timeout($timeout)
                    ->acceptJson()
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post(
                        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                        $payload,
                    );

                if ($response->failed()) {
                    $status = $response->status();
                    $this->markModelFailure($model, $status);
                    $lastError = "HTTP {$status} pada {$model}";

                    continue;
                }

                $decoded = $this->extractJsonFromResponse($response->json());
                if (is_array($decoded)) {
                    Cache::put(self::PREFERRED_MODEL_CACHE_KEY, $model, 1800);

                    return [$decoded, $model];
                }

                $finish = data_get($response->json(), 'candidates.0.finishReason');
                $lastError = "Respons JSON tidak valid dari {$model}"
                    . ($finish ? " (finish={$finish})" : '');
            } catch (Throwable $e) {
                $this->markModelFailure($model, 0);
                $lastError = "Koneksi ke {$model} gagal: {$e->getMessage()}";
            }
        }

        throw new RuntimeException('Semua model AI gagal. Terakhir: '.$lastError);
    }

    /**
     * Mengurutkan daftar model sehingga model yang terakhir berhasil dicoba pertama,
     * dan model yang baru saja gagal (404/429/timeout) digeser ke urutan paling belakang.
     *
     * @return list<string>
     */
    public function orderedModels(): array
    {
        $configured = config('ai.models', [
            'gemini-3.5-flash-lite',
            'gemini-flash-lite-latest',
            'gemini-4-hydrogen',
            'gemini-3-flash-preview',
            'gemini-3.8-flash',
        ]);

        $preferred = Cache::get(self::PREFERRED_MODEL_CACHE_KEY);
        if (is_string($preferred) && in_array($preferred, $configured, true)) {
            $configured = array_values(array_unique(array_merge([$preferred], $configured)));
        }

        $healthy = [];
        $skipped = [];

        foreach ($configured as $model) {
            if (Cache::has(self::SKIP_MODEL_CACHE_PREFIX.$model)) {
                $skipped[] = $model;
            } else {
                $healthy[] = $model;
            }
        }

        return array_values(array_merge($healthy, $skipped));
    }

    private function buildPayload(
        string $model,
        string $userPrompt,
        int $maxOutputTokens,
        ?string $systemInstruction,
        ?array $responseSchema,
    ): array {
        $generationConfig = [
            'temperature' => 0.1,
            'maxOutputTokens' => $maxOutputTokens,
            'responseMimeType' => 'application/json',
        ];

        if ($responseSchema !== null) {
            $generationConfig['responseSchema'] = $responseSchema;
        }

        // Gunakan thinkingLevel MINIMAL pada model flash-lite agar respon ~1 detik.
        if ($this->supportsMinimalThinkingLevel($model)) {
            $generationConfig['thinkingConfig'] = [
                'thinkingLevel' => 'MINIMAL',
            ];
        }

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => $generationConfig,
        ];

        if ($systemInstruction !== null && trim($systemInstruction) !== '') {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => trim($systemInstruction)],
                ],
            ];
        }

        return $payload;
    }

    private function supportsMinimalThinkingLevel(string $model): bool
    {
        return str_contains($model, 'flash-lite');
    }

    private function markModelFailure(string $model, int $httpStatus): void
    {
        if (Cache::get(self::PREFERRED_MODEL_CACHE_KEY) === $model) {
            Cache::forget(self::PREFERRED_MODEL_CACHE_KEY);
        }

        // 404 (model tidak tersedia) di-skip 15 menit; 429/5xx/timeout di-skip 60 detik.
        $ttl = $httpStatus === 404 ? 900 : 60;
        Cache::put(self::SKIP_MODEL_CACHE_PREFIX.$model, $httpStatus ?: 'timeout', $ttl);
    }

    private function extractJsonFromResponse(mixed $json): ?array
    {
        if (! is_array($json)) {
            return null;
        }

        $parts = data_get($json, 'candidates.0.content.parts', []);
        if (! is_array($parts)) {
            return null;
        }

        $content = '';
        foreach ($parts as $part) {
            if (! empty($part['thought'])) {
                continue;
            }
            if (! empty($part['text']) && is_string($part['text'])) {
                $content = $part['text'];
                break;
            }
        }

        $content = trim((string) preg_replace(['/^```(?:json)?\s*/i', '/```\s*$/'], '', trim($content)));
        if ($content === '') {
            return null;
        }

        $decoded = json_decode($content, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $content, $matches)) {
            $fallback = json_decode($matches[0], true);
            if (is_array($fallback)) {
                return $fallback;
            }
        }

        // JSON terpotong (finishReason MAX_TOKENS): selamatkan objek-objek utuh
        // di dalam array "items" agar temuan yang sudah diproses tidak hilang.
        if (preg_match('/"items"\s*:\s*\[(.*)$/s', $content, $itemsMatch)) {
            $salvaged = $this->salvageItems($itemsMatch[1]);
            if ($salvaged !== []) {
                return ['items' => $salvaged, '_partial' => true];
            }
        }

        return null;
    }

    /** @return list<array<string,mixed>> */
    private function salvageItems(string $body): array
    {
        $items = [];
        $depth = 0;
        $start = null;
        $length = strlen($body);

        for ($i = 0; $i < $length; $i++) {
            $char = $body[$i];
            if ($char === '{') {
                if ($depth === 0) {
                    $start = $i;
                }
                $depth++;
            } elseif ($char === '}') {
                $depth--;
                if ($depth === 0 && $start !== null) {
                    $candidate = substr($body, $start, $i - $start + 1);
                    $decoded = json_decode($candidate, true);
                    if (is_array($decoded)) {
                        $items[] = $decoded;
                    }
                    $start = null;
                }
                if ($depth < 0) {
                    break;
                }
            } elseif ($char === ']' && $depth === 0) {
                break;
            }
        }

        return $items;
    }
}
