<?php

namespace App\Services\Knowledge;

use App\Models\Site;

class KnowledgeContextResolver
{
    public const FULL_CONTEXT_TOKEN_THRESHOLD = 60000;

    public const HYBRID_RAG_TOKEN_THRESHOLD = 250000;

    public function __construct(
        protected FullContextStrategy $full,
        protected SelectiveContextStrategy $selective,
        protected ?KnowledgeContextStrategy $hybridRag = null,
    ) {}

    public function resolve(Site $site): KnowledgeContextStrategy
    {
        $mode = strtolower(trim((string) ($site->context_strategy ?: 'auto')));

        if ($mode === 'full') {
            return $this->full;
        }

        if ($mode === 'selective') {
            return $this->selective;
        }

        if ($mode === 'rag' && $this->hybridRag !== null) {
            return $this->hybridRag;
        }

        // Auto mode: Tier 1 Full Context (<= 60K tokens), Tier 2 Selective Context (> 60K),
        // with clean extension hook for future Tier 3 Hybrid RAG (> 250K when registered).
        $effectiveTokens = $this->effectiveTokenCount($site);

        if ($effectiveTokens <= self::FULL_CONTEXT_TOKEN_THRESHOLD) {
            return $this->full;
        }

        if ($effectiveTokens > self::HYBRID_RAG_TOKEN_THRESHOLD && $this->hybridRag !== null) {
            return $this->hybridRag;
        }

        return $this->selective;
    }

    /**
     * @return array{
     *     markdown: string,
     *     strategy: string,
     *     pages_used: int,
     *     total_pages: int,
     *     candidate_sources: list<array{title: string, url: string}>
     * }
     */
    public function build(Site $site, string $query, ?string $currentPageUrl = null): array
    {
        return $this->resolve($site)->build($site, $query, $currentPageUrl);
    }

    protected function effectiveTokenCount(Site $site): int
    {
        $stored = (int) ($site->token_count ?? 0);
        if ($stored > self::FULL_CONTEXT_TOKEN_THRESHOLD) {
            return $stored;
        }

        $pageTokens = (int) $site->knowledgePages()->where('enabled', true)->sum('token_count');
        $snippetTokens = (int) $site->knowledgeSnippets()->where('enabled', true)->sum('token_count');

        return max($stored, $pageTokens + $snippetTokens);
    }
}
