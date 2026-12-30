# Agent: helpbubble-mvp-v1 — prompt

## Context

`/Users/wiserbit/Code/HelpBubble` contains `PLAN.md` for **HelpBubble AI** (`helpbubbleai.com`). Sibling repos `qrela/qrela.com` and `htmlspace/htmlspace.com` define the house stack: Laravel 12 + Inertia Vue 3 + Tailwind + Breeze + Sanctum + Ziggy + Heroicons, with Blade public pages and `/author/*` Inertia dashboard.

## Goal

Orchestrate four `gemini-4-neon` subagents (`helpbubble-foundation-v1`, `helpbubble-ai-engine-v1`, `helpbubble-widget-v1`, `helpbubble-web-ui-v1`) and verify the full HelpBubble AI MVP end-to-end until ready for first live test.

## Scope

1. Foundation scaffold, DB schema, plans, auth, Site CRUD, and API contracts.
2. SSRF-safe crawler, Markdown distiller, Q&A snippets, OpenAI-compatible LLM chat proxy with prompt caching & Origin/rate-limit/quota enforcement, and email handoff.
3. Standalone `<15 KB` gzipped Shadow DOM `public/widget.js`.
4. Blade SEO public site + 10-second live URL demo + Inertia Vue 3 `/author/*` Owner Dashboard + billing scaffolding + tests + local seed/smoke test.

## Non-goals

- Cloud Build / production deployment (local ready-to-run verification only).
- Real third-party Stripe/PayPal live charges (configuration-driven stubs/webhooks only).

## Constraints

- Strict SSRF, Origin whitelist, rate-limit, quota, and XSS-safe widget invariants.
- No secrets committed to Git.

## Acceptance checks

1. `php artisan test` passes completely.
2. `npm run build` succeeds and `public/widget.js` is `<15 KB` gzipped.
3. Local server smoke test passes across public routes, widget script, API endpoints, and seeded `/author/dashboard`.

## Deliverables

1. Complete working Laravel 12 + Vue 3 + Shadow DOM widget project in `/Users/wiserbit/Code/HelpBubble`.
2. Updated `.github/agents/helpbubble-*.{instructions,stages,notes,prompt}.md` files with verified evidence.

## Evidence to record

- Commands run, test pass counts, `public/widget.js` gzipped byte size, and live HTTP smoke test results.
