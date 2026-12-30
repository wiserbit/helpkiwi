# Agent: 7-helpbubble-modals-crawl-progress-and-kb-sources — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`.
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read:
- `/Users/wiserbit/Code/HelpBubble/.github/agents/7-helpbubble-modals-crawl-progress-and-kb-sources.instructions.md`
- `/Users/wiserbit/Code/HelpBubble/app/Services/SiteCrawlerService.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/SiteController.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/KnowledgeBaseController.php`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Components/Modal.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Pages/Author/Dashboard.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Pages/Author/Sites/Index.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Pages/Author/Sites/Show.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Pages/Author/Sites/Knowledge.vue`

Reference (read-only) for modal polish:
- `/Users/wiserbit/Code/webintoappv3/resources/js/Components/Modal.vue`
- `/Users/wiserbit/Code/webintoappv3/resources/js/Components/Maker/BuildProgressModal.vue`

CRITICAL: Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite so existing sites & crawled HTMLSpace pages stay intact.

## Goal

Deliver polished `webintoappv3`-style modals for **Add New Site + Auto-Crawl Progress** (reusable on Site Overview `/author/sites/{site}` and Knowledge Base), plus **Add Specific URL (including external URLs)** and **Markdown/Text File Upload** in Knowledge Base.

## Scope

1. **Migration & Models:**
   - Migration adding `crawl_status` (string default `'idle'`) and `crawl_progress` (json nullable) to `sites`, and `source` (string default `'crawl'`) to `knowledge_pages`.
   - Update `Site` (`fillable`, `casts`) and `KnowledgePage` (`fillable`).
2. **Crawler & Knowledge Base Backend:**
   - Update `SiteCrawlerService::crawlSite(Site $site)`: set `crawl_status = 'running'` and initialize `crawl_progress`, update `crawl_progress` (`pages_crawled`, `max_pages`, `current_url`, `token_count`, `percent`, `message`) as pages are fetched/distilled, and set `crawl_status = 'completed'` (or `'failed'` with `error` on exception).
   - Add `SiteCrawlerService::crawlSingleUrl(Site $site, string $url)`: SSRF-validate via `SsrfUrlValidator`, allow external/different-host URLs, check `PlanQuotaService::canAddPage($site)` if URL is new for that site, fetch & distill single page (enforcing redirect & size caps), upsert `knowledge_pages` with `source = 'url'`, recalculate `site.token_count`.
   - Add `Author\KnowledgeBaseController` methods & routes:
     - `GET /author/sites/{site}/crawl-status` (`author.sites.crawl-status`)
     - `POST /author/sites/{site}/pages/url` (`author.sites.pages.store-url`)
     - `POST /author/sites/{site}/pages/upload` (`author.sites.pages.upload`) — validates `.md`, `.markdown`, `.txt` file (`max:1024` KB) + optional `title`, checks `PlanQuotaService::canAddPage($site)`, stores UTF-8 Markdown/text in `knowledge_pages` (`source = 'upload'`, `url = 'upload://' . Str::slug($title) . '-' . Str::lower(Str::random(6))`), recalculates `site.token_count`.
     - Enhance `POST /author/sites/{site}/crawl` to return JSON when `$request->expectsJson()`.
   - Enhance `Author\SiteController::store()` to accept `auto_crawl` boolean and return JSON (`{ ok: true, site, redirect_url, auto_crawl }`) when `$request->expectsJson()` (preserving redirect for standard form posts so existing tests stay green).
3. **Polished Modals (`webintoappv3` style, Light/Dark + `--color-primary` aware):**
   - Upgrade `resources/js/Components/Modal.vue` (`closeOnClickOutside`, `after-close`, `3xl` maxWidth, smooth backdrop blur & crisp dark-mode card).
   - Create `resources/js/Components/Sites/CreateSiteModal.vue`: polished modal with header icon, Site Name, Primary URL, Handoff Email, Allowed Domains, checked-by-default **"Auto-crawl website immediately"** toggle, validation errors, and Cancel / Create Site buttons. When created with `auto_crawl`, smoothly transitions into `CrawlProgressModal`!
   - Create `resources/js/Components/Sites/CrawlProgressModal.vue`: reusable live crawl progress modal (triggered by CreateSiteModal, Site Overview `/author/sites/{site}` **"Crawl / Re-crawl Now"** button, and Knowledge Base **"Crawl / Re-crawl Now"** button). Fires `POST /author/sites/{site}/crawl` while polling `GET /author/sites/{site}/crawl-status` every 700ms, displaying animated progress bar, step checklist (Connecting → Discovering pages → Distilling Markdown → Updating Knowledge Base), current URL, pages crawled, tokens distilled, error state if any, and **"Open Knowledge Base"** / **"Done"** button that refreshes Inertia props.
4. **Dashboard & Knowledge Base UI:**
   - Wire `CreateSiteModal` + `CrawlProgressModal` into `Author/Sites/Index.vue` (replacing the inline create form with a crisp **"Add New Site"** button) and `Author/Dashboard.vue`.
   - Add a **"Crawl / Re-crawl Now"** button opening `CrawlProgressModal` on `Author/Sites/Show.vue` (`/author/sites/{site}`).
   - Upgrade `Author/Sites/Knowledge.vue`:
     - Wire **"Crawl / Re-crawl Now"** to `CrawlProgressModal`.
     - Add **"Add Specific URL"** modal (accepts any `http`/`https` URL including external docs/Notion/GitBook pages).
     - Add **"Upload File (.md / .txt)"** modal with drag-and-drop / file picker + optional title.
     - Show clean `source` badges (`Auto Crawl`, `Specific URL`, `Uploaded File`) on each page row + polished Markdown preview modal using `Modal.vue`.
5. **Tests & Verification:**
   - Add feature tests in `tests/Feature/Author/KnowledgeBaseAndTeachTest.php` (or dedicated test file) covering:
     - JSON site creation with `auto_crawl`
     - `GET /author/sites/{site}/crawl-status`
     - `POST /author/sites/{site}/pages/url` (external URL success, SSRF block, plan page cap enforcement)
     - `POST /author/sites/{site}/pages/upload` (`.md` & `.txt` success, invalid extension rejection, plan page cap enforcement)
   - Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
   - Update `7-helpbubble-modals-crawl-progress-and-kb-sources.{stages,notes}.md`.

## Acceptance checks

1. `php artisan migrate` succeeds cleanly without wiping local SQLite data.
2. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
3. `php artisan test` passes 100%.
