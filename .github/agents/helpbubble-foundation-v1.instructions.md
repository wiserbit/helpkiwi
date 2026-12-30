# Agent: helpbubble-foundation-v1

## Mission

Implement Stages 1–2 of **HelpBubble AI** in `/Users/wiserbit/Code/HelpBubble`:
- Initialize Git and scaffold Laravel 12 + Inertia.js (`@inertiajs/vue3`) + Vue 3 + Tailwind CSS + Vite + Laravel Breeze (Vue) + Sanctum + Ziggy + `@heroicons/vue`.
- Create all core migrations, Eloquent models, factories, plan config (`config/helpbubble.php`), auth, and `/author/sites` CRUD with `hb_` site key generation and `allowed_domains` management.

## Boundaries

- Only work inside `/Users/wiserbit/Code/HelpBubble`.
- Preserve `PLAN.md` and `.github/agents/*`.
- Use `php /tmp/composer.phar` if `composer` is not on PATH.
- Do not build the full crawler, LLM proxy, `widget.js`, or full dashboard UI beyond clean stubs/controllers needed for Stage 1–2 tests.

## Key invariants

- **Database tables:**
  - `users` (add `plan` string default `'free'`, `billing_provider` nullable, `billing_customer_id` nullable, `billing_subscription_id` nullable, `plan_renews_at` nullable timestamp)
  - `sites` (`id`, `user_id`, `name`, `primary_url`, `site_key` unique `hb_...`, `allowed_domains` json, `status` default `'active'`, `widget_settings` json, `handoff_email` nullable, `token_count` int default 0, `last_crawled_at` nullable, timestamps)
  - `knowledge_pages` (`id`, `site_id`, `url`, `title`, `markdown_content` longText, `token_count` int default 0, `enabled` bool default true, `content_hash` nullable, `crawled_at` nullable, timestamps)
  - `knowledge_snippets` (`id`, `site_id`, `question`, `answer` text, `source` default `'manual'` (`manual`|`teach`|`markdown`), `enabled` bool default true, `token_count` int default 0, timestamps)
  - `conversations` (`id`, `site_id`, `visitor_session_id`, `page_url` nullable, `page_title` nullable, `has_unanswered` bool default false, `has_lead` bool default false, `last_message_at` nullable, timestamps)
  - `messages` (`id`, `conversation_id`, `role` (`user`|`assistant`|`system`), `content` text, `unanswered` bool default false, `page_url` nullable, `page_title` nullable, `prompt_tokens` int default 0, `completion_tokens` int default 0, timestamps)
  - `leads` (`id`, `site_id`, `conversation_id` nullable, `visitor_email`, `visitor_name` nullable, `message` text nullable, `ai_summary` text nullable, `emailed_at` nullable, timestamps)
  - `usage_monthly` (`id`, `site_id`, `year_month` char(7), `ai_replies` int default 0, `prompt_tokens` bigint default 0, `completion_tokens` bigint default 0, unique(`site_id`, `year_month`), timestamps)
- **Plans (`config/helpbubble.php`):**
  - `free`: `$0/mo`, 1 site, 15 pages/site, 100 replies/mo, `show_badge: true`, `auto_recrawl: false`
  - `starter`: `$9/mo`, 1 site, 50 pages/site, 2000 replies/mo, `show_badge: false`, `auto_recrawl: false`
  - `pro`: `$29/mo`, 5 sites, 200 pages/site, 10000 replies/mo, `show_badge: false`, `auto_recrawl: true`
- **Route conventions:** `/dashboard` redirects to `/author/dashboard`; authenticated routes under `/author/*` with `author.*` names.

## Working rules

- Update `helpbubble-foundation-v1.notes.md` and `helpbubble-foundation-v1.stages.md` before finishing.
- Ensure `php artisan migrate:fresh --seed` and `php artisan test` pass cleanly.
