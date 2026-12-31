<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationNote;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Site;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConversationController extends Controller
{
    public function __construct(
        protected ActivityLogService $activity,
    ) {}

    public function globalIndex(Request $request): Response
    {
        $user = $request->user();
        $siteOptions = $user->sites()
            ->orderBy('name')
            ->get(['id', 'name']);

        $ownerSiteIds = $siteOptions->pluck('id')->all();

        ['conversations' => $conversations, 'counts' => $counts, 'filters' => $filters, 'satisfaction' => $satisfaction] =
            $this->buildInboxPayload($request, $ownerSiteIds, null);

        return Inertia::render('Author/Conversations/Index', [
            'conversations' => $conversations,
            'counts' => $counts,
            'satisfaction' => $satisfaction,
            'filters' => $filters,
            'filter' => $filters['category'],
            'siteOptions' => $siteOptions,
        ]);
    }

    public function index(Request $request, Site $site): Response
    {
        Gate::authorize('view', $site);

        ['conversations' => $conversations, 'counts' => $counts, 'filters' => $filters, 'satisfaction' => $satisfaction] =
            $this->buildInboxPayload($request, [$site->id], $site);

        return Inertia::render('Author/Sites/Conversations', [
            'site' => $site,
            'conversations' => $conversations,
            'counts' => $counts,
            'satisfaction' => $satisfaction,
            'filters' => $filters,
            'filter' => $filters['category'],
        ]);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $conversation->load([
            'site:id,user_id,name,primary_url',
            'messages' => fn ($q) => $q->orderBy('id'),
            'leads' => fn ($q) => $q->orderByDesc('id'),
            'notes' => fn ($q) => $q->with('user:id,name')->orderByDesc('id'),
        ]);

        Gate::authorize('view', $conversation->site);

        return response()->json([
            'conversation' => $conversation,
        ]);
    }

    public function storeNote(Request $request, Conversation $conversation): JsonResponse
    {
        $site = $conversation->site;
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $note = $conversation->notes()->create([
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        $note->load('user:id,name');

        $this->activity->record(
            user: $request->user(),
            event: 'conversation.note_added',
            title: "Added note on conversation #{$conversation->id}",
            site: $site,
            summary: Str::limit($note->body, 140),
            metadata: [
                'conversation_id' => $conversation->id,
                'note_id' => $note->id,
            ],
            ipAddress: $request->ip(),
        );

        return response()->json([
            'note' => $note,
        ], 201);
    }

    public function updateNote(Request $request, Conversation $conversation, ConversationNote $note): JsonResponse
    {
        $site = $conversation->site;
        Gate::authorize('update', $site);

        abort_if($note->conversation_id !== $conversation->id, 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $note->update([
            'body' => trim($validated['body']),
        ]);

        $note->load('user:id,name');

        return response()->json([
            'note' => $note,
        ]);
    }

    public function destroyNote(Request $request, Conversation $conversation, ConversationNote $note): JsonResponse
    {
        $site = $conversation->site;
        Gate::authorize('update', $site);

        abort_if($note->conversation_id !== $conversation->id, 404);

        $note->delete();

        return response()->json([
            'ok' => true,
        ]);
    }

    public function resolve(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $site = $conversation->site;
        Gate::authorize('update', $site);

        $resolvedMessages = $conversation->messages()
            ->where('unanswered', true)
            ->update(['unanswered' => false]);

        $conversation->update([
            'has_unanswered' => false,
        ]);

        $this->activity->record(
            user: $request->user(),
            event: 'conversation.resolved',
            title: "Resolved conversation #{$conversation->id}",
            site: $site,
            summary: $conversation->page_title
                ? Str::limit($conversation->page_title, 140)
                : ($conversation->page_url ? Str::limit($conversation->page_url, 140) : null),
            metadata: [
                'conversation_id' => $conversation->id,
                'resolved_messages' => $resolvedMessages,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'conversation' => $conversation->fresh(),
                'resolved_messages' => $resolvedMessages,
            ]);
        }

        return back()->with('status', 'Conversation marked as resolved.');
    }

    public function destroy(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $site = $conversation->site;
        Gate::authorize('delete', $site);

        $conversationId = $conversation->id;
        $pageSummary = $conversation->page_title ?: $conversation->page_url;
        $conversation->delete();

        $this->activity->record(
            user: $request->user(),
            event: 'conversation.deleted',
            title: "Deleted conversation #{$conversationId}",
            site: $site,
            summary: $pageSummary ? Str::limit($pageSummary, 140) : null,
            metadata: [
                'conversation_id' => $conversationId,
                'site_id' => $site->id,
                'site_name' => $site->name,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'deleted_id' => $conversationId,
            ]);
        }

        return back()->with('status', 'Conversation deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $ownerSiteIds = $user->sites()->pluck('id')->all();

        $filters = $this->parseFilters($request, null);

        $query = $this->buildFilteredQuery($ownerSiteIds, $filters, includeSummarySubquery: true);
        $this->applySorting($query, $filters['sort'], $filters['dir'], $request->has('dir'));

        $filename = 'helpkiwi-conversations-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'id',
                'site',
                'date',
                'status',
                'country',
                'device',
                'os',
                'browser',
                'language',
                'referrer',
                'page_url',
                'messages_count',
                'first_question',
                'lead_name',
                'lead_email',
                'ai_summary',
                'visitor_name',
                'visitor_email',
            ]);

            foreach ($query->cursor() as $conv) {
                $date = $conv->last_message_at ?? $conv->created_at;
                $resolvedVisitorName = $conv->visitor_name ?: ($conv->lead_name ?? '');
                $resolvedVisitorEmail = $conv->visitor_email ?: ($conv->lead_email ?? '');
                fputcsv($out, [
                    $conv->id,
                    $conv->site?->name ?? '',
                    $date ? $date->toIso8601String() : '',
                    $conv->has_unanswered ? 'unanswered' : 'answered',
                    $conv->country_code ?? '',
                    $conv->device_type ?? '',
                    $conv->os_name ?? '',
                    $conv->browser_name ?? '',
                    $conv->language ?? '',
                    $conv->referrer_url ?? '',
                    $conv->page_url ?? '',
                    (int) ($conv->messages_count ?? 0),
                    (string) ($conv->preview_question ?? ''),
                    (string) ($conv->lead_name ?? ''),
                    (string) ($conv->lead_email ?? ''),
                    (string) ($conv->lead_ai_summary ?? ''),
                    (string) $resolvedVisitorName,
                    (string) $resolvedVisitorEmail,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<int, int>  $ownerSiteIds
     * @return array{conversations: mixed, counts: array<string, int>, filters: array<string, mixed>}
     */
    protected function buildInboxPayload(Request $request, array $ownerSiteIds, ?Site $scopedSite): array
    {
        $filters = $this->parseFilters($request, $scopedSite);

        // Compute counts on owner-scoped (+ optional site_id) base before category filter
        $countsQuery = $this->buildBaseScopeQuery($ownerSiteIds, $filters['site_id']);
        $countRow = $countsQuery
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN has_unanswered = 0 THEN 1 ELSE 0 END) as answered_count')
            ->selectRaw('SUM(CASE WHEN has_unanswered = 1 THEN 1 ELSE 0 END) as unanswered_count')
            ->selectRaw('SUM(CASE WHEN has_lead = 1 THEN 1 ELSE 0 END) as leads_count')
            ->first();

        $counts = [
            'all' => (int) ($countRow->total_count ?? 0),
            'answered' => (int) ($countRow->answered_count ?? 0),
            'unanswered' => (int) ($countRow->unanswered_count ?? 0),
            'leads' => (int) ($countRow->leads_count ?? 0),
        ];

        $scopedSiteIds = $filters['site_id'] !== null
            ? (in_array($filters['site_id'], $ownerSiteIds, true) ? [$filters['site_id']] : [])
            : $ownerSiteIds;

        $satisfaction = [
            'thumbs_up' => 0,
            'thumbs_down' => 0,
            'total_rated' => 0,
            'score' => null,
        ];

        if (! empty($scopedSiteIds)) {
            $ratingRow = Message::query()
                ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
                ->whereIn('conversations.site_id', $scopedSiteIds)
                ->where('messages.role', 'assistant')
                ->whereNotNull('messages.rating')
                ->selectRaw('SUM(CASE WHEN messages.rating = 1 THEN 1 ELSE 0 END) as thumbs_up')
                ->selectRaw('SUM(CASE WHEN messages.rating = -1 THEN 1 ELSE 0 END) as thumbs_down')
                ->first();

            $up = (int) ($ratingRow->thumbs_up ?? 0);
            $down = (int) ($ratingRow->thumbs_down ?? 0);
            $total = $up + $down;

            $satisfaction = [
                'thumbs_up' => $up,
                'thumbs_down' => $down,
                'total_rated' => $total,
                'score' => $total > 0 ? (int) round(($up / $total) * 100) : null,
            ];
        }

        $query = $this->buildFilteredQuery($ownerSiteIds, $filters);
        $this->applySorting($query, $filters['sort'], $filters['dir'], $request->has('dir'));

        $conversations = $query
            ->paginate($filters['per_page'])
            ->withQueryString();

        return [
            'conversations' => $conversations,
            'counts' => $counts,
            'satisfaction' => $satisfaction,
            'filters' => $filters,
        ];
    }

    /**
     * @return array{q: string, category: string, site_id: ?int, device: string, sort: string, dir: string, per_page: int}
     */
    protected function parseFilters(Request $request, ?Site $scopedSite): array
    {
        $q = trim((string) $request->query('q', ''));

        $rawCategory = (string) $request->query('category', $request->query('filter', 'all'));
        $category = in_array($rawCategory, ['all', 'answered', 'unanswered', 'leads'], true)
            ? $rawCategory
            : 'all';

        $siteId = null;
        if ($scopedSite !== null) {
            $siteId = $scopedSite->id;
        } else {
            $rawSiteId = $request->query('site_id');
            if ($rawSiteId !== null && $rawSiteId !== '' && is_numeric($rawSiteId)) {
                $parsedSiteId = (int) $rawSiteId;
                if ($parsedSiteId > 0) {
                    $siteId = $parsedSiteId;
                }
            }
        }

        $rawDevice = strtolower(trim((string) $request->query('device', '')));
        $device = in_array($rawDevice, ['desktop', 'mobile', 'tablet', 'bot', 'unknown'], true)
            ? $rawDevice
            : '';

        $rawSort = (string) $request->query('sort', 'latest');
        $sort = in_array($rawSort, ['latest', 'messages', 'oldest'], true)
            ? $rawSort
            : 'latest';

        $rawDir = strtolower((string) $request->query('dir', $sort === 'oldest' ? 'asc' : 'desc'));
        $dir = in_array($rawDir, ['asc', 'desc'], true)
            ? $rawDir
            : ($sort === 'oldest' ? 'asc' : 'desc');

        $rawPerPage = (int) $request->query('per_page', 25);
        $perPage = in_array($rawPerPage, [10, 25, 50], true) ? $rawPerPage : 25;

        return [
            'q' => $q,
            'category' => $category,
            'site_id' => $siteId,
            'device' => $device,
            'sort' => $sort,
            'dir' => $dir,
            'per_page' => $perPage,
        ];
    }

    /**
     * @param  array<int, int>  $ownerSiteIds
     */
    protected function buildBaseScopeQuery(array $ownerSiteIds, ?int $siteId): Builder
    {
        $query = Conversation::query();

        if (empty($ownerSiteIds)) {
            return $query->whereRaw('1 = 0');
        }

        $query->whereIn('conversations.site_id', $ownerSiteIds);

        if ($siteId !== null) {
            $query->where('conversations.site_id', $siteId);
        }

        return $query;
    }

    /**
     * @param  array<int, int>  $ownerSiteIds
     * @param  array{q: string, category: string, site_id: ?int, device: string, sort: string, dir: string, per_page: int}  $filters
     */
    protected function buildFilteredQuery(array $ownerSiteIds, array $filters, bool $includeSummarySubquery = false): Builder
    {
        $query = $this->buildBaseScopeQuery($ownerSiteIds, $filters['site_id'])
            ->select([
                'conversations.id',
                'conversations.site_id',
                'conversations.visitor_session_id',
                'conversations.visitor_name',
                'conversations.visitor_email',
                'conversations.page_url',
                'conversations.page_title',
                'conversations.has_unanswered',
                'conversations.has_lead',
                'conversations.handoff_clicks_count',
                'conversations.last_handoff_click_at',
                'conversations.last_message_at',
                'conversations.created_at',
                'conversations.country_code',
                'conversations.device_type',
                'conversations.os_name',
                'conversations.browser_name',
                'conversations.language',
                'conversations.referrer_url',
            ])
            ->with(['site:id,name'])
            ->withCount(['messages', 'notes'])
            ->addSelect([
                'preview_question' => Message::query()
                    ->select('content')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->where('role', 'user')
                    ->orderBy('id')
                    ->limit(1),
                'lead_email' => Lead::query()
                    ->select('visitor_email')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->orderByDesc('id')
                    ->limit(1),
                'lead_name' => Lead::query()
                    ->select('visitor_name')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->orderByDesc('id')
                    ->limit(1),
                'thumbs_up_count' => Message::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->where('role', 'assistant')
                    ->where('rating', 1),
                'thumbs_down_count' => Message::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->where('role', 'assistant')
                    ->where('rating', -1),
            ]);

        if ($includeSummarySubquery) {
            $query->addSelect([
                'lead_ai_summary' => Lead::query()
                    ->select('ai_summary')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->orderByDesc('id')
                    ->limit(1),
            ]);
        }

        if ($filters['category'] === 'answered') {
            $query->where('conversations.has_unanswered', false);
        } elseif ($filters['category'] === 'unanswered') {
            $query->where('conversations.has_unanswered', true);
        } elseif ($filters['category'] === 'leads') {
            $query->where('conversations.has_lead', true);
        }

        if ($filters['device'] !== '') {
            $query->where('conversations.device_type', $filters['device']);
        }

        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $query->where(function (Builder $sub) use ($like): void {
                $sub->where('conversations.page_url', 'like', $like)
                    ->orWhere('conversations.page_title', 'like', $like)
                    ->orWhere('conversations.country_code', 'like', $like)
                    ->orWhere('conversations.visitor_session_id', 'like', $like)
                    ->orWhere('conversations.visitor_name', 'like', $like)
                    ->orWhere('conversations.visitor_email', 'like', $like)
                    ->orWhereHas('messages', function (Builder $msgQuery) use ($like): void {
                        $msgQuery->where('content', 'like', $like);
                    })
                    ->orWhereHas('leads', function (Builder $leadQuery) use ($like): void {
                        $leadQuery->where('visitor_email', 'like', $like)
                            ->orWhere('visitor_name', 'like', $like);
                    });
            });
        }

        return $query;
    }

    protected function applySorting(Builder $query, string $sort, string $dir, bool $hasExplicitDir): void
    {
        if ($sort === 'messages') {
            $query->orderBy('messages_count', $dir)
                ->orderByDesc('conversations.last_message_at')
                ->orderByDesc('conversations.id');

            return;
        }

        if ($sort === 'oldest') {
            $effectiveDir = $hasExplicitDir ? $dir : 'asc';
            $query->orderBy('conversations.last_message_at', $effectiveDir)
                ->orderBy('conversations.id', $effectiveDir);

            return;
        }

        $query->orderBy('conversations.last_message_at', $dir)
            ->orderBy('conversations.id', $dir);
    }
}

