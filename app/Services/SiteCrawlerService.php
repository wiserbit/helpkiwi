<?php

namespace App\Services;

use App\Models\KnowledgePage;
use App\Models\Site;
use DOMDocument;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class SiteCrawlerService
{
    private const SKIP_EXTENSIONS = [
        '.pdf', '.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg', '.ico',
        '.zip', '.tar', '.gz', '.rar', '.7z', '.mp3', '.mp4', '.avi', '.mov',
        '.css', '.js', '.json', '.xml', '.woff', '.woff2', '.ttf', '.eot',
        '.doc', '.docx', '.xls', '.xlsx', '.ppt', '.pptx',
    ];

    public function __construct(
        protected SsrfUrlValidator $ssrf,
        protected HtmlToMarkdownDistiller $distiller,
        protected TokenEstimator $tokens,
        protected PlanQuotaService $quotas,
    ) {}

    /**
     * @return array{pages_crawled: int, token_count: int, errors: list<string>}
     */
    public function crawlSite(Site $site): array
    {
        $owner = $site->user;
        $maxPages = $owner ? $this->quotas->maxPagesPerSite($owner) : 15;
        $startedAt = now()->toIso8601String();
        $runningTokens = 0;

        $this->updateCrawlProgress($site, 'running', [
            'stage' => 'connecting',
            'pages_crawled' => 0,
            'max_pages' => $maxPages,
            'current_url' => $site->primary_url,
            'token_count' => (int) $site->token_count,
            'percent' => 5,
            'message' => 'Connecting to website…',
            'started_at' => $startedAt,
        ]);

        $exclusions = is_array($site->crawl_exclusions) ? $site->crawl_exclusions : [];
        $urlPatterns = is_array($exclusions['url_patterns'] ?? null) ? $exclusions['url_patterns'] : [];
        $cssSelectors = is_array($exclusions['css_selectors'] ?? null) ? $exclusions['css_selectors'] : [];

        try {
            $result = $this->crawlUrls($site->primary_url, $maxPages, function (array $progress) use ($site, $maxPages, $startedAt, &$runningTokens): void {
                if (isset($progress['page_tokens'])) {
                    $runningTokens += (int) $progress['page_tokens'];
                }

                $this->updateCrawlProgress($site, 'running', [
                    'stage' => $progress['stage'] ?? 'distilling',
                    'pages_crawled' => (int) ($progress['pages_crawled'] ?? 0),
                    'max_pages' => $maxPages,
                    'current_url' => $progress['current_url'] ?? $site->primary_url,
                    'token_count' => $runningTokens,
                    'percent' => (int) ($progress['percent'] ?? 15),
                    'message' => $progress['message'] ?? 'Crawling pages…',
                    'started_at' => $startedAt,
                ]);
            }, $urlPatterns, $cssSelectors);

            $this->updateCrawlProgress($site, 'running', [
                'stage' => 'updating',
                'pages_crawled' => count($result['pages']),
                'max_pages' => $maxPages,
                'current_url' => null,
                'token_count' => $runningTokens,
                'percent' => 92,
                'message' => 'Updating Knowledge Base…',
                'started_at' => $startedAt,
            ]);

            $crawledCount = 0;

            foreach ($result['pages'] as $pageData) {
                $existing = KnowledgePage::where('site_id', $site->id)
                    ->where('url', $pageData['url'])
                    ->first();

                $attributes = [
                    'title' => $pageData['title'] !== '' ? $pageData['title'] : $pageData['url'],
                    'markdown_content' => $pageData['markdown'],
                    'token_count' => $pageData['token_count'],
                    'content_hash' => hash('sha256', $pageData['markdown']),
                    'crawled_at' => now(),
                ];

                if ($existing) {
                    $existing->update($attributes);
                } else {
                    KnowledgePage::create(array_merge($attributes, [
                        'site_id' => $site->id,
                        'url' => $pageData['url'],
                        'source' => 'crawl',
                        'enabled' => true,
                    ]));
                }

                $crawledCount++;
            }

            $totalTokens = $this->recalculateSiteTokenCount($site);
            $site->update([
                'last_crawled_at' => now(),
                'crawl_status' => 'completed',
                'crawl_progress' => [
                    'stage' => 'completed',
                    'pages_crawled' => $crawledCount,
                    'max_pages' => $maxPages,
                    'current_url' => null,
                    'token_count' => $totalTokens,
                    'percent' => 100,
                    'message' => sprintf(
                        'Indexed %d %s (%s tokens).',
                        $crawledCount,
                        $crawledCount === 1 ? 'page' : 'pages',
                        number_format($totalTokens),
                    ),
                    'errors' => $result['errors'],
                    'started_at' => $startedAt,
                    'finished_at' => now()->toIso8601String(),
                ],
            ]);

            return [
                'pages_crawled' => $crawledCount,
                'token_count' => $totalTokens,
                'errors' => $result['errors'],
            ];
        } catch (\Throwable $e) {
            $this->updateCrawlProgress($site, 'failed', [
                'stage' => 'failed',
                'pages_crawled' => 0,
                'max_pages' => $maxPages,
                'current_url' => null,
                'token_count' => (int) $site->token_count,
                'percent' => 100,
                'message' => $e->getMessage(),
                'error' => $e->getMessage(),
                'started_at' => $startedAt,
                'finished_at' => now()->toIso8601String(),
            ]);

            throw $e;
        }
    }

    /**
     * Crawl and distill a single URL (same-host or external) into the site's Knowledge Base.
     */
    public function crawlSingleUrl(Site $site, string $url): KnowledgePage
    {
        $normalizedUrl = $this->normalizeUrl($url);
        $this->ssrf->assertSafe($normalizedUrl);

        $existingByInput = KnowledgePage::where('site_id', $site->id)
            ->where('url', $normalizedUrl)
            ->first();

        if (! $existingByInput && ! $this->quotas->canAddPage($site)) {
            $owner = $site->user;
            $limit = $owner ? $this->quotas->maxPagesPerSite($owner) : 15;

            throw new RuntimeException("Plan page limit reached ({$limit} pages max). Upgrade your plan or delete unused pages.");
        }

        $fetched = $this->fetchUrl($normalizedUrl);
        if ($fetched === null) {
            throw new RuntimeException('Could not fetch that URL (non-2xx HTTP status).');
        }

        $finalUrl = $this->normalizeUrl($fetched['url']);
        $existing = $existingByInput ?? KnowledgePage::where('site_id', $site->id)
            ->where('url', $finalUrl)
            ->first();

        if (! $existing && ! $this->quotas->canAddPage($site)) {
            $owner = $site->user;
            $limit = $owner ? $this->quotas->maxPagesPerSite($owner) : 15;

            throw new RuntimeException("Plan page limit reached ({$limit} pages max). Upgrade your plan or delete unused pages.");
        }

        $contentType = strtolower($fetched['content_type']);

        $exclusions = is_array($site->crawl_exclusions) ? $site->crawl_exclusions : [];
        $cssSelectors = is_array($exclusions['css_selectors'] ?? null) ? $exclusions['css_selectors'] : [];

        if (str_contains($contentType, 'text/plain') || str_contains($contentType, 'text/markdown')) {
            $markdown = trim($fetched['body']);
            $title = $this->extractTitleFromMarkdown($markdown, $finalUrl);
            $tokenCount = $this->tokens->estimate($markdown);
        } elseif ($contentType === '' || str_contains($contentType, 'text/html') || str_contains($contentType, 'application/xhtml')) {
            $distilled = $this->distiller->distill($fetched['body'], $finalUrl, $cssSelectors);
            $markdown = $distilled['markdown'];
            $title = $distilled['title'] !== '' ? $distilled['title'] : $finalUrl;
            $tokenCount = $distilled['token_count'];
        } else {
            throw new RuntimeException('Unsupported content type. Only HTML, Markdown, or plain text URLs can be added.');
        }

        if ($markdown === '') {
            throw new RuntimeException('No readable text content could be extracted from that URL.');
        }

        $attributes = [
            'title' => $title,
            'markdown_content' => $markdown,
            'token_count' => $tokenCount,
            'content_hash' => hash('sha256', $markdown),
            'source' => 'url',
            'crawled_at' => now(),
        ];

        if ($existing) {
            $existing->update($attributes);
            $page = $existing->fresh();
        } else {
            $page = KnowledgePage::create(array_merge($attributes, [
                'site_id' => $site->id,
                'url' => $finalUrl,
                'enabled' => true,
            ]));
        }

        $this->recalculateSiteTokenCount($site);

        return $page;
    }

    /**
     * @param  array<string, mixed>  $progress
     */
    protected function updateCrawlProgress(Site $site, string $status, array $progress): void
    {
        $site->update([
            'crawl_status' => $status,
            'crawl_progress' => $progress,
        ]);
    }

    protected function extractTitleFromMarkdown(string $markdown, string $fallback): string
    {
        if (preg_match('/^#\s+(.+)$/m', $markdown, $matches)) {
            $heading = trim($matches[1]);
            if ($heading !== '') {
                return mb_substr($heading, 0, 200);
            }
        }

        return $fallback;
    }

    /**
     * @return array{
     *     site_title: string,
     *     pages_crawled: int,
     *     token_count: int,
     *     pages: list<array{url: string, title: string, markdown: string, token_count: int}>
     * }
     */
    public function crawlForDemo(string $url, int $maxPages = 5): array
    {
        $this->ssrf->assertSafe($url);

        $result = $this->crawlUrls($url, max(1, min($maxPages, 5)));
        $pages = $result['pages'];

        $totalTokens = array_sum(array_column($pages, 'token_count'));
        $siteTitle = $pages[0]['title'] ?? (parse_url($url, PHP_URL_HOST) ?: $url);

        return [
            'site_title' => $siteTitle,
            'pages_crawled' => count($pages),
            'token_count' => $totalTokens,
            'pages' => $pages,
        ];
    }

    public function recalculateSiteTokenCount(Site $site): int
    {
        $pageTokens = (int) $site->knowledgePages()
            ->where('enabled', true)
            ->sum('token_count');

        $snippetTokens = (int) $site->knowledgeSnippets()
            ->where('enabled', true)
            ->sum('token_count');

        $total = $pageTokens + $snippetTokens;

        $site->update(['token_count' => $total]);

        return $total;
    }

    /**
     * Check whether a URL matches any configured glob wildcard exclusion pattern
     * (e.g. `/admin/*`, `/cart/*`, `*.pdf`, `/tag/*`).
     *
     * @param  list<string>  $urlPatterns
     */
    public function isUrlExcluded(string $url, array $urlPatterns): bool
    {
        if ($urlPatterns === []) {
            return false;
        }

        $parts = parse_url($url);
        $path = is_array($parts) && isset($parts['path']) && $parts['path'] !== ''
            ? $parts['path']
            : '/';
        $query = is_array($parts) && isset($parts['query']) && $parts['query'] !== ''
            ? '?'.$parts['query']
            : '';
        $pathWithQuery = $path.$query;

        foreach ($urlPatterns as $rawPattern) {
            if (! is_string($rawPattern)) {
                continue;
            }
            $pattern = trim($rawPattern);
            if ($pattern === '') {
                continue;
            }

            $quoted = preg_quote($pattern, '#');
            $regex = '#^'.str_replace(['\*', '\?'], ['.*', '.'], $quoted).'$#i';

            if (str_contains($pattern, '://')) {
                if (preg_match($regex, $url) === 1) {
                    return true;
                }

                continue;
            }

            if (preg_match($regex, $path) === 1 || preg_match($regex, $pathWithQuery) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  (callable(array<string, mixed>): void)|null  $onProgress
     * @param  list<string>  $urlPatterns
     * @param  list<string>  $cssSelectors
     * @return array{
     *     pages: list<array{url: string, title: string, markdown: string, token_count: int}>,
     *     errors: list<string>
     * }
     */
    protected function crawlUrls(
        string $primaryUrl,
        int $maxPages,
        ?callable $onProgress = null,
        array $urlPatterns = [],
        array $cssSelectors = [],
    ): array {
        $normalizedPrimary = $this->normalizeUrl($primaryUrl);
        $this->ssrf->assertSafe($normalizedPrimary);

        $primaryHost = strtolower((string) parse_url($normalizedPrimary, PHP_URL_HOST));
        $queue = [$normalizedPrimary];
        $queuedSet = [$normalizedPrimary => true];
        $visited = [];
        $pages = [];
        $errors = [];

        if ($onProgress !== null) {
            $onProgress([
                'stage' => 'discovering',
                'pages_crawled' => 0,
                'current_url' => $normalizedPrimary,
                'percent' => 12,
                'message' => 'Discovering sitemap & pages…',
            ]);
        }

        // Discover sitemap.xml URLs on the same host
        foreach ($this->discoverSitemapUrls($normalizedPrimary, $primaryHost, $maxPages * 2) as $sitemapUrl) {
            if ($this->isUrlExcluded($sitemapUrl, $urlPatterns)) {
                continue;
            }
            if (! isset($queuedSet[$sitemapUrl])) {
                $queue[] = $sitemapUrl;
                $queuedSet[$sitemapUrl] = true;
            }
        }

        while ($queue !== [] && count($pages) < $maxPages) {
            $currentUrl = array_shift($queue);

            if (isset($visited[$currentUrl])) {
                continue;
            }
            $visited[$currentUrl] = true;

            if ($this->isUrlExcluded($currentUrl, $urlPatterns)) {
                continue;
            }

            if ($onProgress !== null) {
                $progressPercent = min(85, 18 + (int) round((count($pages) / max(1, $maxPages)) * 65));
                $onProgress([
                    'stage' => 'distilling',
                    'pages_crawled' => count($pages),
                    'current_url' => $currentUrl,
                    'percent' => $progressPercent,
                    'message' => 'Fetching & distilling '.$currentUrl,
                ]);
            }

            try {
                $fetched = $this->fetchUrl($currentUrl);
            } catch (InvalidArgumentException|RuntimeException|ConnectionException $e) {
                $errors[] = sprintf('%s: %s', $currentUrl, $e->getMessage());

                continue;
            }

            if ($fetched === null) {
                continue;
            }

            $finalUrl = $this->normalizeUrl($fetched['url']);
            $finalHost = strtolower((string) parse_url($finalUrl, PHP_URL_HOST));
            if ($finalHost !== $primaryHost) {
                continue;
            }

            $visited[$finalUrl] = true;

            if ($this->isUrlExcluded($finalUrl, $urlPatterns)) {
                continue;
            }

            $contentType = strtolower($fetched['content_type']);
            if ($contentType !== '' && ! str_contains($contentType, 'text/html') && ! str_contains($contentType, 'application/xhtml')) {
                continue;
            }

            $distilled = $this->distiller->distill($fetched['body'], $finalUrl, $cssSelectors);

            if ($distilled['markdown'] !== '') {
                $pages[] = [
                    'url' => $finalUrl,
                    'title' => $distilled['title'] !== '' ? $distilled['title'] : $finalUrl,
                    'markdown' => $distilled['markdown'],
                    'token_count' => $distilled['token_count'],
                ];

                if ($onProgress !== null) {
                    $progressPercent = min(88, 18 + (int) round((count($pages) / max(1, $maxPages)) * 70));
                    $onProgress([
                        'stage' => 'distilling',
                        'pages_crawled' => count($pages),
                        'current_url' => $finalUrl,
                        'page_tokens' => $distilled['token_count'],
                        'percent' => $progressPercent,
                        'message' => sprintf('Distilled %d of up to %d pages…', count($pages), $maxPages),
                    ]);
                }
            }

            if (count($pages) < $maxPages) {
                foreach ($this->extractSameHostLinks($fetched['body'], $finalUrl, $primaryHost) as $link) {
                    if ($this->isUrlExcluded($link, $urlPatterns)) {
                        continue;
                    }
                    if (! isset($visited[$link]) && ! isset($queuedSet[$link])) {
                        $queue[] = $link;
                        $queuedSet[$link] = true;
                    }
                }
            }
        }

        return [
            'pages' => $pages,
            'errors' => $errors,
        ];
    }

    /**
     * Fetch a URL safely with strict SSRF validation on every redirect hop,
     * redirect cap (max 3), and response size cap (max 2 MB).
     *
     * @return array{url: string, status: int, content_type: string, body: string}|null
     */
    public function fetchUrl(string $url): ?array
    {
        $maxRedirects = (int) config('helpkiwi.crawler.max_redirects', 3);
        $maxBytes = (int) config('helpkiwi.crawler.max_response_bytes', 2 * 1024 * 1024);
        $timeout = (int) config('helpkiwi.crawler.timeout', 15);
        $userAgent = (string) config('helpkiwi.crawler.user_agent', 'HelpKiwiBot/1.0');

        $currentUrl = $url;
        $redirects = 0;

        while (true) {
            $this->ssrf->assertSafe($currentUrl);

            $response = Http::withOptions([
                'allow_redirects' => false,
            ])
                ->timeout($timeout)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ])
                ->get($currentUrl);

            $status = $response->status();

            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                if ($redirects >= $maxRedirects) {
                    throw new RuntimeException("Maximum redirects ({$maxRedirects}) exceeded.");
                }

                $location = $response->header('Location');
                if (! is_string($location) || trim($location) === '') {
                    throw new RuntimeException('Redirect response missing Location header.');
                }

                $nextUrl = $this->resolveRelativeUrl(trim($location), $currentUrl);
                if ($nextUrl === null) {
                    throw new RuntimeException('Invalid redirect Location header.');
                }

                $this->ssrf->assertSafe($nextUrl);

                $currentUrl = $nextUrl;
                $redirects++;

                continue;
            }

            if ($status < 200 || $status >= 300) {
                return null;
            }

            $contentLength = $response->header('Content-Length');
            if (is_numeric($contentLength) && (int) $contentLength > $maxBytes) {
                throw new RuntimeException('Response exceeds maximum allowed size.');
            }

            $body = $response->body();
            if (strlen($body) > $maxBytes) {
                throw new RuntimeException('Response body exceeds maximum allowed size.');
            }

            return [
                'url' => $currentUrl,
                'status' => $status,
                'content_type' => (string) $response->header('Content-Type'),
                'body' => $body,
            ];
        }
    }

    /**
     * @return list<string>
     */
    protected function discoverSitemapUrls(string $primaryUrl, string $primaryHost, int $limit): array
    {
        $parts = parse_url($primaryUrl);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return [];
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        $sitemapUrl = $origin.'/sitemap.xml';

        try {
            $fetched = $this->fetchUrl($sitemapUrl);
        } catch (InvalidArgumentException|RuntimeException|ConnectionException) {
            return [];
        }

        if ($fetched === null || trim($fetched['body']) === '') {
            return [];
        }

        $urls = [];
        $previousErrors = libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($fetched['body']);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        if ($xml === false) {
            return [];
        }

        $rootName = strtolower($xml->getName());

        if ($rootName === 'urlset') {
            foreach ($xml->url as $urlEntry) {
                $loc = trim((string) ($urlEntry->loc ?? ''));
                $candidate = $this->filterSameHostCandidate($loc, $primaryHost);
                if ($candidate !== null) {
                    $urls[] = $candidate;
                    if (count($urls) >= $limit) {
                        break;
                    }
                }
            }
        } elseif ($rootName === 'sitemapindex') {
            $childCount = 0;
            foreach ($xml->sitemap as $sitemapEntry) {
                if ($childCount >= 3 || count($urls) >= $limit) {
                    break;
                }
                $loc = trim((string) ($sitemapEntry->loc ?? ''));
                if ($loc === '' || strtolower((string) parse_url($loc, PHP_URL_HOST)) !== $primaryHost) {
                    continue;
                }
                $childCount++;

                try {
                    $childFetched = $this->fetchUrl($loc);
                } catch (InvalidArgumentException|RuntimeException|ConnectionException) {
                    continue;
                }

                if ($childFetched === null) {
                    continue;
                }

                $prev = libxml_use_internal_errors(true);
                $childXml = @simplexml_load_string($childFetched['body']);
                libxml_clear_errors();
                libxml_use_internal_errors($prev);

                if ($childXml !== false && strtolower($childXml->getName()) === 'urlset') {
                    foreach ($childXml->url as $urlEntry) {
                        $childLoc = trim((string) ($urlEntry->loc ?? ''));
                        $candidate = $this->filterSameHostCandidate($childLoc, $primaryHost);
                        if ($candidate !== null) {
                            $urls[] = $candidate;
                            if (count($urls) >= $limit) {
                                break;
                            }
                        }
                    }
                }
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * @return list<string>
     */
    protected function extractSameHostLinks(string $html, string $baseUrl, string $primaryHost): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previousErrors = libxml_use_internal_errors(true);
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $links = [];
        foreach ($dom->getElementsByTagName('a') as $anchor) {
            $href = trim($anchor->getAttribute('href'));
            if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto:|tel:|javascript:|data:)/i', $href)) {
                continue;
            }

            $resolved = $this->resolveRelativeUrl($href, $baseUrl);
            if ($resolved === null) {
                continue;
            }

            $candidate = $this->filterSameHostCandidate($resolved, $primaryHost);
            if ($candidate !== null) {
                $links[] = $candidate;
            }
        }

        return array_values(array_unique($links));
    }

    protected function filterSameHostCandidate(string $url, string $primaryHost): ?string
    {
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host !== $primaryHost) {
            return null;
        }

        $path = strtolower((string) ($parts['path'] ?? '/'));
        foreach (self::SKIP_EXTENSIONS as $ext) {
            if (str_ends_with($path, $ext)) {
                return null;
            }
        }

        return $this->normalizeUrl($url);
    }

    protected function normalizeUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return trim($url);
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

        return "{$scheme}://{$host}{$port}{$path}{$query}";
    }

    protected function resolveRelativeUrl(string $href, string $baseUrl): ?string
    {
        if (preg_match('/^https?:\/\//i', $href)) {
            return $href;
        }

        $base = parse_url($baseUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        $origin = $base['scheme'].'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');

        if (str_starts_with($href, '//')) {
            return $base['scheme'].':'.$href;
        }

        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        $basePath = $base['path'] ?? '/';
        $dir = rtrim(dirname($basePath), '/');

        return $origin.($dir === '' ? '' : $dir).'/'.$href;
    }
}
