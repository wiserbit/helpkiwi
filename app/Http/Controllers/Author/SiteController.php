<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\ActivityLogService;
use App\Services\BusinessHoursService;
use App\Services\LlmProviderService;
use App\Services\PlanQuotaService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use UnexpectedValueException;

class SiteController extends Controller
{
    public function __construct(
        protected PlanQuotaService $quotas,
        protected ActivityLogService $activity,
        protected BusinessHoursService $businessHours,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Site::class);

        $user = $request->user();
        $sites = $user->sites()
            ->withCount(['knowledgePages', 'knowledgeSnippets', 'conversations', 'leads'])
            ->latest()
            ->get();

        return Inertia::render('Author/Sites/Index', [
            'sites' => $sites,
            'quota' => $this->quotas->summaryForUser($user),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Site::class);

        $rawDomainsInput = $request->input('allowed_domains');
        if (is_string($rawDomainsInput)) {
            $request->merge([
                'allowed_domains' => preg_split('/[\r\n,]+/', $rawDomainsInput, -1, PREG_SPLIT_NO_EMPTY) ?: [],
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'primary_url' => ['required', 'url:http,https', 'max:500'],
            'handoff_email' => ['nullable', 'email', 'max:255'],
            'allowed_domains' => ['nullable', 'array', 'max:50'],
            'allowed_domains.*' => ['string', 'max:255'],
            'auto_crawl' => ['sometimes', 'boolean'],
        ]);

        $allowedDomains = $this->parseAndValidateDomains($validated['allowed_domains'] ?? null);

        if (empty($allowedDomains)) {
            $primaryHost = Site::normalizeDomain($validated['primary_url']);
            $allowedDomains = $primaryHost ? [$primaryHost] : [];
        }

        $site = $request->user()->sites()->create([
            'name' => $validated['name'],
            'primary_url' => $validated['primary_url'],
            'handoff_email' => $validated['handoff_email'] ?? $request->user()->email,
            'allowed_domains' => $allowedDomains,
            'widget_settings' => Site::defaultWidgetSettings(),
        ]);

        $autoCrawl = (bool) ($validated['auto_crawl'] ?? false);

        $this->activity->record(
            user: $request->user(),
            event: 'site.created',
            title: "Created site \"{$site->name}\"",
            site: $site,
            summary: "Added {$site->primary_url} with ".count($allowedDomains).' allowed domain(s).',
            metadata: [
                'primary_url' => $site->primary_url,
                'allowed_domains' => $allowedDomains,
                'auto_crawl' => $autoCrawl,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'site' => $site,
                'redirect_url' => route('author.sites.show', $site),
                'auto_crawl' => $autoCrawl,
            ], 201);
        }

        return redirect()
            ->route('author.sites.show', $site)
            ->with('status', 'Site created successfully.');
    }

    public function show(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        $site->loadCount(['knowledgePages', 'knowledgeSnippets', 'conversations', 'leads']);
        $normalizedHours = $this->businessHours->normalize($site->business_hours);

        return Inertia::render('Author/Sites/Show', [
            'site' => $site,
            'quota' => $this->quotas->summaryForUser($request->user()),
            'siteRepliesUsed' => $this->quotas->siteMonthlyRepliesUsed($site),
            'businessHours' => $normalizedHours,
            'businessHoursStatus' => $this->businessHours->evaluate($normalizedHours),
            'timezoneOptions' => $this->businessHours->timezoneOptions($normalizedHours['timezone']),
        ]);
    }

    public function designer(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        return Inertia::render('Author/Sites/Designer', [
            'site' => $site,
            'quota' => $this->quotas->summaryForUser($request->user()),
            'defaults' => Site::defaultWidgetSettings(),
        ]);
    }

    public function generateWelcome(Request $request, Site $site, LlmProviderService $llm): JsonResponse
    {
        Gate::authorize('update', $site);

        $field = $request->validate([
            'field' => ['required', 'string', 'in:greeting,starter_questions'],
        ])['field'];

        $context = $llm->buildSiteKnowledgeContext($site);
        if (trim($context) === '') {
            return response()->json(['message' => 'Index a page or add an enabled Q&A snippet in Knowledge Base first.'], 422);
        }

        try {
            return response()->json($llm->generateWelcome($context, $field));
        } catch (ConnectionException|RequestException|UnexpectedValueException $e) {
            logger()->warning('Widget welcome generation failed', ['site_id' => $site->id, 'error' => $e::class, 'code' => $e->getCode()]);

            return response()->json(['message' => 'Could not generate a valid suggestion. Please try again.'], 502);
        }
    }

    public function embed(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        return Inertia::render('Author/Sites/Embed', [
            'site' => $site,
            'quota' => $this->quotas->summaryForUser($request->user()),
        ]);
    }

    public function schedule(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        $normalizedHours = $this->businessHours->normalize($site->business_hours);

        return Inertia::render('Author/Sites/Schedule', [
            'site' => $site,
            'businessHours' => $normalizedHours,
            'businessHoursStatus' => $this->businessHours->evaluate($normalizedHours),
            'timezoneOptions' => $this->businessHours->timezoneOptions($normalizedHours['timezone']),
        ]);
    }

