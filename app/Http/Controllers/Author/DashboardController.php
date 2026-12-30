<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Services\PlanQuotaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        protected PlanQuotaService $quotas,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $sites = $user->sites()
            ->withCount(['knowledgePages', 'knowledgeSnippets', 'conversations', 'leads'])
            ->latest()
            ->get();

        $siteIds = $sites->pluck('id')->all();
        $satisfaction = [
            'thumbs_up' => 0,
            'thumbs_down' => 0,
            'total_rated' => 0,
            'score' => null,
        ];

        if (! empty($siteIds)) {
            $ratingRow = Message::query()
                ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
                ->whereIn('conversations.site_id', $siteIds)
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

        return Inertia::render('Author/Dashboard', [
            'sites' => $sites,
            'quota' => $this->quotas->summaryForUser($user),
            'satisfaction' => $satisfaction,
        ]);
    }
}
