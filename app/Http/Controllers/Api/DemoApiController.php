<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ContentModerationService;
use App\Services\LlmProviderService;
use App\Services\SiteCrawlerService;
use App\Services\SsrfUrlValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DemoApiController extends Controller
{
    private const CACHE_PREFIX = 'helpkiwi:demo:';

    private const CACHE_TTL_MINUTES = 30;

    public function __construct(
        protected SsrfUrlValidator $ssrf,
        protected SiteCrawlerService $crawler,
        protected LlmProviderService $llm,
        protected ContentModerationService $moderation,
    ) {}

    public function crawl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:500'],
        ]);

        try {
            $safeUrl = $this->ssrf->assertSafe($validated['url']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'url' => [$e->getMessage()],
                ],
            ], 422);
        }

        $result = $this->crawler->crawlForDemo($safeUrl, 5);

        $demoToken = 'demo_'.Str::random(32);

        Cache::put(
            self::CACHE_PREFIX.$demoToken,
            $result,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
        );

        return response()->json([
            'demo_token' => $demoToken,
            'site_title' => $result['site_title'],
            'pages_crawled' => $result['pages_crawled'],
            'token_count' => $result['token_count'],
            'pages' => array_map(
                fn (array $page): array => [
                    'url' => $page['url'],
                    'title' => $page['title'],
                ],
                $result['pages'],
            ),
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'demo_token' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:1000'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:2000'],
        ]);

        $demoData = Cache::get(self::CACHE_PREFIX.$validated['demo_token']);
        if (! is_array($demoData)) {
            return response()->json([
                'message' => 'Demo session expired or not found.',
            ], 404);
        }

        if ($this->moderation->check($validated['message'])['flagged']) {
            return response()->json([
                'reply' => ContentModerationService::REFUSAL_MESSAGE,
                'unanswered' => false,
                'moderated' => true,
            ]);
        }

        $result = $this->llm->chatForDemo(
            $demoData,
            $validated['message'],
            $validated['history'] ?? [],
        );

        return response()->json([
            'reply' => $result['reply'],
            'unanswered' => $result['unanswered'],
        ]);
    }
}
