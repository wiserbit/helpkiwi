# Agent: helpbubble-widget-v1 — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`. Mission 1 (`helpbubble-foundation-v1`) has scaffolded Laravel 12 + Vite + Vue 3 + Tailwind.
Read `.github/agents/helpbubble-widget-v1.instructions.md` and `.github/agents/helpbubble-mvp-v1.instructions.md` first.
You are running in parallel with `helpbubble-ai-engine-v1` — do NOT modify PHP backend files.

## Goal

Build the standalone, embeddable Shadow DOM widget (`public/widget.js`, strictly `<15 KB` gzipped) with full theme/branding customization, auto-RTL, strict XSS-safe rendering, starter chips, Free-plan badge, inline email handoff form, `data-demo-token` support, and `window.HelpBubble` JS API.

## Scope

1. Create `resources/widget/` modular vanilla JS source (`formatter.js`, `styles.js`, `widget.js`).
2. Add `vite.widget.config.js` outputting an IIFE bundle to `public/widget.js` (without wiping `public/build/`!).
3. Update `package.json` so `npm run build:widget` builds `public/widget.js` and `npm run build` runs both `vite build` and `vite build --config vite.widget.config.js`.
4. Implement strict XSS-safe DOM rendering (never inject raw HTML from LLM replies; validate link protocols `http:`/`https:` only).
5. Implement automatic RTL/LTR direction detection (Hebrew, Arabic, Persian, Urdu) per message and input.
6. Implement `window.HelpBubble` (`open`, `close`, `toggle`, `mount`, `updateSettings`, `destroy`) so both the homepage 10-second live demo and Owner Dashboard Widget Designer can mount/preview the real widget live.
7. Write Node tests in `tests/js/widget.test.mjs` verifying XSS protection (e.g. `<script>`, `<img onerror>`, `javascript:` links), RTL detection, safe markdown formatting, and `public/widget.js` gzipped size `< 15360` bytes.
8. Update `helpbubble-widget-v1.stages.md` and `helpbubble-widget-v1.notes.md`.

## Non-goals

- Do NOT modify PHP files, migrations, or Vue dashboard pages.

## Acceptance checks

1. `npm run build` succeeds and produces both `public/build/*` and `public/widget.js`.
2. `gzip -c public/widget.js | wc -c` is `< 15360` bytes.
3. `node --test tests/js/widget.test.mjs` passes 100%.

## Deliverables

1. `resources/widget/*`, `vite.widget.config.js`, `public/widget.js`, `tests/js/widget.test.mjs`.
2. Updated `helpbubble-widget-v1.stages.md` and `helpbubble-widget-v1.notes.md`.
