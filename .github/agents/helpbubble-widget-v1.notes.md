# Agent: helpbubble-widget-v1 — notes

## Context

Mission 3 of HelpBubble AI MVP. Runs in parallel with `helpbubble-ai-engine-v1` against the locked Widget API contract defined in `helpbubble-mvp-v1.instructions.md`.

## Decisions

- Build `public/widget.js` as a standalone minified IIFE bundle via `vite.widget.config.js` (`outDir: 'public'`, `emptyOutDir: false`, `copyPublicDir: false`) chained into `npm run build` (`vite build && vite build --config vite.widget.config.js`), with standalone `npm run build:widget`.
- Support production embeds (`data-site="hb_xxxx"`), 10-second live demo mode (`data-demo-token` / `mount({ demoToken })` calling `POST /api/demo/chat`), and zero-network local preview mode (`mount({ preview: true, container })`) for the Owner Dashboard Live Widget Designer.
- Normalize both camelCase and snake_case option keys in `mount()` and `updateSettings()` so Laravel API responses and JS callers work identically.
- Avoid `innerHTML` completely across the entire widget (SVG icons are constructed via `createElementNS`, and all text/markdown is rendered via `renderSafeContent` with `textContent`/`createTextNode` and strict `http:`/`https:` URL validation).

## Verification

- `npm run build`: succeeded, emitting `public/build/*` and `public/widget.js`.
- `public/widget.js` size: **27,949 bytes raw**, **7,857 bytes gzipped** (`< 15,360` bytes budget).
- `node --test tests/js/widget.test.mjs`: **6/6 tests passed** (XSS payloads, RTL/LTR detection for Hebrew/Arabic/Persian/Urdu/English, safe markdown formatting, zero `innerHTML`, and `< 15 KB` gzipped budget).

## Completed

- [x] Implemented `resources/widget/formatter.js` (XSS-safe DOM renderer + `isSafeHttpUrl` + `detectDirection`).
- [x] Implemented `resources/widget/styles.js` (Shadow DOM CSS with `--hb-accent`, light/dark/auto themes, RTL alignment, mobile responsive sheet, inline preview mode, starter chips, typing indicator, handoff form, Free badge).
- [x] Implemented `resources/widget/widget.js` (auto-init, production/demo/preview modes, `sessionStorage` `session_id`, page context, inline handoff form, `"💬 Powered by HelpBubble AI"` badge, `window.HelpBubble` API).
- [x] Added `vite.widget.config.js`, updated `package.json`, and verified tests + size budget.
- Refined panel edges, header, starter questions, and composer in the shared Shadow DOM widget. Verified light and dark previews and checked long and RTL questions at 320px. All 7 widget tests passed; bundle is 12.60 kB gzipped.

