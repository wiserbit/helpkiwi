# Agent: helpbubble-widget-v1 — stages

## Current stage

- [x] Stage 5A — Create standalone vanilla JS widget source (`resources/widget/`) with Shadow DOM, themes, RTL detection, and XSS-safe formatter
- [x] Stage 5B — Wire `GET /config`, `POST /chat`, `POST /handoff`, `data-demo-token` mode, and `window.HelpBubble` JS API
- [x] Stage 5C — Configure `vite.widget.config.js` + `package.json` `build` script to emit `public/widget.js` (`<15 KB` gzipped)
- [x] Stage 5D — Add automated Node tests for XSS safety, RTL detection, safe formatting, and `<15 KB` gzipped size budget

## Acceptance checks

- [x] `npm run build` succeeds and generates both `public/build/*` and `public/widget.js`
- [x] `gzip -c public/widget.js | wc -c` is `7857` bytes (`< 15360` bytes; raw `27949` bytes)
- [x] Widget unit tests pass (`node --test tests/js/widget.test.mjs` — 6/6 passing)

- [x] Polish the shared widget in light and dark mode, rebuild the embed, and verify narrow-screen layout.

## Next

- [x] Mission 3 (`helpbubble-widget-v1`) complete; ready for integration with Mission 4 (`helpbubble-web-ui-v1`)

