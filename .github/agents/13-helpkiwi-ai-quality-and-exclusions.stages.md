# Agent: 13-helpkiwi-ai-quality-and-exclusions — stages

## Current stage

- [x] Stage 13A — Migration (`sites.crawl_exclusions`, `sites.context_strategy`, `messages.sources`) + model casts/fillables
- [x] Stage 13B — Implement `KnowledgeContextStrategy` (`FullContextStrategy`, `SelectiveContextStrategy`, `KnowledgeContextResolver`) and integrate into `LlmProviderService` with verified Source Citations + guardrailed `custom_instructions`
- [x] Stage 13C — Implement URL wildcard exclusions in `SiteCrawlerService` & CSS selector stripping in `HtmlToMarkdownDistiller` + endpoint `PATCH /author/sites/{site}/exclusions`
- [x] Stage 13D — Render clickable Source Citation pills in `widget.js` & `ConversationDetailModal.vue`; add `custom_instructions` UI in `Designer.vue` and Exclusions + Context Strategy UI in `Knowledge.vue` (using `HelpPopover` & `ComboSelect`)
- [x] Stage 13E — Unit & feature tests for citations, custom instructions, exclusions, and Full vs. Selective context strategy; run build & test suites

## Acceptance checks

- [x] `php artisan migrate` succeeds without wiping local SQLite data
- [x] `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped
- [x] `php artisan test` and `node --test tests/js/widget.test.mjs` pass 100%

## Next

- [x] Mission 13 complete — ready for next phase
