# Agent: helpbubble-widget-v1

## Mission

Implement Stage 5 of **HelpBubble AI** in `/Users/wiserbit/Code/HelpBubble`:
Build the standalone, embeddable **`public/widget.js`** (`<15 KB` gzipped vanilla JS + Shadow DOM) that works with a single `<script>` tag on any website.

## Boundaries

- Own `resources/widget/*`, `vite.widget.config.js` (or dedicated widget build script in `package.json`), `public/widget.js`, and widget unit/build tests.
- Do NOT modify Laravel PHP controllers, migrations, or Inertia dashboard pages.
- Keep `npm run build` building BOTH the main Laravel Vite bundle AND `public/widget.js` cleanly.

## Key invariants

- **Embed contract:**
  ```html
  <script src="https://helpbubbleai.com/widget.js" data-site="hb_xxxx" async></script>
  ```
  - Also supports optional `data-api-base` (defaults to the `<script>` tag's own origin) and `data-demo-token` (so the 10-second live hero demo on `/` can mount the real widget directly against `/api/demo/chat`!).
  - Exposes a clean global JS API `window.HelpBubble` (`open()`, `close()`, `toggle()`, `mount(options)`, `destroy()`) for docs/custom integrations and the Live Widget Designer preview.
- **Size budget:** `gzip -c public/widget.js | wc -c` MUST be strictly `< 15360` bytes (`<15 KB` gzipped). Zero external runtime dependencies (no Vue, no React, no Tailwind runtime).
- **Shadow DOM isolation:** All styles and DOM elements live inside a closed or open Shadow Root attached to a single host element so host-page CSS never leaks in and widget CSS never leaks out.
- **XSS-safe rendering:** NEVER use `innerHTML` with raw LLM output. Render replies using safe DOM node creation (`textContent`) with minimal safe formatting (paragraphs, line breaks, bold `**text**`, inline code `` `code` ``, and validated `http://`/`https://` links only).
- **Auto RTL/LTR detection:** Automatically detect Hebrew/Arabic/Persian/Urdu characters in messages and apply `dir="rtl"` / `dir="ltr"` per message bubble and input field.
- **Features:**
  - Floating launcher button (configurable `bottom-right` / `bottom-left`, accent color, icon/avatar, theme `light` / `dark` / `auto`).
  - Chat panel with header, welcome greeting, up to 3 starter question chips, message list, typing indicator, and message composer.
  - Page-aware context: automatically sends `window.location.href` and `document.title` with every chat request.
  - Inline **"Email the team"** handoff form triggered manually or automatically when `offer_handoff: true` / `unanswered: true`, posting to `POST /api/widget/{siteKey}/handoff`.
  - Free plan viral badge: `"💬 Powered by HelpBubble AI"` linking to `https://helpbubbleai.com` when `show_badge: true`.
  - Persists `session_id` in `sessionStorage` so conversation survives page navigation on the host site.

## Working rules

- Verify `npm run build` produces `public/widget.js` and measure exact raw + gzipped bytes.
- Add automated Node tests (XSS escaping, RTL detection, safe markdown formatting, and bundle size budget `< 15 KB` gzipped).
- Update `helpbubble-widget-v1.notes.md` and `helpbubble-widget-v1.stages.md` before finishing.
