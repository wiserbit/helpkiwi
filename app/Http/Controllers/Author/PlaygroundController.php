<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeSnippet;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Services\ActivityLogService;
use App\Services\AiSettingsService;
use App\Services\Knowledge\KnowledgeContextResolver;
use App\Services\LlmProviderService;
use App\Services\PlanQuotaService;
use App\Services\SiteCrawlerService;
use App\Services\TokenEstimator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PlaygroundController extends Controller
{
    public function __construct(
        protected PlanQuotaService $quotas,
        protected LlmProviderService $llm,
        protected KnowledgeContextResolver $contextResolver,
        protected AiSettingsService $aiSettings,
        protected TokenEstimator $tokens,
        protected SiteCrawlerService $crawler,
        protected ActivityLogService $activity,
    ) {}

    public function index(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        $enabledPagesCount = $site->knowledgePages()->where('enabled', true)->count();
        $totalPagesCount = $site->knowledgePages()->count();
        $enabledSnippetsCount = $site->knowledgeSnippets()->where('enabled', true)->count();
        $ai = $this->aiSettings->resolved();

        return Inertia::render('Author/Sites/Playground', [
            'site' => $site,
            'quota' => $this->quotas->summaryForUser($request->user()),
            'siteRepliesUsed' => $this->quotas->siteMonthlyRepliesUsed($site),
            'kbSummary' => [
                'enabled_pages' => $enabledPagesCount,
                'total_pages' => $totalPagesCount,
                'enabled_snippets' => $enabledSnippetsCount,
                'token_count' => (int) $site->token_count,
                'context_strategy' => $site->context_strategy ?: 'auto',
                'model' => $ai['model'],
                'credentials_configured' => (bool) $ai['credentials_configured'],
                'tone' => (string) ($site->widget_settings['tone'] ?? config('helpkiwi.widget_defaults.tone', 'friendly')),
            ],
        ]);
    }

    public function chat(Request $request, Site $site): JsonResponse
    {
        Gate::authorize('view', $site);

        if (! $this->quotas->canSendReply($site)) {
            return response()->json([
                'message' => 'Monthly AI reply quota exceeded. Upgrade your plan or wait for your next billing cycle.',
            ], 429);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:4000'],
            'page_url' => ['nullable', 'string', 'max:2048'],
            'page_title' => ['nullable', 'string', 'max:255'],
            'visitor_name' => ['nullable', 'string', 'max:120'],
        ]);

        $userMessage = trim($validated['message']);
        $history = array_values(array_map(
            fn (array $m): array => [
                'role' => $m['role'],
                'content' => $m['content'],
            ],
            $validated['history'] ?? [],
        ));

        $pageUrl = isset($validated['page_url']) && trim($validated['page_url']) !== ''
            ? trim($validated['page_url'])
            : $site->primary_url;
        $pageTitle = isset($validated['page_title']) && trim($validated['page_title']) !== ''
            ? trim($validated['page_title'])
            : $site->name;
        $visitorName = isset($validated['visitor_name']) && trim($validated['visitor_name']) !== ''
            ? trim($validated['visitor_name'])
            : null;

        // Inspect resolved context metadata for owner debug strip
        $resolvedMeta = $this->contextResolver->build($site, $userMessage, $pageUrl);

        $startedAt = microtime(true);
        $llmResult = $this->llm->chatForSite(
            site: $site,
            userMessage: $userMessage,
            history: $history,
            pageUrl: $pageUrl,
            pageTitle: $pageTitle,
            visitorName: $visitorName,
        );
        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        $usage = UsageMonthly::firstOrCreate(
            [
                'site_id' => $site->id,
                'year_month' => now()->format('Y-m'),
            ],
            [
                'ai_replies' => 0,
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
            ],
        );

        $usage->increment('ai_replies', 1);
        $usage->increment('prompt_tokens', (int) ($llmResult['prompt_tokens'] ?? 0));
        $usage->increment('completion_tokens', (int) ($llmResult['completion_tokens'] ?? 0));

        $quota = $this->quotas->summaryForUser($request->user());

        return response()->json([
            'reply' => $llmResult['reply'],
            'unanswered' => (bool) ($llmResult['unanswered'] ?? false),
            'sources' => $llmResult['sources'] ?? [],
            'prompt_tokens' => (int) ($llmResult['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($llmResult['completion_tokens'] ?? 0),
            'latency_ms' => $latencyMs,
            'strategy' => $resolvedMeta['strategy'],
            'pages_used' => (int) $resolvedMeta['pages_used'],
            'total_pages' => (int) $resolvedMeta['total_pages'],
            'quota' => [
                'replies_used' => $quota['replies_used'],
                'max_replies_per_month' => $quota['max_replies_per_month'],
            ],
        ]);
    }

    public function teach(Request $request, Site $site): JsonResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:5000'],
        ]);

        $question = trim($validated['question']);
        $answer = trim($validated['answer']);
        $tokenCount = $this->tokens->estimate("Q: {$question}\nA: {$answer}");

        $snippet = KnowledgeSnippet::create([
            'site_id' => $site->id,
            'question' => $question,
            'answer' => $answer,
            'source' => 'teach',
            'enabled' => true,
            'token_count' => $tokenCount,
        ]);

        $totalTokens = $this->crawler->recalculateSiteTokenCount($site);

        $this->activity->record(
            user: $request->user(),
            event: 'conversation.taught',
            title: "Taught widget via Test AI for \"{$site->name}\"",
            site: $site,
            summary: "Added Q&A snippet: \"{$question}\".",
            metadata: ['snippet_id' => $snippet->id, 'token_count' => $tokenCount],
            ipAddress: $request->ip(),
        );

        return response()->json([
            'ok' => true,
            'snippet' => $snippet,
            'token_count' => $totalTokens,
        ], 201);
    }
}