    public function security(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        return Inertia::render('Author/Sites/Security', [
            'site' => $site,
            'quota' => $this->quotas->summaryForUser($request->user()),
            'rateLimits' => [
                'chat_per_minute' => 20,
                'handoff_per_minute' => 5,
            ],
            'moderationEnabled' => (bool) app(\App\Services\AiSettingsService::class)->resolved()['moderation_enabled'],
        ]);
    }

    public function advanced(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        $site->loadCount(['knowledgePages', 'knowledgeSnippets', 'conversations', 'leads']);

        return Inertia::render('Author/Sites/Advanced', [
            'site' => $site,
            'quota' => $this->quotas->summaryForUser($request->user()),
        ]);
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'primary_url' => ['required', 'url:http,https', 'max:500'],
            'status' => ['sometimes', Rule::in(['active', 'paused'])],
            'handoff_email' => ['nullable', 'email', 'max:255'],
        ]);

        $site->update($validated);

        $this->activity->record(
            user: $request->user(),
            event: 'site.updated',
            title: "Updated site \"{$site->name}\"",
            site: $site,
            summary: "Updated general settings for {$site->name} ({$site->primary_url}).",
            metadata: [
                'primary_url' => $site->primary_url,
                'status' => $site->status,
                'handoff_email' => $site->handoff_email,
            ],
            ipAddress: $request->ip(),
        );

        return redirect()
            ->route('author.sites.show', $site)
            ->with('status', 'Site updated successfully.');
    }

    public function destroy(Request $request, Site $site): RedirectResponse
    {
        Gate::authorize('delete', $site);

        $siteName = $site->name;
        $primaryUrl = $site->primary_url;
        $deletedSiteId = $site->id;

        $site->delete();

        $this->activity->record(
            user: $request->user(),
            event: 'site.deleted',
            title: "Deleted site \"{$siteName}\"",
            site: null,
            summary: "Permanently removed {$siteName} ({$primaryUrl}).",
            metadata: [
                'site_name' => $siteName,
                'deleted_site_id' => $deletedSiteId,
                'primary_url' => $primaryUrl,
            ],
            ipAddress: $request->ip(),
        );

        return redirect()
            ->route('author.sites.index')
            ->with('status', 'Site deleted successfully.');
    }

    public function regenerateKey(Request $request, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $site->update([
            'site_key' => Site::generateSiteKey(),
        ]);

        $this->activity->record(
            user: $request->user(),
            event: 'site.key_regenerated',
            title: "Regenerated site key for \"{$site->name}\"",
            site: $site,
            summary: 'Issued a new embed site key; previous key was invalidated.',
            metadata: [
                'site_key_prefix' => substr((string) $site->site_key, 0, 8).'…',
            ],
            ipAddress: $request->ip(),
        );

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Site key regenerated.');
        }

        return redirect()
            ->route('author.sites.show', $site)
            ->with('status', 'Site key regenerated.');
    }

    public function updateWidgetSettings(Request $request, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'position' => ['sometimes', Rule::in(['bottom-right', 'bottom-left'])],
            'accent_color' => ['sometimes', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_text_color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme' => ['sometimes', Rule::in(['light', 'dark', 'auto'])],
            'greeting' => ['sometimes', 'string', 'max:300'],
            'starter_questions' => ['sometimes', 'array', 'max:3'],
            'starter_questions.*' => ['string', 'max:120'],
            'tone' => ['sometimes', Rule::in(['professional', 'friendly', 'concise'])],
            'bubble_icon' => ['sometimes', 'string', 'max:40'],
            'collect_visitor_name' => ['sometimes', Rule::in(['off', 'optional', 'required'])],
            'collect_visitor_email' => ['sometimes', Rule::in(['off', 'optional', 'required'])],
            'prechat_intro' => ['sometimes', 'nullable', 'string', 'max:200'],
            'custom_instructions' => ['sometimes', 'nullable', 'string', 'max:600'],
            'handoff_enabled' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('prechat_intro', $validated)) {
            $trimmedIntro = trim((string) ($validated['prechat_intro'] ?? ''));
            $validated['prechat_intro'] = $trimmedIntro !== ''
                ? $trimmedIntro
                : (string) config('helpkiwi.widget_defaults.prechat_intro', 'Before we start, tell us a bit about yourself.');
        }

        if (array_key_exists('custom_instructions', $validated)) {
            $validated['custom_instructions'] = trim((string) ($validated['custom_instructions'] ?? ''));
        }

        $merged = array_merge(
            Site::defaultWidgetSettings(),
            $site->widget_settings ?? [],
            $validated,
        );

        $site->update([
            'widget_settings' => $merged,
        ]);

        $this->activity->record(
            user: $request->user(),
            event: 'site.widget_updated',
            title: "Updated widget settings for \"{$site->name}\"",
            site: $site,
            summary: 'Saved widget appearance, greeting, and behavior settings.',
            metadata: [
                'updated_fields' => array_keys($validated),
                'theme' => $merged['theme'] ?? null,
                'position' => $merged['position'] ?? null,
                'accent_color' => $merged['accent_color'] ?? null,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Widget settings updated.');
        }

        return redirect()
            ->route('author.sites.show', $site)
            ->with('status', 'Widget settings updated.');
    }

    public function updateAllowedDomains(Request $request, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $rawInput = $request->input('allowed_domains', []);

        if (is_string($rawInput)) {
            $rawDomains = preg_split('/[\r\n,]+/', $rawInput, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        } elseif (is_array($rawInput)) {
            $rawDomains = $rawInput;
        } else {
            throw ValidationException::withMessages([
                'allowed_domains' => 'Allowed domains must be a list of domains.',
            ]);
        }

        if (count($rawDomains) > 50) {
            throw ValidationException::withMessages([
                'allowed_domains' => 'You may specify at most 50 allowed domains.',
            ]);
        }

        $normalized = $this->parseAndValidateDomains($rawDomains);

        $site->update([
            'allowed_domains' => $normalized,
        ]);

        $this->activity->record(
            user: $request->user(),
            event: 'site.domains_updated',
            title: "Updated allowed domains for \"{$site->name}\"",
            site: $site,
            summary: 'Configured '.count($normalized).' allowed origin domain(s).',
            metadata: [
                'allowed_domains' => $normalized,
                'count' => count($normalized),
            ],
            ipAddress: $request->ip(),
        );

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Allowed domains updated.');
        }

        return redirect()
            ->route('author.sites.show', $site)
            ->with('status', 'Allowed domains updated.');
    }

    public function updateBusinessHours(Request $request, Site $site): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'timezone' => ['required', 'string', 'timezone'],
            'days' => ['required', 'array'],
            'days.mon.open' => ['required', 'boolean'],
            'days.mon.start' => ['required', 'date_format:H:i'],
            'days.mon.end' => ['required', 'date_format:H:i'],
            'days.tue.open' => ['required', 'boolean'],
            'days.tue.start' => ['required', 'date_format:H:i'],
            'days.tue.end' => ['required', 'date_format:H:i'],
            'days.wed.open' => ['required', 'boolean'],
            'days.wed.start' => ['required', 'date_format:H:i'],
            'days.wed.end' => ['required', 'date_format:H:i'],
            'days.thu.open' => ['required', 'boolean'],
            'days.thu.start' => ['required', 'date_format:H:i'],
            'days.thu.end' => ['required', 'date_format:H:i'],
            'days.fri.open' => ['required', 'boolean'],
            'days.fri.start' => ['required', 'date_format:H:i'],
            'days.fri.end' => ['required', 'date_format:H:i'],
            'days.sat.open' => ['required', 'boolean'],
            'days.sat.start' => ['required', 'date_format:H:i'],
            'days.sat.end' => ['required', 'date_format:H:i'],
            'days.sun.open' => ['required', 'boolean'],
            'days.sun.start' => ['required', 'date_format:H:i'],
            'days.sun.end' => ['required', 'date_format:H:i'],
            'online_message' => ['nullable', 'string', 'max:300'],
            'offline_message' => ['nullable', 'string', 'max:300'],
        ]);

        $normalized = $this->businessHours->normalize($validated);

        $site->update([
            'business_hours' => $normalized,
        ]);

        $this->activity->record(
            user: $request->user(),
            event: 'site.business_hours_updated',
            title: "Updated business hours for \"{$site->name}\"",
            site: $site,
            summary: $normalized['enabled']
                ? "Enabled business hours ({$normalized['timezone']})."
                : 'Disabled business hours.',
            metadata: [
                'enabled' => $normalized['enabled'],
                'timezone' => $normalized['timezone'],
            ],
            ipAddress: $request->ip(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'business_hours' => $normalized,
                'status' => $this->businessHours->evaluate($normalized),
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Business hours updated.');
        }

        return redirect()
            ->route('author.sites.show', $site)
            ->with('status', 'Business hours updated.');
    }

    /**
     * @param  array<int, mixed>|null  $rawDomains
     * @return list<string>
     */
    protected function parseAndValidateDomains(?array $rawDomains): array
    {
        if ($rawDomains === null) {
            return [];
        }

        $normalized = [];

        foreach ($rawDomains as $entry) {
            if (! is_string($entry)) {
                throw ValidationException::withMessages([
                    'allowed_domains' => 'Each allowed domain must be a valid hostname.',
                ]);
            }

            $trimmed = trim($entry);
            if ($trimmed === '') {
                continue;
            }

            $clean = Site::normalizeDomain($trimmed);
            if ($clean === null) {
                throw ValidationException::withMessages([
                    'allowed_domains' => sprintf('"%s" is not a valid domain hostname.', $trimmed),
                ]);
            }

            $normalized[] = $clean;
        }

        return array_values(array_unique($normalized));
    }
}
