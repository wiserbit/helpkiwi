<?php

namespace App\Services;

use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AiSettingsService
{
    public const API_MODE_RESPONSES = 'responses';

    public const API_MODE_CHAT_COMPLETIONS = 'chat_completions';

    public const VALID_API_MODES = [
        self::API_MODE_RESPONSES,
        self::API_MODE_CHAT_COMPLETIONS,
    ];

    /**
     * Preset model catalog shown in /admin/ai-settings.
     *
     * @return list<array{id: string, label: string, api_mode: string, description: string, recommended: bool}>
     */
    public function presetModels(): array
    {
        return [
            [
                'id' => 'gpt-6-luna',
                'label' => 'Luna 6 (gpt-6-luna)',
                'api_mode' => self::API_MODE_RESPONSES,
                'description' => 'Fast, high-accuracy Responses API model (recommended default).',
                'recommended' => true,
            ],
            [
                'id' => 'gpt-5.4-mini',
                'label' => 'GPT-5.4 Mini (gpt-5.4-mini)',
                'api_mode' => self::API_MODE_RESPONSES,
                'description' => 'Balanced speed and reasoning via OpenAI Responses API.',
                'recommended' => false,
            ],
            [
                'id' => 'gpt-4o-mini',
                'label' => 'GPT-4o Mini (gpt-4o-mini)',
                'api_mode' => self::API_MODE_CHAT_COMPLETIONS,
                'description' => 'Classic cost-effective Chat Completions model.',
                'recommended' => false,
            ],
            [
                'id' => 'gpt-4.1-mini',
                'label' => 'GPT-4.1 Mini (gpt-4.1-mini)',
                'api_mode' => self::API_MODE_RESPONSES,
                'description' => 'Fast instruction-following model supporting Responses API.',
                'recommended' => false,
            ],
        ];
    }

    public function currentRecord(): ?AiSetting
    {
        try {
            if (! Schema::hasTable('ai_settings')) {
                return null;
            }

            return AiSetting::query()
                ->with('updatedBy:id,name,email')
                ->orderBy('id')
                ->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Resolve effective LLM settings (DB overrides -> config('helpkiwi.llm') defaults).
     *
     * @return array{
     *     model: string,
     *     api_mode: string,
     *     base_url: string,
     *     api_key: string,
     *     timeout: int,
     *     prompt_caching: bool,
     *     max_output_tokens: int,
     *     temperature: float,
     *     credentials_configured: bool,
     *     updated_at: ?string,
     *     updated_by: ?array{id: int, name: string, email: string}
     * }
     */
    public function resolved(): array
    {
        $record = $this->currentRecord();

        $configModel = trim((string) config('helpkiwi.llm.model', 'gpt-6-luna'));
        $model = ($record !== null && is_string($record->model) && trim($record->model) !== '')
            ? trim($record->model)
            : ($configModel !== '' ? $configModel : 'gpt-6-luna');

        $configMode = trim((string) config('helpkiwi.llm.api_mode', self::API_MODE_RESPONSES));
        $rawMode = ($record !== null && is_string($record->api_mode) && trim($record->api_mode) !== '')
            ? trim($record->api_mode)
            : $configMode;
        $apiMode = in_array($rawMode, self::VALID_API_MODES, true)
            ? $rawMode
            : self::API_MODE_RESPONSES;

        $configBaseUrl = rtrim(trim((string) config('helpkiwi.llm.base_url', 'https://api.openai.com/v1')), '/');
        $baseUrl = ($record !== null && is_string($record->base_url) && trim($record->base_url) !== '')
            ? rtrim(trim($record->base_url), '/')
            : ($configBaseUrl !== '' ? $configBaseUrl : 'https://api.openai.com/v1');

        $apiKey = trim((string) config('helpkiwi.llm.api_key', ''));
        $timeout = max(5, (int) config('helpkiwi.llm.timeout', 30));

        $promptCaching = ($record !== null && $record->prompt_caching !== null)
            ? (bool) $record->prompt_caching
            : (bool) config('helpkiwi.llm.prompt_caching', true);

        $maxOutputTokens = ($record !== null && $record->max_output_tokens !== null && $record->max_output_tokens > 0)
            ? (int) $record->max_output_tokens
            : max(100, (int) config('helpkiwi.llm.max_output_tokens', 800));

        $temperature = ($record !== null && $record->temperature !== null)
            ? (float) $record->temperature
            : (float) config('helpkiwi.llm.temperature', 0.2);

        $inputCostPer1m = ($record !== null && $record->input_cost_per_1m !== null)
            ? (float) $record->input_cost_per_1m
            : (float) config('helpkiwi.llm.input_cost_per_1m', 0.25);

        $outputCostPer1m = ($record !== null && $record->output_cost_per_1m !== null)
            ? (float) $record->output_cost_per_1m
            : (float) config('helpkiwi.llm.output_cost_per_1m', 0.75);

        $moderationEnabled = ($record !== null && $record->moderation_enabled !== null)
            ? (bool) $record->moderation_enabled
            : (bool) config('helpkiwi.llm.moderation_enabled', true);

        $configModModel = trim((string) config('helpkiwi.llm.moderation_model', ContentModerationService::DEFAULT_MODEL));
        $moderationModel = ($record !== null && is_string($record->moderation_model) && trim($record->moderation_model) !== '')
            ? trim($record->moderation_model)
            : ($configModModel !== '' ? $configModModel : ContentModerationService::DEFAULT_MODEL);

        $markdownResponses = ($record !== null && $record->markdown_responses !== null)
            ? (bool) $record->markdown_responses
            : (bool) config('helpkiwi.llm.markdown_responses', true);

        $blocklistEnabled = ($record !== null && $record->blocklist_enabled !== null)
            ? (bool) $record->blocklist_enabled
            : (bool) config('helpkiwi.llm.blocklist_enabled', true);

        $blocklistWords = ($record !== null && $record->blocklist_words !== null)
            ? (string) $record->blocklist_words
            : (string) config('helpkiwi.llm.blocklist_words', '');

        $publicWidgetSiteKey = ($record !== null && is_string($record->public_widget_site_key) && trim($record->public_widget_site_key) !== '')
            ? trim($record->public_widget_site_key)
            : trim((string) config('helpkiwi.public_widget_site_key', ''));

        $csatEnabled = ($record !== null && $record->csat_enabled !== null)
            ? (bool) $record->csat_enabled
            : (bool) config('helpkiwi.csat_enabled', true);

        $updatedBy = $record?->updatedBy
            ? [
                'id' => $record->updatedBy->id,
                'name' => $record->updatedBy->name,
                'email' => $record->updatedBy->email,
            ]
            : null;

        return [
            'model' => $model,
            'api_mode' => $apiMode,
            'base_url' => $baseUrl,
            'api_key' => $apiKey,
            'timeout' => $timeout,
            'prompt_caching' => $promptCaching,
            'max_output_tokens' => $maxOutputTokens,
            'temperature' => $temperature,
            'input_cost_per_1m' => $inputCostPer1m,
            'output_cost_per_1m' => $outputCostPer1m,
            'moderation_enabled' => $moderationEnabled,
            'moderation_model' => $moderationModel,
            'markdown_responses' => $markdownResponses,
            'blocklist_enabled' => $blocklistEnabled,
            'blocklist_words' => $blocklistWords,
            'public_widget_site_key' => $publicWidgetSiteKey !== '' ? $publicWidgetSiteKey : null,
            'csat_enabled' => $csatEnabled,
            'credentials_configured' => $apiKey !== '',
            'updated_at' => $record?->updated_at?->toIso8601String(),
            'updated_by' => $updatedBy,
        ];
    }

    /**
     * Safe version of resolved settings for Inertia/JSON responses (never includes api_key).
     *
     * @return array<string, mixed>
     */
    public function publicResolved(): array
    {
        $resolved = $this->resolved();
        unset($resolved['api_key']);

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, ?User $actor = null): AiSetting
    {
        $record = AiSetting::query()->orderBy('id')->first() ?? new AiSetting;

        $record->fill([
            'model' => isset($data['model']) && trim((string) $data['model']) !== ''
                ? trim((string) $data['model'])
                : null,
            'api_mode' => isset($data['api_mode']) && in_array($data['api_mode'], self::VALID_API_MODES, true)
                ? $data['api_mode']
                : null,
            'base_url' => isset($data['base_url']) && trim((string) $data['base_url']) !== ''
                ? rtrim(trim((string) $data['base_url']), '/')
                : null,
            'prompt_caching' => array_key_exists('prompt_caching', $data) && $data['prompt_caching'] !== null
                ? (bool) $data['prompt_caching']
                : null,
            'max_output_tokens' => isset($data['max_output_tokens']) && $data['max_output_tokens'] !== ''
                ? (int) $data['max_output_tokens']
                : null,
            'temperature' => isset($data['temperature']) && $data['temperature'] !== ''
                ? (float) $data['temperature']
                : null,
            'updated_by_user_id' => $actor?->id,
        ]);

        if (array_key_exists('input_cost_per_1m', $data)) {
            $record->input_cost_per_1m = ($data['input_cost_per_1m'] !== null && $data['input_cost_per_1m'] !== '')
                ? (float) $data['input_cost_per_1m']
                : null;
        }

        if (array_key_exists('output_cost_per_1m', $data)) {
            $record->output_cost_per_1m = ($data['output_cost_per_1m'] !== null && $data['output_cost_per_1m'] !== '')
                ? (float) $data['output_cost_per_1m']
                : null;
        }

        if (array_key_exists('moderation_enabled', $data)) {
            $record->moderation_enabled = $data['moderation_enabled'] !== null
                ? (bool) $data['moderation_enabled']
                : null;
        }

        if (array_key_exists('moderation_model', $data)) {
            $record->moderation_model = isset($data['moderation_model']) && trim((string) $data['moderation_model']) !== ''
                ? trim((string) $data['moderation_model'])
                : null;
        }

        if (array_key_exists('markdown_responses', $data)) {
            $record->markdown_responses = $data['markdown_responses'] !== null
                ? (bool) $data['markdown_responses']
                : null;
        }

        if (array_key_exists('csat_enabled', $data)) {
            $record->csat_enabled = $data['csat_enabled'] !== null
                ? (bool) $data['csat_enabled']
                : null;
        }

        if (array_key_exists('blocklist_enabled', $data)) {
            $record->blocklist_enabled = $data['blocklist_enabled'] !== null
                ? (bool) $data['blocklist_enabled']
                : null;
        }

        if (array_key_exists('blocklist_words', $data)) {
            $record->blocklist_words = $data['blocklist_words'] !== null
                ? trim((string) $data['blocklist_words'])
                : '';
        }

        if (array_key_exists('public_widget_site_key', $data)) {
            $val = trim((string) ($data['public_widget_site_key'] ?? ''));
            $record->public_widget_site_key = $val !== '' ? $val : null;
        }

        $record->save();

        return $record->fresh(['updatedBy:id,name,email']);
    }
}
