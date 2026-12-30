<?php

namespace App\Services\Knowledge;

use App\Models\Site;
use App\Services\TokenEstimator;

class FullContextStrategy implements KnowledgeContextStrategy
{
    public function __construct(
        protected TokenEstimator $tokens,
    ) {}

    public function build(Site $site, string $query, ?string $currentPageUrl = null): array
    {
        $maxSiteTokens = (int) config('helpkiwi.crawler.max_site_tokens', 250000);
        $sections = [];
        $candidateSources = [];
        $usedTokens = 0;
        $pagesUsed = 0;

        $snippets = $site->knowledgeSnippets()
            ->where('enabled', true)
            ->orderByDesc('id')
            ->get();

        if ($snippets->isNotEmpty()) {
            $snippetLines = ['## Custom Q&A Snippets (Authoritative)'];
            foreach ($snippets as $snippet) {
                $entry = "Q: {$snippet->question}\nA: {$snippet->answer}";
                $entryTokens = $this->tokens->estimate($entry);
                if ($usedTokens + $entryTokens > $maxSiteTokens) {
                    break;
                }
                $snippetLines[] = $entry;
                $usedTokens += $entryTokens;
            }
            if (count($snippetLines) > 1) {
                $sections[] = implode("\n\n", $snippetLines);
            }
        }

        $pages = $site->knowledgePages()
            ->where('enabled', true)
            ->orderBy('id')
            ->get();

        $totalPages = $pages->count();

        foreach ($pages as $page) {
            $markdown = trim((string) $page->markdown_content);
            if ($markdown === '') {
                continue;
            }

            $title = trim((string) $page->title) !== '' ? trim((string) $page->title) : (string) $page->url;
            $url = trim((string) $page->url);
            $isCitable = $this->isCitableHttpUrl($url);

            $sourceNumber = $isCitable ? (count($candidateSources) + 1) : null;
            $header = $sourceNumber !== null
                ? "## [SOURCE {$sourceNumber}] Page: {$title}\nURL: {$url}"
                : "## Page: {$title}\nURL: {$url}";

            $block = "{$header}\n\n{$markdown}";
            $blockTokens = $this->tokens->estimate($block);

            if ($usedTokens + $blockTokens > $maxSiteTokens) {
                $remaining = $maxSiteTokens - $usedTokens;
                if ($remaining > 200) {
                    $sections[] = $this->tokens->truncateToTokens($block, $remaining);
                    if ($isCitable) {
                        $candidateSources[] = ['title' => $title, 'url' => $url];
                    }
                    $pagesUsed++;
                }
                break;
            }

            $sections[] = $block;
            $usedTokens += $blockTokens;
            if ($isCitable) {
                $candidateSources[] = ['title' => $title, 'url' => $url];
            }
            $pagesUsed++;
        }

        return [
            'markdown' => implode("\n\n---\n\n", $sections),
            'strategy' => 'full',
            'pages_used' => $pagesUsed,
            'total_pages' => $totalPages,
            'candidate_sources' => $candidateSources,
        ];
    }

    protected function isCitableHttpUrl(string $url): bool
    {
        return (bool) preg_match('/^https?:\/\/.+/i', $url);
    }
}
