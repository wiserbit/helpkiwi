# Agent: 13-helpkiwi-ai-quality-and-exclusions — notes

## Context

Phase A upgrades for HelpKiwi: verified clickable Source Citations, guardrailed Custom AI Instructions, URL/CSS Knowledge Exclusions, and the 3-tier `KnowledgeContextStrategy` engine (Full Context + Selective BM25/keyword Context + RAG-ready interface).

## Decisions

- Ground source citations strictly against known enabled `knowledge_pages` URLs for that site so the LLM can never emit hallucinated or unsafe links. Uploaded files (`upload://...`) remain in knowledge context without being exposed as clickable external links.
- Keep `SelectiveContextStrategy` zero-dependency (PHP Unicode-aware tokenized BM25 scoring with title 3x & URL path 2x weighting + current-page priority + authoritative Q&A snippets) so medium/large sites work out of the box on both SQLite and MySQL with no vector DB required.
- Wrap `widget_settings.custom_instructions` (max 600 chars) in a dedicated prompt block with an explicit `PRECEDENCE RULE` so owner style preferences can never override strict no-hallucination, `[UNANSWERED]`, or security rules.
- Convert supported CSS exclusion selectors (`.class`, `#id`, `tag`, `tag.class`, `tag#id`, `[attr]`, `[attr="val"]`) to safe `DOMXPath` queries via strict identifier regex validation; malformed/unsafe selectors are ignored without throwing.

## Completed

- Added migration `2026_01_01_000015_add_ai_quality_and_exclusions_columns.php` (`sites.crawl_exclusions`, `sites.context_strategy`, `messages.sources`) and updated `Site` & `Message` models + `config/helpkiwi.php`.
- Implemented `App\Services\Knowledge\{KnowledgeContextStrategy,FullContextStrategy,SelectiveContextStrategy,KnowledgeContextResolver}` with Tier 3 Hybrid RAG extension hook.
- Updated `LlmProviderService` and `WidgetApiController` for `[SOURCES: ...]` parsing/stripping, verified citation persistence, and guardrailed custom instructions.
- Updated `SiteCrawlerService` (URL glob wildcards) & `HtmlToMarkdownDistiller` (CSS selector stripping), and added `PATCH /author/sites/{site}/exclusions` (`author.sites.exclusions.update`) with `ActivityLogService` logging.
- Updated `resources/widget/{widget,styles}.js` (zero `innerHTML`, `isSafeHttpUrl` validation, `public/widget.js` = 9,470 bytes gzipped), `ConversationDetailModal.vue`, `Designer.vue` (600-char custom instructions + `HelpPopover`), and `Knowledge.vue` (Exclusions & `ComboSelect` Context Strategy + `HelpPopover`).
- Added unit & feature tests in `HtmlToMarkdownDistillerTest`, `KnowledgeContextStrategyTest`, and `AiQualityAndExclusionsTest`.
