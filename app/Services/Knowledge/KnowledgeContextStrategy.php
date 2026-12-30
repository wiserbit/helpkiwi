<?php

namespace App\Services\Knowledge;

use App\Models\Site;

interface KnowledgeContextStrategy
{
    /**
     * Build the grounded knowledge context for a site query.
     *
     * @return array{
     *     markdown: string,
     *     strategy: string,
     *     pages_used: int,
     *     total_pages: int,
     *     candidate_sources: list<array{title: string, url: string}>
     * }
     */
    public function build(Site $site, string $query, ?string $currentPageUrl = null): array;
}
