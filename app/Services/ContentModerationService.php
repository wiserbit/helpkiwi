<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContentModerationService
{
    public const DEFAULT_MODEL = 'omni-moderation-latest';

    public const REFUSAL_MESSAGE = "I can't help with that request. Please ask a question related to this website.";

    public function __construct(
        protected AiSettingsService $aiSettings,
    ) {}

    /**
     * Moderate visitor text via OpenAI's free /v1/moderations endpoint.
     * Fails open on network timeout or transient provider error so widgets never break.
     *
     * @return array{flagged: bool, categories: list<string>}
     */
    public function check(string $text): array
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return ['flagged' => false, 'categories' => []];
        }

        $settings = $this->aiSettings->resolved();
        if (! ($settings['moderation_enabled'] ?? true)) {
            return ['flagged' => false, 'categories' => []];
        }

        $apiKey = (string) ($settings['api_key'] ?? '');
        if ($apiKey === '') {
            return ['flagged' => false, 'categories' => []];
        }

        $baseUrl = rtrim((string) ($settings['base_url'] ?? 'https://api.openai.com/v1'), '/');
        $model = trim((string) ($settings['moderation_model'] ?? self::DEFAULT_MODEL)) ?: self::DEFAULT_MODEL;

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->withToken($apiKey)
                ->withoutRedirecting()
                ->connectTimeout(2)
                ->timeout(4)
                ->post($baseUrl.'/moderations', [
                    'model' => $model,
                    'input' => mb_substr($trimmed, 0, 8000),
                ]);

            if (! $response->successful()) {
                Log::warning('HelpKiwi content moderation returned non-2xx status.', [
                    'status' => $response->status(),
                ]);

                return ['flagged' => false, 'categories' => []];
            }

            $result = $response->json('results.0');
            if (! is_array($result) || ! is_bool($result['flagged'] ?? null)) {
                return ['flagged' => false, 'categories' => []];
            }

            if (! $result['flagged']) {
                return ['flagged' => false, 'categories' => []];
            }

            $categories = [];
            foreach (($result['categories'] ?? []) as $name => $matched) {
                if (is_string($name) && $matched === true) {
                    $categories[] = $name;
                }
            }

            return [
                'flagged' => true,
                'categories' => array_values(array_unique($categories)),
            ];
        } catch (Throwable $e) {
            Log::warning('HelpKiwi content moderation unavailable; failing open.', [
                'error' => $e->getMessage(),
            ]);

            return ['flagged' => false, 'categories' => []];
        }
    }
}
