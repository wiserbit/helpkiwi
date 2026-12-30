# Agent: 12-helpkiwi-rebrand-and-directory — notes

## Context

Full rebrand from **HelpBubble AI** (`helpbubbleai.com`, `/Users/wiserbit/Code/HelpBubble`) to **HelpKiwi** (`helpkiwi.com`, `/Users/wiserbit/Code/HelpKiwi`) before implementing Phase A–C product upgrades and preparing for GitHub repo push.

## Decisions

- Keep `window.HelpBubble` as a thin alias to `window.HelpKiwi` and keep existing `hb_` site keys functional alongside new `hk_` keys so zero existing embeds or local HTMLSpace tests break.
- Update local SQLite `demo@helpbubbleai.com` -> `demo@helpkiwi.com` in-place via tinker/migration rather than wiping the heavy-load dataset.

## Verification (2026-12-28)

- `npm run build`: succeeded; `public/widget.js` = `34,216` bytes raw / `9,203` bytes gzipped (`< 15,360` bytes).
- `php artisan config:clear`: succeeded.
- `node --test tests/js/widget.test.mjs`: 6 passed, 0 failed.
- `php artisan test`: 122 passed (1,015 assertions), 0 failed.
- Native `<select>` check in `resources/js/`: 0 matches.
- Local SQLite verified intact: 1 user (`demo@helpkiwi.com`, `is_admin=1`, `plan=pro`), 14 sites (Site 1 renamed to `HelpKiwi Demo`, `https://helpkiwi.com`, allowed domains `["helpkiwi.com","localhost","127.0.0.1"]`, existing `hb_` site key preserved), 3,364 conversations.

## TODO

- [x] Execute Stages 12A–12E.
