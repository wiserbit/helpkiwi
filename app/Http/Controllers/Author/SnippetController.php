<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeSnippet;
use App\Models\Site;
use App\Services\ActivityLogService;
use App\Services\SiteCrawlerService;
use App\Services\TokenEstimator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SnippetController extends Controller
{
    public function __construct(
        protected TokenEstimator $tokens,
        protected SiteCrawlerService $crawler,
        protected ActivityLogService $activity,
    ) {}

    public function store(Request $request, Site $site): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:4000'],
            'enabled' => ['sometimes', 'boolean'],
        ]);

        $tokenCount = $this->tokens->estimate($validated['question']."\n".$validated['answer']);

        $snippet = $site->knowledgeSnippets()->create([
            'question' => trim($validated['question']),
            'answer' => trim($validated['answer']),
            'source' => 'manual',
            'enabled' => $validated['enabled'] ?? true,
            'token_count' => $tokenCount,
        ]);

        $siteTokenCount = $this->crawler->recalculateSiteTokenCount($site);

        $this->activity->record(
            user: $request->user(),
            event: 'snippet.created',
            title: "Created Q&A snippet for \"{$site->name}\"",
            site: $site,
            summary: Str::limit($snippet->question, 140),
            metadata: [
                'snippet_id' => $snippet->id,
                'question' => $snippet->question,
                'token_count' => $tokenCount,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'snippet' => $snippet,
                'site_token_count' => $siteTokenCount,
            ], 201);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Q&A snippet created.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Q&A snippet created.');
    }

    public function update(Request $request, Site $site, KnowledgeSnippet $snippet): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        if ($snippet->site_id !== $site->id) {
            abort(404);
        }

        $validated = $request->validate([
            'question' => ['sometimes', 'required', 'string', 'max:500'],
            'answer' => ['sometimes', 'required', 'string', 'max:4000'],
            'enabled' => ['sometimes', 'boolean'],
        ]);

        $question = array_key_exists('question', $validated) ? trim($validated['question']) : $snippet->question;
        $answer = array_key_exists('answer', $validated) ? trim($validated['answer']) : $snippet->answer;

        $snippet->update([
            'question' => $question,
            'answer' => $answer,
            'enabled' => array_key_exists('enabled', $validated) ? (bool) $validated['enabled'] : $snippet->enabled,
            'token_count' => $this->tokens->estimate($question."\n".$answer),
        ]);

        $siteTokenCount = $this->crawler->recalculateSiteTokenCount($site);

        $this->activity->record(
            user: $request->user(),
            event: 'snippet.updated',
            title: "Updated Q&A snippet for \"{$site->name}\"",
            site: $site,
            summary: Str::limit($question, 140),
            metadata: [
                'snippet_id' => $snippet->id,
                'question' => $question,
                'enabled' => (bool) $snippet->enabled,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'snippet' => $snippet->fresh(),
                'site_token_count' => $siteTokenCount,
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Q&A snippet updated.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Q&A snippet updated.');
    }

    public function destroy(Request $request, Site $site, KnowledgeSnippet $snippet): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $site);

        if ($snippet->site_id !== $site->id) {
            abort(404);
        }

        $deletedSnippetId = $snippet->id;
        $question = $snippet->question;

        $snippet->delete();

        $siteTokenCount = $this->crawler->recalculateSiteTokenCount($site);

        $this->activity->record(
            user: $request->user(),
            event: 'snippet.deleted',
            title: "Deleted Q&A snippet from \"{$site->name}\"",
            site: $site,
            summary: Str::limit($question, 140),
            metadata: [
                'deleted_snippet_id' => $deletedSnippetId,
                'question' => $question,
            ],
            ipAddress: $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'site_token_count' => $siteTokenCount,
            ]);
        }

        if ($request->headers->has('referer')) {
            return back()->with('status', 'Q&A snippet deleted.');
        }

        return redirect()
            ->route('author.sites.knowledge', $site)
            ->with('status', 'Q&A snippet deleted.');
    }
}
