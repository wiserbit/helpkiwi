# Agent: 7-helpbubble-modals-crawl-progress-and-kb-sources

## Mission

Implement polished `webintoappv3`-style modals, **Add New Site Modal + Live Crawl Progress Modal**, **Add Specific URL (including external URLs)**, and **File / Markdown Upload (`.md`, `.markdown`, `.txt`)** in `/Users/wiserbit/Code/HelpBubble`.

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpBubble`.
- Do NOT wipe local SQLite data (run `php artisan migrate`, NOT `migrate:fresh`).
- Keep `public/widget.js` `< 15,360` bytes gzipped and all existing tests passing.
- All single-URL crawls MUST still pass `SsrfUrlValidator` and respect `PlanQuotaService` page limits.

## Key invariants

- **Polished `Modal.vue`:** Match `webintoappv3`'s `<dialog>` modal (`closeOnClickOutside`, `after-close`, `maxWidth` up to `3xl`, smooth transitions, crisp dark-mode card + backdrop blur).
- **Live Crawl Progress:**
  - Add `crawl_status` (string default `'idle'`) and `crawl_progress` (json nullable) columns to `sites`, and `source` (string default `'crawl'`) column to `knowledge_pages` (`'crawl' | 'url' | 'upload'`).
  - `SiteCrawlerService::crawlSite()` updates `site.crawl_status = 'running'` at start, updates `site.crawl_progress` (`pages_crawled`, `max_pages`, `current_url`, `token_count`, `percent`, `message`) as pages are crawled, and marks `'completed'` (or `'failed'` with error) on finish.
  - `GET /author/sites/{site}/crawl-status` returns live JSON `{ crawl_status, crawl_progress, token_count, pages_count, last_crawled_at }`.
  - `POST /author/sites/{site}/crawl` supports JSON (`expectsJson()`): runs crawl and returns `{ ok: true, pages_crawled, token_count, crawl_status, crawl_progress }` (while still supporting redirect for non-JSON requests).
  - `POST /author/sites` supports JSON (`expectsJson()`): returns `{ ok: true, site, auto_crawl }` so `CreateSiteModal.vue` can immediately transition to `CrawlProgressModal.vue` when `auto_crawl` is checked!
- **Add Specific URL (same-host or external):**
  - `SiteCrawlerService::crawlSingleUrl(Site $site, string $url)` validates via `SsrfUrlValidator`, enforces `PlanQuotaService::canAddPage($site)` for new pages, fetches & distills that exact URL (without restricting to `site.primary_url` host), upserts `knowledge_pages` (`source = 'url'`), and recalculates `site.token_count`.
  - Route: `POST /author/sites/{site}/pages/url`.
- **File / Markdown Upload:**
  - Route: `POST /author/sites/{site}/pages/upload` accepting `.md`, `.markdown`, `.txt` (max 1024 KB) + optional `title`, enforcing `PlanQuotaService::canAddPage($site)`, saving clean text into `knowledge_pages` (`source = 'upload'`, `url = 'upload://' . ...`), and recalculating `site.token_count`.

## Working rules

- Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
- Update `7-helpbubble-modals-crawl-progress-and-kb-sources.{stages,notes}.md`.
