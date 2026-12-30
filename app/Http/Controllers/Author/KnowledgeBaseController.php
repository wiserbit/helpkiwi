<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Jobs\CrawlSiteJob;
use App\Models\KnowledgePage;
use App\Models\Site;
use App\Services\ActivityLogService;
use App\Services\KnowledgeGapService;
use App\Services\PlanQuotaService;
use App\Services\SiteCrawlerService;
use App\Services\SsrfUrlValidator;
use App\Services\TokenEstimator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;

class KnowledgeBaseController extends Controller
{
    public function __construct(
        protected SsrfUrlValidator $ssrf,
        protected SiteCrawlerService $crawler,
        protected PlanQuotaService $quotas,
        protected TokenEstimator $tokens,
        protected ActivityLogService $activity,
        protected KnowledgeGapService $knowledgeGaps,
    ) {}

    public function index(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        $pages = $site->knowledgePages()
            ->orderByDesc('crawled_at')
            ->orderBy('id')
            ->get();

        $snippets = $site->knowledgeSnippets()
            ->latest()
            ->get();

        return Inertia::render('Author/Sites/Knowledge', [
            'site' => $site,
            'pages' => $pages,
            'snippets' => $snippets,
            'knowledgeGaps' => $this->knowledgeGaps->topGapsForSite($site),
            'quota' => $this->quotas->summaryForUser($request->user()),
            'maxSiteTokens' => (int) config('helpkiwi.crawler.max_site_tokens', 250000),
        ]);
    }

    public function crawlStatus(Request $request, Site $site): JsonResponse
    {
        Gate::authorize('view', $site);

        return response()->json([
            'crawl_status' => $site->crawl_status ?? 'idle',
            'crawl_progress' => $site->crawl_progress,
            'token_count' => (int) $site->token_count,
            'pages_count' => $site->knowledgePages()->count(),
            'last_crawled_at' => $site->last_crawled_at?->toIso8601String(),
        ]);
    }

    public function crawl(Request $request, Site $site): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        try {
            $this->ssrf->assertSafe($site->primary_url);
        } catch (InvalidArgumentException $e) {
            $this->activity->record(
                user: $request->user(),
                event: 'kb.crawled',
                title: "Crawl blocked for \"{$site->name}\"",
                site: $site,
                summary: $e->getMessage(),
                metadata: ['primary_url' => $site->primary_url],
                outcome: 'failed',
                ipAddress: $request->ip(),
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->route('author.sites.show', $site)
                ->withErrors(['primary_url' => $e->getMessage()]);
        }

        try {
            CrawlSiteJob::dispatch($site);
        } catch (\Throwable $e) {
            $site->refresh();

            $this->activity->record(
                user: $request->user(),
                event: 'kb.crawled',
                title: "Crawl failed for \"{$site->name}\"",
                site: $site,
                summary: $e->getMessage(),
                metadata: ['primary_url' => $site->primary_url],
                outcome: 'failed',
                ipAddress: $request->ip(),
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage(),
                    'crawl_status' => $site->crawl_status ?? 'failed',
                    'crawl_progress' => $site->crawl_progress,
                ], 422);
            }

