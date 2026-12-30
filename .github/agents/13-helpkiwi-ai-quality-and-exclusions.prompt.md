# Agent: 13-helpkiwi-ai-quality-and-exclusions — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpKiwi` (after Mission 12 rebrand).
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read `.github/agents/13-helpkiwi-ai-quality-and-exclusions.instructions.md` first.

## Goal

Implement Source Citations, guardrailed Custom AI Instructions, URL/CSS Knowledge Exclusions, and the 3-tier `KnowledgeContextStrategy` engine across backend, Shadow DOM `widget.js`, and Vue dashboard UI.

## Scope

1. **Migration & Models:** Add `crawl_exclusions` (json nullable) & `context_strategy` (string default `'auto'`) to `sites`, and `sources` (json nullable) to `messages`.
2. **3-Tier Knowledge Context Engine (`app/Services/Knowledge/`):**
   - `KnowledgeContextStrategy` interface, `FullContextStrategy`, `SelectiveContextStrategy` (always includes snippets + current `page_url` + top-K keyword/BM25-scored pages within token budget), and `KnowledgeContextResolver`.
3. **Source Citations & Custom Instructions:**
   - Update `LlmProviderService` to use `KnowledgeContextResolver`, inject guardrailed `custom_instructions` (max 600 chars), instruct the model to reference `[SOURCES: 1, 2]` indices from the provided numbered pages, strip the tag from the visible reply, and resolve verified `{ title, url }` citations strictly from the site's enabled `knowledge_pages`.
   - Persist `sources` on `Message` and return `sources` from `POST /api/widget/{siteKey}/chat`.
   - Render clickable source citation pills safely in `resources/widget/{widget,styles}.js` (zero `innerHTML`, validated `http:`/`https:`) and in `ConversationDetailModal.vue`.
4. **Knowledge Exclusions:**
   - Update `SiteCrawlerService` to skip URLs matching `crawl_exclusions.url_patterns` (glob wildcards).
   - Update `HtmlToMarkdownDistiller` to strip DOM elements matching `crawl_exclusions.css_selectors` (`.class`, `#id`, `tag`, `tag.class`, `[attr]`).
   - Add `PATCH /author/sites/{site}/exclusions` (`author.sites.exclusions.update`) with `ActivityLogService` logging.
5. **Dashboard UI (`ComboSelect` + `HelpPopover` `[?]`, full dark mode):**
   - Add **Custom AI Instructions** textarea (600-char counter + `[?]` tooltip) in `Author/Sites/Designer.vue`.
   - Add **Crawler Exclusions & Context Strategy** card/modal in `Author/Sites/Knowledge.vue` (URL patterns textarea, CSS selectors textarea, `ComboSelect` for Context Strategy `Auto` / `Full Context` / `Selective Context`).
6. **Tests & Verification:**
   - Unit tests for `SelectiveContextStrategy` vs `FullContextStrategy`, CSS selector & URL pattern exclusions, and citation tag parsing/stripping.
   - Feature tests for `PATCH /exclusions`, `custom_instructions` validation, and `POST /api/widget/{siteKey}/chat` returning verified `sources`.
   - Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`; update `13-helpkiwi-ai-quality-and-exclusions.{stages,notes}.md`.

## Acceptance checks

1. `php artisan migrate` succeeds without wiping local SQLite data.
2. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
3. `php artisan test` and `node --test tests/js/widget.test.mjs` pass 100%.
