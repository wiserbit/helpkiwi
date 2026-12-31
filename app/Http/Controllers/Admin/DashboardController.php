<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\KnowledgePage;
use App\Models\KnowledgeSnippet;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use App\Services\Admin\CostMonitoringService;
use App\Services\AiSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        protected AiSettingsService $aiSettings,
        protected CostMonitoringService $costMonitoring,
    ) {}

    public function __invoke(): Response
    {
        $yearMonth = now()->format('Y-m');
        $monthlyTotals = UsageMonthly::query()
            ->where('year_month', $yearMonth)
            ->selectRaw('COALESCE(SUM(ai_replies), 0) as replies, COALESCE(SUM(prompt_tokens), 0) as prompt_tokens, COALESCE(SUM(completion_tokens), 0) as completion_tokens')
            ->first();

        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

        $stats = [
            'total_users' => User::query()->count(),
            'admin_users' => User::query()->where('is_admin', true)->count(),
            'total_sites' => Site::query()->count(),
            'active_sites' => Site::query()->where('status', 'active')->count(),
            'paused_sites' => Site::query()->where('status', 'paused')->count(),
            'total_pages' => KnowledgePage::query()->count(),
            'total_snippets' => KnowledgeSnippet::query()->count(),
            'total_conversations' => Conversation::query()->count(),
            'total_leads' => Lead::query()->count(),
            'month_replies' => (int) ($monthlyTotals->replies ?? 0),
            'month_prompt_tokens' => (int) ($monthlyTotals->prompt_tokens ?? 0),
            'month_completion_tokens' => (int) ($monthlyTotals->completion_tokens ?? 0),
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedJobs,
        ];

        $recentUsers = User::query()
            ->withCount('sites')
            ->latest()
            ->limit(6)
            ->get(['id', 'name', 'email', 'plan', 'is_admin', 'created_at']);

        $recentSites = Site::query()
            ->with('user:id,name,email')
            ->withCount(['knowledgePages', 'conversations', 'leads'])
            ->latest()
            ->limit(6)
            ->get();

        $csatRow = Conversation::query()
            ->whereNotNull('csat_rating')
            ->selectRaw('COUNT(*) as total_rated, AVG(csat_rating) as avg_rating')
            ->first();

        $thumbsRow = Message::query()
            ->where('role', 'assistant')
            ->whereNotNull('rating')
            ->selectRaw('SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as thumbs_up')
            ->selectRaw('SUM(CASE WHEN rating = -1 THEN 1 ELSE 0 END) as thumbs_down')
            ->first();

        $thumbsUp = (int) ($thumbsRow->thumbs_up ?? 0);
        $thumbsDown = (int) ($thumbsRow->thumbs_down ?? 0);
        $thumbsTotal = $thumbsUp + $thumbsDown;

        $csatSummary = [
            'total_rated' => (int) ($csatRow->total_rated ?? 0),
            'average' => $csatRow && (int) $csatRow->total_rated > 0
                ? round((float) $csatRow->avg_rating, 2)
                : null,
            'thumbs_up' => $thumbsUp,
            'thumbs_down' => $thumbsDown,
            'thumbs_score' => $thumbsTotal > 0 ? (int) round(($thumbsUp / $thumbsTotal) * 100) : null,
        ];

        $recentRatings = Conversation::query()
            ->with('site:id,name')
            ->whereNotNull('csat_rating')
            ->orderByDesc('csat_rated_at')
            ->limit(8)
            ->get(['id', 'site_id', 'page_title', 'csat_rating', 'csat_comment', 'csat_rated_at']);

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'aiSettings' => $this->aiSettings->publicResolved(),
            'costSummary' => $this->costMonitoring->dashboardSummary($yearMonth),
            'csatSummary' => $csatSummary,
            'recentRatings' => $recentRatings,
            'recentUsers' => $recentUsers,
            'recentSites' => $recentSites,
        ]);
    }
}
