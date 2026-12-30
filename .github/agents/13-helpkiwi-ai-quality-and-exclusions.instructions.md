# Agent: 13-helpkiwi-ai-quality-and-exclusions

## Mission

Implement Phase A AI & Knowledge Engine upgrades in `/Users/wiserbit/Code/HelpKiwi`:
1. **Clickable Source Citations** on AI replies (validated `http(s)` links rendered cleanly in `widget.js` & stored on `messages`).
2. **Custom AI Instructions** (per-site personality instructions up to 600 chars alongside tone selector, safely guardrailed).
3. **Knowledge Exclusions** (URL wildcard patterns in `SiteCrawlerService` + CSS selector stripping in `HtmlToMarkdownDistiller` + Knowledge Base UI).
4. **3-Tier `KnowledgeContextStrategy` Architecture** (clean interface: Tier 1 Full Context `<= 60K` tokens, Tier 2 Selective Context scoring current page + keyword/BM25 relevance for `60K–250K` tokens, Tier 3 RAG-ready hook).

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpKiwi`.
- Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite.
- Keep `public/widget.js` strictly `< 15,360` bytes gzipped and ZERO native `<select>` tags in `resources/js/`.
- Use `HelpPopover.vue` (`[?]`) and `ComboSelect.vue` on all new dashboard inputs.

## Key invariants

- **Schema:**
  - `sites`: add `crawl_exclusions` (`json nullable`, storing `{ url_patterns: string[], css_selectors: string[] }`) and `context_strategy` (`string(24) default 'auto'`, values `'auto'|'full'|'selective'`).
  - `messages`: add `sources` (`json nullable`, array of `{ title: string, url: string }`).
- **Source Citations:**
  - `LlmProviderService` returns `sources: list<array{title: string, url: string}>` matched strictly against the site's actual enabled `knowledge_pages` URLs (so the LLM can NEVER fabricate or hallucinate an external/malicious citation URL!).
  - `POST /api/widget/{siteKey}/chat` includes `sources` in JSON response and saves on `messages.sources`.
  - `widget.js` renders validated `http(s)` source pills below assistant messages using safe DOM nodes (zero `innerHTML`), and `ConversationDetailModal.vue` displays them too.
- **Custom Instructions:**
  - Stored in `site.widget_settings.custom_instructions` (max 600 chars), validated in `SiteController::updateWidgetSettings`, wrapped in `LlmProviderService` with explicit precedence rule: custom style/behavior instructions can NEVER override the strict no-hallucination and security rules.
- **Knowledge Exclusions:**
  - `SiteCrawlerService` skips any URL matching `crawl_exclusions.url_patterns` (supports glob wildcards like `/admin/*`, `/cart/*`, `*.pdf`, `/tag/*`).
  - `HtmlToMarkdownDistiller` strips DOM nodes matching `crawl_exclusions.css_selectors` (supports `.class`, `#id`, `tag`, `tag.class`, `[attr]` via safe DOMXPath conversion) before converting HTML to Markdown.
- **3-Tier Knowledge Context Engine (`App\Services\Knowledge\`):**
  - `KnowledgeContextStrategy` interface (`build(Site $site, string $query, ?string $currentPageUrl = null): array{markdown: string, strategy: string, pages_used: int, total_pages: int, candidate_sources: list<array{title: string, url: string}>}`).
  - `FullContextStrategy` (Tier 1: all enabled snippets + all enabled pages when `site.token_count <= 60000`).
  - `SelectiveContextStrategy` (Tier 2: always includes all enabled Q&A snippets + current `page_url` match + top-K scored pages by tokenized keyword/BM25 relevance up to a 55K token budget).
  - `KnowledgeContextResolver` picks Full vs. Selective automatically (`auto`) or per `site.context_strategy`, with a clean extension point for future Tier 3 Hybrid RAG.

## Working rules

- Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
- Update `13-helpkiwi-ai-quality-and-exclusions.{stages,notes}.md`.
