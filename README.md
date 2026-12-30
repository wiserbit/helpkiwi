# HelpKiwi (`helpkiwi.com`)

**HelpKiwi** is a lightweight, 1-line `<script>` AI support widget for any website (WordPress, Shopify, Wix, Squarespace, Laravel, Vue, React, or plain HTML).

Paste your website URL, let HelpKiwi crawl and distill your pages into clean Markdown, customize your widget appearance, and embed a single standalone `<script>` tag (< 15 KB gzipped, isolated Shadow DOM).

## Core Features

- **1-Line Embed (`public/widget.js`):** Standalone vanilla JS widget (< 15 KB gzipped) rendered in an isolated Shadow DOM with automatic RTL detection, custom accent color/theme, starter questions, pre-chat visitor identity collection, and `window.HelpKiwi` JS API (plus backward-compatible `window.HelpBubble` alias).
- **Zero-Hallucination Knowledge Base:** Sitemap + same-host BFS crawler with SSRF protection, HTML-to-Markdown distillation, page toggling, custom Q&A snippets, and **1-Click Teach** directly from unanswered conversations.
- **Security & Quotas:** `hk_` public site keys (legacy `hb_` keys remain supported), Origin/Referer Allowed Domains whitelist, per-IP rate limiting, and predictable Free / Starter / Pro monthly AI reply quotas with graceful email handoff fallback.
- **Owner & Admin Workspaces:** Laravel + Inertia + Vue 3 + Tailwind dashboard with live widget Designer, Conversations & Leads inbox with visitor telemetry, Activity Log, Appearance & Color Themes, and Admin AI Model/Queue controls.

## Local Development

```bash
# Install dependencies
composer install
npm install

# Configure environment (set LLM_API_KEY in .env)
cp .env.example .env
php artisan key:generate

# Run migrations & seed demo account (demo@helpkiwi.com / password)
php artisan migrate
php artisan db:seed

# Build frontend & standalone widget bundle
npm run build

# Run local server
php artisan serve --port=8098
```

## Testing

```bash
php artisan test
node --test tests/js/widget.test.mjs
```
