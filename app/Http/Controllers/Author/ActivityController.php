<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\AccountActivity;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLog,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $q = trim((string) $request->query('q', ''));
        $event = trim((string) $request->query('event', ''));
        $outcome = trim((string) $request->query('outcome', ''));
        $rawSiteId = $request->query('site_id');
        $siteId = is_numeric($rawSiteId) && (int) $rawSiteId > 0 ? (int) $rawSiteId : null;

        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 25;
        }

        if (! in_array($outcome, ['succeeded', 'failed', 'info'], true)) {
            $outcome = '';
        }

        $userSites = $user->sites()
            ->orderBy('name')
            ->get(['id', 'name']);

        $ownedSiteIds = $userSites->pluck('id')->all();

        $query = AccountActivity::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('title', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('site_name', 'like', $like)
                    ->orWhere('event', 'like', $like);
            });
        }

        if ($event !== '') {
            $query->where('event', $event);
        }

        if ($outcome !== '') {
            $query->where('outcome', $outcome);
        }

        if ($siteId !== null) {
            if (in_array($siteId, $ownedSiteIds, true)) {
                $query->where('site_id', $siteId);
            } else {
                // Foreign or nonexistent site_id: never leak any rows.
                $query->whereRaw('1 = 0');
            }
        }

        $activities = $query
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (AccountActivity $item): array => [
                'id' => $item->id,
                'event' => $item->event,
                'event_label' => $this->activityLog->labelFor($item->event),
                'outcome' => $item->outcome,
                'title' => $item->title,
                'summary' => $item->summary,
                'site_id' => $item->site_id,
                'site_name' => $item->site_name,
                'site_exists' => $item->site_id !== null && in_array($item->site_id, $ownedSiteIds, true),
                'metadata' => $item->metadata,
                'ip_address' => $item->ip_address,
                'created_at' => $item->created_at?->toIso8601String(),
                'created_at_human' => $item->created_at?->diffForHumans(),
            ]);

        $totalCount = AccountActivity::query()
            ->where('user_id', $user->id)
            ->count();

        $last7DaysCount = AccountActivity::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $eventOptions = [
            ['value' => '', 'label' => 'All events'],
        ];
        foreach ($this->activityLog->eventCatalog() as $key => $label) {
            $eventOptions[] = ['value' => $key, 'label' => $label];
        }

        $siteOptions = [
            ['value' => '', 'label' => 'All sites'],
        ];
        foreach ($userSites as $site) {
            $siteOptions[] = ['value' => (string) $site->id, 'label' => $site->name];
        }

        return Inertia::render('Author/Activity/Index', [
            'activities' => $activities,
            'filters' => [
                'q' => $q,
                'event' => $event,
                'site_id' => $siteId !== null && in_array($siteId, $ownedSiteIds, true) ? (string) $siteId : '',
                'outcome' => $outcome,
                'per_page' => $perPage,
            ],
            'eventOptions' => $eventOptions,
            'siteOptions' => $siteOptions,
            'summary' => [
                'total' => $totalCount,
                'last_7_days' => $last7DaysCount,
            ],
        ]);
    }
}
