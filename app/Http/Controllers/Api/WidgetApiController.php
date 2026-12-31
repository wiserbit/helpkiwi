<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\LeadHandoffMail;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Services\AiSettingsService;
use App\Services\BusinessHoursService;
use App\Services\ContentModerationService;
use App\Services\LlmProviderService;
use App\Services\OriginWhitelistService;
use App\Services\PlanQuotaService;
use App\Services\VisitorContextParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WidgetApiController extends Controller
{
    public function __construct(
        protected OriginWhitelistService $origins,
        protected PlanQuotaService $quotas,
        protected LlmProviderService $llm,
        protected VisitorContextParser $visitorContext,
        protected BusinessHoursService $businessHours,
        protected ContentModerationService $moderation,
        protected AiSettingsService $aiSettings,
    ) {}

    public function config(Request $request, string $siteKey): JsonResponse
    {
        $site = $this->resolveAuthorizedSite($request, $siteKey);
        if ($site instanceof JsonResponse) {
            return $site;
        }

        $owner = $site->user;
        $handoffTarget = $site->handoff_email ?: $owner?->email;
        $handoffToggle = (bool) ($site->widget_settings['handoff_enabled'] ?? true);
        $cacheSeconds = max(0, (int) config('helpkiwi.cdn.widget_config_cache_seconds', 60));

        return response()->json([
            'site_key' => $site->site_key,
            'name' => $site->name,
            'widget_settings' => array_merge(
                Site::defaultWidgetSettings(),
                $site->widget_settings ?? [],
            ),
            'show_badge' => $owner ? $this->quotas->requiresBadge($owner) : true,
            'handoff_enabled' => $handoffToggle && ! empty($handoffTarget),
            'csat_enabled' => (bool) ($this->aiSettings->resolved()['csat_enabled'] ?? true),
            'business_hours' => $this->businessHours->evaluate($site->business_hours),
        ])->withHeaders([
            'Cache-Control' => $cacheSeconds > 0
                ? "public, max-age={$cacheSeconds}, s-maxage={$cacheSeconds}"
                : 'no-store',
            'Vary' => 'Origin',
        ]);
    }

    public function chat(Request $request, string $siteKey): JsonResponse
    {
        $site = $this->resolveAuthorizedSite($request, $siteKey);
        if ($site instanceof JsonResponse) {
            return $site;
        }

        if (! $this->quotas->canSendReply($site)) {
            return response()->json([
                'message' => 'Monthly AI reply quota exceeded.',
            ], 429);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer'],
            'visitor_session_id' => ['nullable', 'string', 'max:120'],
            'visitor_name' => ['nullable', 'string', 'max:120'],
            'visitor_email' => ['nullable', 'email', 'max:255'],
            'page_url' => ['nullable', 'string', 'max:2048'],
            'page_title' => ['nullable', 'string', 'max:300'],
            'referrer' => ['nullable', 'string', 'max:2048'],
            'language' => ['nullable', 'string', 'max:40'],
        ]);

        // Free OpenAI Moderation filter — blocks harmful/illegal prompts before LLM (0 quota used, no inbox noise)
        $moderationResult = $this->moderation->check($validated['message']);
        if ($moderationResult['flagged']) {
            $site->increment('moderated_messages_count');

            return response()->json([
                'reply' => ContentModerationService::REFUSAL_MESSAGE,
                'conversation_id' => $validated['conversation_id'] ?? null,
                'message_id' => null,
                'unanswered' => false,
                'offer_handoff' => false,
                'sources' => [],
                'moderated' => true,
            ]);
        }

        $visitorName = isset($validated['visitor_name']) && trim($validated['visitor_name']) !== ''
            ? trim($validated['visitor_name'])
            : null;
        $visitorEmail = isset($validated['visitor_email']) && trim($validated['visitor_email']) !== ''
            ? trim($validated['visitor_email'])
            : null;

        $telemetry = $this->visitorContext->parse(
            request: $request,
            payloadLanguage: $validated['language'] ?? null,
            payloadReferrer: $validated['referrer'] ?? null,
        );

        $conversation = null;
        if (! empty($validated['conversation_id'])) {
            $conversation = Conversation::where('site_id', $site->id)
                ->where('id', (int) $validated['conversation_id'])
                ->first();
        }

        if ($conversation === null) {
            $conversation = Conversation::create([
                'site_id' => $site->id,
                'visitor_session_id' => $validated['visitor_session_id'] ?? (string) Str::uuid(),
                'visitor_name' => $visitorName,
                'visitor_email' => $visitorEmail,
                'page_url' => $validated['page_url'] ?? null,
                'page_title' => $validated['page_title'] ?? null,
                'has_unanswered' => false,
                'has_lead' => $visitorEmail !== null,
                'last_message_at' => now(),
                'country_code' => $telemetry['country_code'],
                'device_type' => $telemetry['device_type'],
                'os_name' => $telemetry['os_name'],
                'browser_name' => $telemetry['browser_name'],
                'language' => $telemetry['language'],
                'referrer_url' => $telemetry['referrer_url'],
                'visitor_ip_hash' => $telemetry['visitor_ip_hash'],
            ]);
        }

        $effectiveVisitorName = $conversation->visitor_name ?: $visitorName;

        $history = $conversation->messages()
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (Message $m): array => [
                'role' => $m->role,
                'content' => $m->content,
            ])
            ->all();

        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $validated['message'],
            'unanswered' => false,
            'page_url' => $validated['page_url'] ?? $conversation->page_url,
            'page_title' => $validated['page_title'] ?? $conversation->page_title,
        ]);

        $llmResult = $this->llm->chatForSite(
            site: $site,
            userMessage: $validated['message'],
            history: $history,
            pageUrl: $validated['page_url'] ?? $conversation->page_url,
            pageTitle: $validated['page_title'] ?? $conversation->page_title,
            visitorName: $effectiveVisitorName,
        );

        $sources = $llmResult['sources'] ?? [];

        $assistantMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $llmResult['reply'],
            'unanswered' => $llmResult['unanswered'],
            'page_url' => $validated['page_url'] ?? $conversation->page_url,
            'page_title' => $validated['page_title'] ?? $conversation->page_title,
            'prompt_tokens' => $llmResult['prompt_tokens'],
            'completion_tokens' => $llmResult['completion_tokens'],
            'sources' => $sources !== [] ? $sources : null,
        ]);

        $conversationUpdates = [
            'last_message_at' => now(),
        ];
        if ($visitorName !== null && empty($conversation->visitor_name)) {
            $conversationUpdates['visitor_name'] = $visitorName;
        }
        if ($visitorEmail !== null && empty($conversation->visitor_email)) {
            $conversationUpdates['visitor_email'] = $visitorEmail;
            $conversationUpdates['has_lead'] = true;
        } elseif ($visitorEmail !== null && ! $conversation->has_lead) {
            $conversationUpdates['has_lead'] = true;
        }
        if (! empty($validated['page_url'])) {
            $conversationUpdates['page_url'] = $validated['page_url'];
        }
        if (! empty($validated['page_title'])) {
            $conversationUpdates['page_title'] = $validated['page_title'];
        }
        if ($llmResult['unanswered']) {
            $conversationUpdates['has_unanswered'] = true;
        }
        $conversation->update($conversationUpdates);

        $this->incrementMonthlyUsage(
            $site,
            $llmResult['prompt_tokens'],
            $llmResult['completion_tokens'],
        );

        $handoffTarget = $site->handoff_email ?: $site->user?->email;

        return response()->json([
            'reply' => $llmResult['reply'],
            'conversation_id' => $conversation->id,
            'message_id' => $assistantMessage->id,
            'unanswered' => $llmResult['unanswered'],
            'offer_handoff' => (bool) ($site->widget_settings['handoff_enabled'] ?? true) && $llmResult['unanswered'] && ! empty($handoffTarget),
            'sources' => $sources,
        ]);
    }

    public function handoff(Request $request, string $siteKey): JsonResponse
    {
        $site = $this->resolveAuthorizedSite($request, $siteKey);
        if ($site instanceof JsonResponse) {
            return $site;
        }

        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer'],
            'visitor_email' => ['required', 'email', 'max:255'],
            'visitor_name' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $conversation = null;
        if (! empty($validated['conversation_id'])) {
            $conversation = Conversation::where('site_id', $site->id)
                ->where('id', (int) $validated['conversation_id'])
                ->first();
        }

        $summary = $this->llm->summarizeForHandoff(
            $conversation,
            $validated['message'] ?? null,
        );

        $recipient = $site->handoff_email ?: $site->user?->email;

        $lead = Lead::create([
            'site_id' => $site->id,
            'conversation_id' => $conversation?->id,
            'visitor_email' => $validated['visitor_email'],
            'visitor_name' => $validated['visitor_name'] ?? null,
            'message' => $validated['message'] ?? null,
            'ai_summary' => $summary,
            'emailed_at' => $recipient ? now() : null,
        ]);

        if ($conversation !== null) {
            $convUpdates = ['has_lead' => true];
            if (empty($conversation->visitor_email)) {
                $convUpdates['visitor_email'] = $validated['visitor_email'];
            }
            if (empty($conversation->visitor_name) && ! empty($validated['visitor_name'])) {
                $convUpdates['visitor_name'] = trim($validated['visitor_name']);
            }
            $conversation->update($convUpdates);
        }

        if ($recipient) {
            Mail::to($recipient)->send(new LeadHandoffMail($site, $lead, $conversation));
        }

        return response()->json([
            'ok' => true,
            'lead_id' => $lead->id,
        ]);
    }

    public function handoffClick(Request $request, string $siteKey): JsonResponse
    {
        $site = $this->resolveAuthorizedSite($request, $siteKey);
        if ($site instanceof JsonResponse) {
            return $site;
        }

        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer'],
            'session_id' => ['required', 'string', 'max:80'],
            'page_url' => ['nullable', 'string', 'max:2048'],
            'page_title' => ['nullable', 'string', 'max:255'],
        ]);

        $conversation = null;
        if (! empty($validated['conversation_id'])) {
            $conversation = Conversation::where('site_id', $site->id)
                ->where('id', (int) $validated['conversation_id'])
                ->first();
        }

        if (! $conversation) {
            $telemetry = $this->visitorContext->parse(request: $request);
            $conversation = Conversation::firstOrCreate(
                [
                    'site_id' => $site->id,
                    'visitor_session_id' => $validated['session_id'],
                ],
                [
                    'page_url' => $validated['page_url'] ?? null,
                    'page_title' => $validated['page_title'] ?? null,
                    'last_message_at' => now(),
                    'country_code' => $telemetry['country_code'],
                    'device_type' => $telemetry['device_type'],
                    'os_name' => $telemetry['os_name'],
                    'browser_name' => $telemetry['browser_name'],
                    'language' => $telemetry['language'],
                    'referrer_url' => $telemetry['referrer_url'],
                    'visitor_ip_hash' => $telemetry['visitor_ip_hash'],
                ],
            );
        }

        $conversation->increment('handoff_clicks_count');
        $conversation->forceFill(['last_handoff_click_at' => now()])->save();

        return response()->json([
            'ok' => true,
            'conversation_id' => $conversation->id,
            'handoff_clicks_count' => (int) $conversation->handoff_clicks_count,
        ]);
    }

    public function rateMessage(Request $request, string $siteKey, int $message): JsonResponse
    {
        $site = $this->resolveAuthorizedSite($request, $siteKey);
        if ($site instanceof JsonResponse) {
            return $site;
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', Rule::in([1, -1])],
        ]);

        $assistantMessage = Message::query()
            ->where('id', $message)
            ->where('role', 'assistant')
            ->whereHas('conversation', function ($q) use ($site): void {
                $q->where('site_id', $site->id);
            })
            ->first();

        if (! $assistantMessage) {
            return response()->json([
                'message' => 'Message not found for this site.',
            ], 404);
        }

        $rating = (int) $validated['rating'];

        $assistantMessage->update([
            'rating' => $rating,
            'rated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message_id' => $assistantMessage->id,
            'rating' => $rating,
        ]);
    }

    public function rateConversation(Request $request, string $siteKey, int $conversation): JsonResponse
    {
        $site = $this->resolveAuthorizedSite($request, $siteKey);
        if ($site instanceof JsonResponse) {
            return $site;
        }

        $validated = $request->validate([
            'session_id' => ['required', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $conv = Conversation::query()
            ->where('id', $conversation)
            ->where('site_id', $site->id)
            ->where('visitor_session_id', $validated['session_id'])
            ->first();

        if (! $conv) {
            return response()->json([
                'message' => 'Conversation not found for this session.',
            ], 404);
        }

        $comment = isset($validated['comment']) && trim($validated['comment']) !== ''
            ? trim($validated['comment'])
            : null;

        $conv->update([
            'csat_rating' => (int) $validated['rating'],
            'csat_comment' => $comment,
            'csat_rated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'conversation_id' => $conv->id,
            'rating' => (int) $conv->csat_rating,
        ]);
    }

    protected function resolveAuthorizedSite(Request $request, string $siteKey): Site|JsonResponse
    {
        $site = Site::with('user')->where('site_key', $siteKey)->first();

        if (! $site) {
            return response()->json(['message' => 'Site not found.'], 404);
        }

        if ($site->status !== 'active') {
            return response()->json([
                'message' => 'Site widget is currently paused.',
                'paused' => true,
            ], 403)->header('Cache-Control', 'no-store');
        }

        if (! $this->origins->isAllowed($site, $request)) {
            return response()->json(['message' => 'Origin not allowed for this site.'], 403);
        }

        return $site;
    }

    protected function incrementMonthlyUsage(Site $site, int $promptTokens, int $completionTokens): void
    {
        $yearMonth = now()->format('Y-m');

        $usage = UsageMonthly::firstOrCreate(
            [
                'site_id' => $site->id,
                'year_month' => $yearMonth,
            ],
            [
                'ai_replies' => 0,
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
            ],
        );

        $usage->increment('ai_replies', 1);
        if ($promptTokens > 0) {
            $usage->increment('prompt_tokens', $promptTokens);
        }
        if ($completionTokens > 0) {
            $usage->increment('completion_tokens', $completionTokens);
        }
    }
}
