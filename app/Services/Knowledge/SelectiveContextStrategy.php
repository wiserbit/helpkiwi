<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgePage;
use App\Models\Site;
use App\Services\TokenEstimator;

class SelectiveContextStrategy implements KnowledgeContextStrategy
{
    public const DEFAULT_TOKEN_BUDGET = 55000;

    public const DEFAULT_TOP_K = 25;

    private const BM25_K1 = 1.5;

    private const BM25_B = 0.75;

    private const STOP_WORDS = [
        'the', 'and', 'for', 'you', 'your', 'with', 'that', 'this', 'what', 'how',
        'can', 'does', 'are', 'have', 'from', 'about', 'was', 'were', 'will', 'would',
        'could', 'should', 'into', 'out', 'our', 'their', 'there', 'here', 'when',
        'where', 'why', 'who', 'which', 'not', 'but', 'all', 'any', 'too', 'very',
        'just', 'more', 'some', 'such', 'than', 'then', 'them', 'they', 'been', 'being',
    ];

    public function __construct(
        protected TokenEstimator $tokens,
        protected int $tokenBudget = self::DEFAULT_TOKEN_BUDGET,
        protected int $topK = self::DEFAULT_TOP_K,
    ) {}

    public function build(Site $site, string $query, ?string $currentPageUrl = null): array
    {
        $budget = max(2000, $this->tokenBudget);
        $sections = [];
        $candidateSources = [];
        $usedTokens = 0;
        $pagesUsed = 0;

        // Always include all enabled Q&A snippets first (authoritative)
        $snippets = $site->knowledgeSnippets()
            ->where('enabled', true)
            ->orderByDesc('id')
            ->get();

        if ($snippets->isNotEmpty()) {
            $snippetLines = ['## Custom Q&A Snippets (Authoritative)'];
            foreach ($snippets as $snippet) {
                $entry = "Q: {$snippet->question}\nA: {$snippet->answer}";
                $entryTokens = $this->tokens->estimate($entry);
                if ($usedTokens + $entryTokens > $budget) {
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

        $nonEmptyPages = [];
        foreach ($pages as $page) {
            if (trim((string) $page->markdown_content) !== '') {
                $nonEmptyPages[] = $page;
            }
        }

        if ($nonEmptyPages === []) {
            return [
                'markdown' => implode("\n\n---\n\n", $sections),
                'strategy' => 'selective',
                'pages_used' => 0,
                'total_pages' => $totalPages,
                'candidate_sources' => [],
            ];
        }

        $ranked = $this->rankPages($nonEmptyPages, $query, $currentPageUrl);
        $selectedPages = array_slice($ranked, 0, max(1, $this->topK));

        foreach ($selectedPages as $page) {
            $markdown = trim((string) $page->markdown_content);
            $title = trim((string) $page->title) !== '' ? trim((string) $page->title) : (string) $page->url;
            $url = trim((string) $page->url);
            $isCitable = (bool) preg_match('/^https?:\/\/.+/i', $url);

            $sourceNumber = $isCitable ? (count($candidateSources) + 1) : null;
            $header = $sourceNumber !== null
                ? "## [SOURCE {$sourceNumber}] Page: {$title}\nURL: {$url}"
                : "## Page: {$title}\nURL: {$url}";

            $block = "{$header}\n\n{$markdown}";
            $blockTokens = $this->tokens->estimate($block);

            if ($usedTokens + $blockTokens > $budget) {
                $remaining = $budget - $usedTokens;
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
            'strategy' => 'selective',
            'pages_used' => $pagesUsed,
            'total_pages' => $totalPages,
            'candidate_sources' => $candidateSources,
        ];
    }

    /**
     * Rank enabled pages by current-page match + BM25 relevance over title, URL path, and content.
     *
     * @param  list<KnowledgePage>  $pages
     * @return list<KnowledgePage>
     */
    protected function rankPages(array $pages, string $query, ?string $currentPageUrl): array
    {
        $queryTerms = $this->tokenize($query);
        $normalizedCurrent = $currentPageUrl !== null ? $this->normalizeUrlForMatch($currentPageUrl) : null;
        $normalizedCurrentNoQuery = $currentPageUrl !== null ? $this->normalizeUrlForMatch($currentPageUrl, stripQuery: true) : null;

        $docCount = count($pages);
        $docFreqs = [];
        $docData = [];
        $totalDocLength = 0;

        foreach ($pages as $idx => $page) {
            $bodyTokens = $this->tokenize((string) $page->markdown_content);
            $titleTokens = $this->tokenize((string) $page->title);
            $urlPath = (string) (parse_url((string) $page->url, PHP_URL_PATH) ?: '');
            $urlTokens = $this->tokenize(str_replace(['/', '-', '_'], ' ', $urlPath));

            // Weighted term frequencies (title 3x, URL path 2x, body 1x)
            $tf = [];
            foreach ($bodyTokens as $token) {
                $tf[$token] = ($tf[$token] ?? 0.0) + 1.0;
            }
            foreach ($titleTokens as $token) {
                $tf[$token] = ($tf[$token] ?? 0.0) + 3.0;
            }
            foreach ($urlTokens as $token) {
                $tf[$token] = ($tf[$token] ?? 0.0) + 2.0;
            }

            $docLen = max(1, count($bodyTokens) + count($titleTokens));
            $totalDocLength += $docLen;

            foreach (array_keys($tf) as $term) {
                $docFreqs[$term] = ($docFreqs[$term] ?? 0) + 1;
            }

            $pageNorm = $this->normalizeUrlForMatch((string) $page->url);
            $pageNormNoQuery = $this->normalizeUrlForMatch((string) $page->url, stripQuery: true);
            $isCurrentPage = $normalizedCurrent !== null
                && ($pageNorm === $normalizedCurrent || ($normalizedCurrentNoQuery !== null && $pageNormNoQuery === $normalizedCurrentNoQuery));

            $docData[$idx] = [
                'page' => $page,
                'tf' => $tf,
                'len' => $docLen,
                'is_current' => $isCurrentPage,
            ];
        }

        $avgDocLen = max(1.0, $totalDocLength / max(1, $docCount));
        $scored = [];

        foreach ($docData as $idx => $doc) {
            $score = 0.0;

            if ($queryTerms !== []) {
                foreach ($queryTerms as $term) {
                    $freq = $doc['tf'][$term] ?? 0.0;
                    if ($freq <= 0.0) {
                        continue;
                    }
                    $df = $docFreqs[$term] ?? 0;
                    $idf = log((($docCount - $df + 0.5) / ($df + 0.5)) + 1.0);
                    $numerator = $freq * (self::BM25_K1 + 1.0);
                    $denominator = $freq + self::BM25_K1 * (1.0 - self::BM25_B + self::BM25_B * ($doc['len'] / $avgDocLen));
                    $score += $idf * ($numerator / $denominator);
                }
            }

            $scored[] = [
                'page' => $doc['page'],
                'is_current' => $doc['is_current'],
                'score' => $score,
                'order' => $idx,
            ];
        }

        usort($scored, static function (array $a, array $b): int {
            if ($a['is_current'] !== $b['is_current']) {
                return $a['is_current'] ? -1 : 1;
            }
            if (abs($a['score'] - $b['score']) > 1e-9) {
                return $a['score'] < $b['score'] ? 1 : -1;
            }

            return $a['order'] <=> $b['order'];
        });

        return array_map(static fn (array $item): KnowledgePage => $item['page'], $scored);
    }

    /**
     * @return list<string>
     */
    protected function tokenize(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $lower = mb_strtolower($text, 'UTF-8');
        preg_match_all('/[\p{L}\p{N}]+/u', $lower, $matches);
        $raw = $matches[0] ?? [];

        $tokens = [];
        foreach ($raw as $word) {
            if (mb_strlen($word, 'UTF-8') < 2) {
                continue;
            }
            if (in_array($word, self::STOP_WORDS, true)) {
                continue;
            }
            $tokens[] = $word;
        }

        return $tokens;
    }

    protected function normalizeUrlForMatch(string $url, bool $stripQuery = false): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host'])) {
            return strtolower(rtrim($trimmed, '/'));
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $host = strtolower((string) $parts['host']);
        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        } elseif ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $query = (! $stripQuery && isset($parts['query']) && $parts['query'] !== '')
            ? '?'.$parts['query']
            : '';

        return "{$scheme}://{$host}{$path}{$query}";
    }
}
