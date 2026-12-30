<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Site;
use App\Services\ActivityLogService;
use App\Services\SiteCrawlerService;
use App\Services\TokenEstimator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ConversationTeachController extends Controller
{
    public function __construct(
        protected TokenEstimator $tokens,
        protected SiteCrawlerService $crawler,
        protected ActivityLogService $activity,
    ) {}

    public function teach(Request $request, Site $site, Conversation $conversation): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        if ($conversation->site_id !== $site->id) {
            abort(404);
        }

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:4000'],
            'message_id' => ['nullable', 'integer'],
        ]);

        $question = trim($validated['question']);
        $answer = trim($validated['answer']);

        $snippet = $site->knowledgeSnippets()->create([
            'question' => $question,
            'answer' => $answer,
            'source' => 'teach',
            'enabled' => true,
            'token_count' => $this->tokens->estimate($question."\n".$answer),
        ]);

        if (! empty($validated['message_id'])) {
            $conversation->messages()
                ->where('id', (int) $validated['message_id'])
                ->update(['unanswered' => false]);
        } else {
            $conversation->messages()
                ->where('unanswered', true)
                ->update(['unanswered' => false]);
        }

        $stillUnanswered = $conversation->messages()
            ->where('unanswered', true)
            ->exists();

        $conversation->update([
            'has_unanswered' => $stillUnanswered,
        ]);

        $siteTokenCount = $this->crawler->recalculateSiteTokenCount($site);

        $this->activity->record(
            user: $request->user(),
            event: 'conversation.taught',
            title: "Taught AI from conversation #{$conversation->id}",
            site: $site,
            summary: Str::limit($question, 140),
            metadata: [
                'conversation_id' => $conversation->id,
                'snippet_id' => $snippet->id,
                'question' => $question,
                'still_unanswered' => $stillUnanswered,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'snippet' => $snippet,
                'conversation' => $conversation->fresh(),
                'site_token_count' => $siteTokenCount,
            ], 201);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Saved answer to Knowledge Base and marked conversation resolved.');
        }

        return redirect()
            ->route('author.sites.conversations', $site)
            ->with('status', 'Saved answer to Knowledge Base and marked conversation resolved.');
    }
}