            return back()->withErrors(['primary_url' => $e->getMessage()]);
        }

        $site->refresh();
        $pagesCount = $site->knowledgePages()->count();
        $pagesCrawled = (int) ($site->crawl_progress['pages_crawled'] ?? $pagesCount);

        $this->activity->record(
            user: $request->user(),
            event: 'kb.crawled',
            title: "Crawled Knowledge Base for \"{$site->name}\"",
            site: $site,
            summary: "Indexed {$pagesCrawled} page(s) ({$site->token_count} total tokens).",
            metadata: [
                'pages_crawled' => $pagesCrawled,
                'pages_count' => $pagesCount,
                'token_count' => (int) $site->token_count,
                'crawl_status' => $site->crawl_status ?? 'completed',
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'pages_crawled' => $pagesCrawled,
                'token_count' => (int) $site->token_count,
                'crawl_status' => $site->crawl_status ?? 'completed',
                'crawl_progress' => $site->crawl_progress,
                'last_crawled_at' => $site->last_crawled_at?->toIso8601String(),
                'pages_count' => $pagesCount,
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Site crawl completed.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Site crawl completed.');
    }

    public function storeUrl(Request $request, Site $site): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'url' => ['required', 'url:http,https', 'max:1000'],
        ]);

        try {
            $page = $this->crawler->crawlSingleUrl($site, $validated['url']);
        } catch (InvalidArgumentException|RuntimeException|ConnectionException $e) {
            $this->activity->record(
                user: $request->user(),
                event: 'kb.url_added',
                title: "Failed to add URL to \"{$site->name}\"",
                site: $site,
                summary: $e->getMessage(),
                metadata: ['url' => $validated['url']],
                outcome: 'failed',
                ipAddress: $request->ip(),
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['url' => [$e->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['url' => $e->getMessage()]);
        }

        $site->refresh();

        $this->activity->record(
            user: $request->user(),
            event: 'kb.url_added',
            title: "Added URL \"{$page->title}\"",
            site: $site,
            summary: "Indexed {$page->url} ({$page->token_count} tokens).",
            metadata: [
                'page_id' => $page->id,
                'url' => $page->url,
                'title' => $page->title,
                'token_count' => (int) $page->token_count,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'page' => $page,
                'site_token_count' => (int) $site->token_count,
            ], 201);
        }

        return back()->with('status', 'URL added to Knowledge Base.');
    }

    public function upload(Request $request, Site $site): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:1024'],
            'title' => ['nullable', 'string', 'max:200'],
        ]);

        $file = $request->file('file');
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, ['md', 'markdown', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Only Markdown (.md, .markdown) and plain text (.txt) files are supported.',
            ]);
        }

        if (! $this->quotas->canAddPage($site)) {
            $owner = $site->user;
            $limit = $owner ? $this->quotas->maxPagesPerSite($owner) : 15;
            $message = "Plan page limit reached ({$limit} pages max). Upgrade your plan or delete unused pages.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['file' => [$message]],
                ], 422);
            }

            return back()->withErrors(['file' => $message]);
        }

        $raw = (string) file_get_contents($file->getRealPath());
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');
        }
        $content = trim($raw);

        if ($content === '') {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file is empty.',
            ]);
        }

        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Uploaded Document';
        }

        $slug = Str::slug($title) ?: 'document';
        $url = 'upload://'.$slug.'-'.Str::lower(Str::random(6));
        $tokenCount = $this->tokens->estimate($content);

        $page = KnowledgePage::create([
            'site_id' => $site->id,
            'url' => $url,
            'source' => 'upload',
            'title' => $title,
            'markdown_content' => $content,
            'token_count' => $tokenCount,
            'content_hash' => hash('sha256', $content),
            'enabled' => true,
            'crawled_at' => now(),
        ]);

        $tokenTotal = $this->crawler->recalculateSiteTokenCount($site);

        $this->activity->record(
            user: $request->user(),
            event: 'kb.file_uploaded',
            title: "Uploaded \"{$page->title}\" to Knowledge Base",
            site: $site,
            summary: "Uploaded {$file->getClientOriginalName()} ({$tokenCount} tokens).",
            metadata: [
                'page_id' => $page->id,
                'filename' => $file->getClientOriginalName(),
                'title' => $page->title,
                'token_count' => $tokenCount,
                'site_token_count' => $tokenTotal,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'page' => $page,
                'site_token_count' => $tokenTotal,
            ], 201);
        }

        return back()->with('status', 'File uploaded to Knowledge Base.');
    }

    public function updatePage(Request $request, Site $site, KnowledgePage $page): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        if ($page->site_id !== $site->id) {
            abort(404);
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $page->update([
            'enabled' => (bool) $validated['enabled'],
        ]);

        $tokenCount = $this->crawler->recalculateSiteTokenCount($site);

        $enabledState = (bool) $validated['enabled'];
        $this->activity->record(
            user: $request->user(),
            event: 'kb.page_toggled',
            title: ($enabledState ? 'Enabled' : 'Disabled')." page \"{$page->title}\"",
            site: $site,
            summary: "{$page->url} is now ".($enabledState ? 'included in' : 'excluded from').' AI context.',
            metadata: [
                'page_id' => $page->id,
                'url' => $page->url,
                'enabled' => $enabledState,
                'site_token_count' => $tokenCount,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'page' => $page->fresh(),
                'site_token_count' => $tokenCount,
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Knowledge page updated.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Knowledge page updated.');
    }

    public function destroyPage(Request $request, Site $site, KnowledgePage $page): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        if ($page->site_id !== $site->id) {
            abort(404);
        }

        $deletedPageId = $page->id;
        $pageTitle = $page->title;
        $pageUrl = $page->url;

        $page->delete();

        $tokenCount = $this->crawler->recalculateSiteTokenCount($site);

        $this->activity->record(
            user: $request->user(),
            event: 'kb.page_deleted',
            title: "Deleted page \"{$pageTitle}\"",
            site: $site,
            summary: "Removed {$pageUrl} from Knowledge Base.",
            metadata: [
                'deleted_page_id' => $deletedPageId,
                'url' => $pageUrl,
                'title' => $pageTitle,
                'site_token_count' => $tokenCount,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'site_token_count' => $tokenCount,
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Knowledge page deleted.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Knowledge page deleted.');
    }

    public function updateExclusions(Request $request, Site $site): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        foreach (['url_patterns', 'css_selectors'] as $field) {
            $raw = $request->input($field);
            if (is_string($raw)) {
                $request->merge([
                    $field => preg_split('/[\r\n]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                ]);
            }
        }

        $validated = $request->validate([
            'url_patterns' => ['sometimes', 'nullable', 'array', 'max:50'],
            'url_patterns.*' => ['string', 'max:200'],
            'css_selectors' => ['sometimes', 'nullable', 'array', 'max:50'],
            'css_selectors.*' => ['string', 'max:120'],
            'context_strategy' => ['sometimes', Rule::in(['auto', 'full', 'selective'])],
        ]);

        $existingExclusions = is_array($site->crawl_exclusions) ? $site->crawl_exclusions : [];

        $urlPatterns = array_key_exists('url_patterns', $validated)
            ? $this->normalizeList($validated['url_patterns'] ?? [])
            : $this->normalizeList($existingExclusions['url_patterns'] ?? []);

        $cssSelectors = array_key_exists('css_selectors', $validated)
            ? $this->normalizeList($validated['css_selectors'] ?? [])
            : $this->normalizeList($existingExclusions['css_selectors'] ?? []);

        $contextStrategy = $validated['context_strategy'] ?? ($site->context_strategy ?: 'auto');

        $site->update([
            'crawl_exclusions' => [
                'url_patterns' => $urlPatterns,
                'css_selectors' => $cssSelectors,
            ],
            'context_strategy' => $contextStrategy,
        ]);

        $this->activity->record(
            user: $request->user(),
            event: 'kb.exclusions_updated',
            title: "Updated crawler exclusions & context strategy for \"{$site->name}\"",
            site: $site,
            summary: sprintf(
                'Configured %d URL pattern(s), %d CSS selector(s), strategy: %s.',
                count($urlPatterns),
                count($cssSelectors),
                $contextStrategy,
            ),
            metadata: [
                'url_patterns' => $urlPatterns,
                'css_selectors' => $cssSelectors,
                'context_strategy' => $contextStrategy,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'crawl_exclusions' => $site->crawl_exclusions,
                'context_strategy' => $site->context_strategy,
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Crawler exclusions & context strategy updated.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Crawler exclusions & context strategy updated.');
    }

    public function updateSchedule(Request $request, Site $site): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'recrawl_schedule' => ['required', Rule::in(['manual', 'daily', 'weekly', 'monthly'])],
        ]);

        $schedule = (string) $validated['recrawl_schedule'];

        if ($schedule !== 'manual' && ! $this->quotas->allowsAutoRecrawl($request->user())) {
            throw ValidationException::withMessages([
                'recrawl_schedule' => 'Automatic scheduled re-crawling requires the Pro plan. Upgrade to enable daily, weekly, or monthly crawls.',
            ]);
        }

        $nextRecrawlAt = Site::computeNextRecrawlAt($schedule);

        $site->update([
            'recrawl_schedule' => $schedule,
            'next_recrawl_at' => $nextRecrawlAt,
        ]);

        $this->activity->record(
            user: $request->user(),
            event: 'kb.schedule_updated',
            title: "Updated re-crawl schedule for \"{$site->name}\"",
            site: $site,
            summary: $schedule === 'manual'
                ? 'Switched re-crawling to manual only.'
                : "Scheduled automatic {$schedule} re-crawl.",
            metadata: [
                'recrawl_schedule' => $schedule,
                'next_recrawl_at' => $nextRecrawlAt?->toIso8601String(),
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'recrawl_schedule' => $site->recrawl_schedule,
                'next_recrawl_at' => $site->next_recrawl_at?->toIso8601String(),
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Re-crawl schedule updated.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Re-crawl schedule updated.');
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<string>
     */
    protected function normalizeList(array $items): array
    {
        $clean = [];
        foreach ($items as $item) {
            if (! is_string($item)) {
                continue;
            }
            $trimmed = trim($item);
            if ($trimmed !== '') {
                $clean[] = $trimmed;
            }
        }

        return array_values(array_unique($clean));
    }
}
