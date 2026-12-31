<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AiSettingsService;
use App\Services\LlmProviderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    public function __construct(
        protected AiSettingsService $aiSettings,
        protected LlmProviderService $llm,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/AiSettings', [
            'settings' => $this->aiSettings->publicResolved(),
            'presets' => $this->aiSettings->presetModels(),
            'apiModes' => [
                [
                    'value' => AiSettingsService::API_MODE_RESPONSES,
                    'label' => 'OpenAI Responses API (POST /responses)',
                    'description' => 'Required for Luna 6 (gpt-6-luna) and recommended for GPT-5 / GPT-4.1.',
                ],
                [
                    'value' => AiSettingsService::API_MODE_CHAT_COMPLETIONS,
                    'label' => 'Chat Completions API (POST /chat/completions)',
                    'description' => 'Classic OpenAI-compatible endpoint for gpt-4o-mini or third-party providers.',
                ],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'model' => ['required', 'string', 'max:120'],
            'api_mode' => ['required', Rule::in(AiSettingsService::VALID_API_MODES)],
            'base_url' => ['required', 'url', 'max:255'],
            'prompt_caching' => ['required', 'boolean'],
            'max_output_tokens' => ['required', 'integer', 'min:100', 'max:8192'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'input_cost_per_1m' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'output_cost_per_1m' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'moderation_enabled' => ['nullable', 'boolean'],
            'moderation_model' => ['nullable', 'string', 'max:80'],
            'markdown_responses' => ['nullable', 'boolean'],
            'blocklist_enabled' => ['nullable', 'boolean'],
            'blocklist_words' => ['nullable', 'string', 'max:10000'],
            'public_widget_site_key' => ['nullable', 'string', 'max:64'],
            'csat_enabled' => ['nullable', 'boolean'],
        ]);

        $this->aiSettings->update($validated, $request->user());

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', 'AI model settings saved.');
    }

    public function test(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model' => ['nullable', 'string', 'max:120'],
            'api_mode' => ['nullable', Rule::in(AiSettingsService::VALID_API_MODES)],
            'base_url' => ['nullable', 'url', 'max:255'],
            'prompt_caching' => ['nullable', 'boolean'],
            'max_output_tokens' => ['nullable', 'integer', 'min:100', 'max:8192'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
        ]);

        $result = $this->llm->testConnection($validated !== [] ? $validated : null);

        return response()->json($result, 200);
    }
}
