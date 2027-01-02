export function getWidgetStyles() {
    return `
:host {
  all: initial;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Helvetica Neue", Arial, sans-serif;
  font-size: 14px;
  line-height: 1.45;
  color: var(--hb-text);
  box-sizing: border-box;
  --hb-accent: #2563eb;
  --hb-accent-fg: #ffffff;
  --hb-bg: #ffffff;
  --hb-surface: #f8fafc;
  --hb-surface-hover: #f1f5f9;
  --hb-border: #e2e8f0;
  --hb-text: #0f172a;
  --hb-text-muted: #64748b;
  --hb-bot-bg: #f1f5f9;
  --hb-bot-text: #0f172a;
  --hb-code-bg: rgba(15, 23, 42, 0.08);
  --hb-shadow: 0 16px 44px rgba(15, 23, 42, 0.14), 0 2px 8px rgba(15, 23, 42, 0.09);
  --hb-launcher-shadow: 0 6px 18px rgba(15, 23, 42, 0.18);
}

*, *::before, *::after {
  box-sizing: border-box;
}

.hb-root[data-theme="dark"] {
  --hb-bg: #0f172a;
  --hb-surface: #1e293b;
  --hb-surface-hover: #334155;
  --hb-border: #334155;
  --hb-text: #f8fafc;
  --hb-text-muted: #94a3b8;
  --hb-bot-bg: #1e293b;
  --hb-bot-text: #f1f5f9;
  --hb-code-bg: rgba(248, 250, 252, 0.12);
  --hb-shadow: 0 16px 44px rgba(0, 0, 0, 0.22), 0 2px 8px rgba(0, 0, 0, 0.12);
}

@media (prefers-color-scheme: dark) {
  .hb-root[data-theme="auto"] {
    --hb-bg: #0f172a;
    --hb-surface: #1e293b;
    --hb-surface-hover: #334155;
    --hb-border: #334155;
    --hb-text: #f8fafc;
    --hb-text-muted: #94a3b8;
    --hb-bot-bg: #1e293b;
    --hb-bot-text: #f1f5f9;
    --hb-code-bg: rgba(248, 250, 252, 0.12);
    --hb-shadow: 0 16px 44px rgba(0, 0, 0, 0.22), 0 2px 8px rgba(0, 0, 0, 0.12);
  }
}

.hb-root {
  position: fixed;
  pointer-events: none;
  bottom: 20px;
  z-index: 2147483000;
  display: flex;
  flex-direction: column;
  gap: 12px;
  color: var(--hb-text);
  font-family: inherit;
}

.hb-root.hb-pos-right {
  right: 20px;
  align-items: flex-end;
}

.hb-root.hb-pos-left {
  left: 20px;
  align-items: flex-start;
}

.hb-root.hb-inline {
  position: relative;
  bottom: auto;
  right: auto;
  left: auto;
  z-index: 1;
}

.hb-launcher {
  position: relative;
  pointer-events: auto;
  width: 56px;
  height: 56px;
  border-radius: 9999px;
  border: none;
  background: var(--hb-accent);
  color: var(--hb-accent-fg);
  box-shadow: var(--hb-launcher-shadow);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
}

.hb-launcher[aria-expanded="false"]::after {
  content: "\\2726  AI";
  position: absolute;
  top: -6px;
  left: -10px;
  padding: 0 6px;
  border: 1px solid color-mix(in srgb, var(--hb-text) 12%, transparent);
  border-radius: 12px;
  background: var(--hb-surface-hover);
  background: color-mix(in srgb, var(--hb-surface-hover) 90%, transparent);
  color: var(--hb-text-muted);
  color: color-mix(in srgb, var(--hb-text-muted) 75%, var(--hb-text));
  box-shadow: 0 2px 5px rgba(15, 23, 42, 0.09);
  font: 700 11px/16px system-ui, sans-serif;
  white-space: nowrap;
  direction: ltr;
  pointer-events: none;
  transition: background-color 0.2s, color 0.2s, border-color 0.2s;
}

@media (hover: hover) {
  .hb-launcher:hover::after {
    background: var(--hb-text);
    color: var(--hb-bg);
    border-color: var(--hb-bg);
  }
}

.hb-pos-left .hb-launcher::after {
  left: auto;
  right: -10px;
}

.hb-launcher:hover {
  transform: translateY(-2px) scale(1.04);
}

.hb-launcher:active {
  transform: scale(0.96);
}

.hb-launcher:focus-visible,
.hb-icon-btn:focus-visible,
.hb-send-btn:focus-visible,
.hb-chip:focus-visible,
.hb-handoff-btn:focus-visible,
.hb-btn:focus-visible {
  outline: 2px solid var(--hb-accent);
  outline-offset: 2px;
}

.hb-launcher img {
  border-radius: inherit;
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.hb-panel {
  width: 376px;
  max-width: calc(100vw - 32px);
  height: 560px;
  max-height: calc(100vh - 108px);
  background: linear-gradient(transparent 24px, var(--hb-bg) 24px);
  border-radius: 20px;
  box-shadow: var(--hb-shadow);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  opacity: 0;
  transform: translateY(14px) scale(0.97);
  pointer-events: none;
  visibility: hidden;
  transition: opacity 0.2s ease, transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.2s;
}

.hb-panel.hb-open {
  opacity: 1;
  transform: translateY(0) scale(1);
  pointer-events: auto;
  visibility: visible;
}

.hb-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 16px 14px 16px 18px;
  background: linear-gradient(115deg, rgba(255,255,255,0.06), rgba(0,0,0,0.09)), var(--hb-accent);
  color: var(--hb-accent-fg);
  flex-shrink: 0;
}

.hb-header-info {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.hb-avatar {
  width: 38px;
  height: 38px;
  border-radius: 9999px;
  background: rgba(255, 255, 255, 0.16);
  box-shadow: inset 0 0 0 1px rgba(255,255,255,0.22);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
}

.hb-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.hb-title-wrap {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.hb-title {
  font-weight: 600;
  font-size: 15px;
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.hb-subtitle {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  line-height: 1.2;
  opacity: 0.88;
}

.hb-ai-dot {
  width: 6px;
  height: 6px;
  border-radius: 9999px;
  background: currentColor;
  opacity: 0.85;
  flex-shrink: 0;
}

.hb-header-actions {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}

.hb-icon-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: inherit;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  transition: background 0.15s ease;
}

.hb-icon-btn:focus-visible {
  outline-color: currentColor;
}

.hb-icon-btn:hover {
  background: rgba(255, 255, 255, 0.18);
}

.hb-messages {
  flex: 1;
  overflow-y: auto;
  padding: 18px 16px 12px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  background: var(--hb-bg);
}

.hb-msg-row {
  display: flex;
  flex-direction: column;
  max-width: 86%;
}

.hb-msg-row.hb-user {
  align-self: flex-end;
  align-items: flex-end;
}

.hb-msg-row.hb-bot {
  align-self: flex-start;
  align-items: flex-start;
}

.hb-bubble {
  padding: 12px 15px;
  border-radius: 16px;
  word-wrap: break-word;
  overflow-wrap: anywhere;
  font-size: 14px;
  line-height: 1.5;
}

.hb-bubble[dir="rtl"] {
  text-align: right;
}

.hb-bubble[dir="ltr"] {
  text-align: left;
}

.hb-msg-row.hb-user .hb-bubble {
  background: var(--hb-accent);
  color: var(--hb-accent-fg);
  border-bottom-right-radius: 4px;
}

.hb-msg-row.hb-bot .hb-bubble {
  background: var(--hb-bot-bg);
  color: var(--hb-bot-text);
  border-bottom-left-radius: 4px;
}

.hb-bubble p {
  margin: 0 0 6px 0;
}

.hb-bubble p:last-child {
  margin-bottom: 0;
}

.hb-bubble code {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 12.5px;
  background: var(--hb-code-bg);
  padding: 1px 5px;
  border-radius: 4px;
}

.hb-bubble pre {
  margin: 6px 0;
  padding: 8px 10px;
  border-radius: 8px;
  background: var(--hb-code-bg);
  overflow-x: auto;
}

.hb-bubble pre code {
  background: transparent;
  padding: 0;
  font-size: 12px;
}

.hb-bubble .hb-md-h {
  margin: 6px 0 3px;
  font-weight: 700;
  line-height: 1.3;
}

.hb-bubble h3.hb-md-h { font-size: 14px; }
.hb-bubble h4.hb-md-h { font-size: 13.5px; }
.hb-bubble .hb-md-h:first-child { margin-top: 0; }

.hb-bubble .hb-md-list {
  margin: 4px 0 6px;
  padding-inline-start: 18px;
}

.hb-bubble ul.hb-md-list { list-style-type: disc; }
.hb-bubble ol.hb-md-list { list-style-type: decimal; }
.hb-bubble .hb-md-list li { margin: 2px 0; }
.hb-bubble .hb-md-list:last-child { margin-bottom: 0; }

.hb-bubble a {
  color: inherit;
  text-decoration: underline;
  text-underline-offset: 2px;
}

.hb-msg-row.hb-bot .hb-bubble a {
  color: var(--hb-accent);
}

.hb-sources {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-top: 6px;
}

.hb-source-pill {
  display: inline-flex;
  align-items: center;
  max-width: 240px;
  padding: 3px 9px;
  border-radius: 9999px;
  border: 1px solid var(--hb-border);
  background: var(--hb-surface);
  color: var(--hb-text-muted);
  font-size: 11.5px;
  font-weight: 500;
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  transition: border-color 0.15s ease, color 0.15s ease, background 0.15s ease;
}

.hb-source-pill:hover {
  border-color: var(--hb-accent);
  color: var(--hb-accent);
  background: var(--hb-surface-hover);
}

.hb-rate {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-top: 5px;
}

.hb-rate-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  padding: 0;
  border-radius: 6px;
  border: 1px solid transparent;
  background: transparent;
  color: var(--hb-text-muted);
  cursor: pointer;
  transition: color 0.15s ease, background 0.15s ease, border-color 0.15s ease;
}

.hb-rate-btn:hover {
  color: var(--hb-text);
  background: var(--hb-surface-hover);
}

.hb-rate-btn.hb-rate-active {
  color: var(--hb-accent);
  background: var(--hb-surface);
  border-color: var(--hb-accent);
}

.hb-bh-status {
  display: flex;
  align-items: flex-start;
  gap: 7px;
  padding: 7px 9px;
  border-radius: 8px;
  border: 1px solid var(--hb-border);
  background: var(--hb-bg);
  font-size: 12px;
  line-height: 1.4;
  color: var(--hb-text);
}

.hb-bh-dot {
  width: 7px;
  height: 7px;
  border-radius: 9999px;
  margin-top: 5px;
  flex-shrink: 0;
  background: #94a3b8;
}

.hb-bh-online .hb-bh-dot {
  background: #10b981;
}

.hb-bh-offline .hb-bh-dot {
  background: #f59e0b;
}

.hb-starters {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
}

.hb-chip {
  display: flex;
  align-items: center;
  gap: 10px;
  max-width: 100%;
  text-align: start;
  overflow-wrap: anywhere;
  border: 1px solid var(--hb-border);
  background: var(--hb-bg);
  color: var(--hb-text);
  border-radius: 12px;
  padding: 9px 12px;
  font-size: 13px;
  font-weight: 500;
  line-height: 1.3;
  cursor: pointer;
  font-family: inherit;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.hb-chip::after {
  content: "";
  width: 6px;
  height: 6px;
  flex: none;
  border-block-start: 1.5px solid var(--hb-accent);
  border-inline-end: 1.5px solid var(--hb-accent);
  transform: rotate(45deg);
}

.hb-chip[dir="rtl"]::after {
  transform: rotate(-45deg);
}

.hb-chip:hover {
  background: var(--hb-surface-hover);
  border-color: var(--hb-accent);
}

.hb-typing {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 11px 14px;
  border-radius: 14px;
  border-bottom-left-radius: 4px;
  background: var(--hb-bot-bg);
  align-self: flex-start;
}

.hb-dot {
  width: 6px;
  height: 6px;
  border-radius: 9999px;
  background: var(--hb-text-muted);
  animation: hb-bounce 1.2s infinite ease-in-out;
}

.hb-dot:nth-child(2) { animation-delay: 0.18s; }
.hb-dot:nth-child(3) { animation-delay: 0.36s; }

@keyframes hb-bounce {
  0%, 80%, 100% { transform: scale(0.75); opacity: 0.45; }
  40% { transform: scale(1.1); opacity: 1; }
}

.hb-handoff-prompt {
  margin-top: 6px;
}

.hb-handoff-btn {
  border: 1px solid var(--hb-border);
  background: var(--hb-bg);
  color: var(--hb-accent);
  border-radius: 8px;
  padding: 6px 11px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  font-family: inherit;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.hb-handoff-btn:hover {
  background: var(--hb-surface);
  border-color: var(--hb-accent);
}

.hb-handoff {
  background: var(--hb-surface);
  border: 1px solid var(--hb-border);
  border-radius: 12px;
  padding: 12px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.hb-handoff-title {
  font-weight: 600;
  font-size: 13.5px;
  color: var(--hb-text);
}

.hb-field {
  width: 100%;
  border: 1px solid var(--hb-border);
  background: var(--hb-bg);
  color: var(--hb-text);
  border-radius: 8px;
  padding: 8px 10px;
  font-size: 13px;
  font-family: inherit;
}

.hb-field:focus {
  outline: none;
  border-color: var(--hb-accent);
}

.hb-handoff-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
}

.hb-btn {
  border-radius: 8px;
  padding: 7px 12px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  font-family: inherit;
  border: 1px solid var(--hb-border);
  background: var(--hb-bg);
  color: var(--hb-text);
}

.hb-btn-primary {
  background: var(--hb-accent);
  border-color: var(--hb-accent);
  color: var(--hb-accent-fg);
}

.hb-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.hb-status {
  font-size: 12px;
  color: var(--hb-text-muted);
}

.hb-prechat {
  flex: 1;
  overflow-y: auto;
  padding: 20px 18px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  background: var(--hb-bg);
}

.hb-prechat-card {
  background: var(--hb-surface);
  border: 1px solid var(--hb-border);
  border-radius: 14px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.hb-prechat-intro {
  margin: 0;
  font-size: 13.5px;
  font-weight: 500;
  color: var(--hb-text);
  line-height: 1.45;
}

.hb-prechat-label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: var(--hb-text-muted);
  margin-bottom: 4px;
}

.hb-prechat-req {
  color: #e11d48;
  margin-left: 2px;
}

.hb-prechat-error {
  font-size: 12px;
  color: #e11d48;
  margin: 0;
}

.hb-prechat-actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 4px;
}

.hb-prechat-actions .hb-btn {
  width: 100%;
  padding: 9px 12px;
  font-size: 13px;
}

.hb-composer {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  margin: 4px 14px 14px;
  padding: 6px;
  border: 1px solid var(--hb-border);
  border-radius: 16px;
  background: var(--hb-surface);
  flex-shrink: 0;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.hb-composer:focus-within {
  border-color: var(--hb-accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--hb-accent) 12%, transparent);
}

.hb-input {
  flex: 1;
  min-width: 0;
  border: none;
  background: transparent;
  color: var(--hb-text);
  padding: 9px 8px;
  font-size: 14px;
  font-family: inherit;
  resize: none;
  max-height: 96px;
  min-height: 38px;
  line-height: 1.4;
}

.hb-input:focus {
  outline: none;
}

.hb-input::placeholder {
  color: var(--hb-text-muted);
  opacity: 1;
}

.hb-send-btn {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  border: none;
  background: var(--hb-accent);
  color: var(--hb-accent-fg);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0;
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.hb-send-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.hb-csat {
  margin-top: 8px;
  padding: 12px;
  border-radius: 12px;
  border: 1px solid var(--hb-border);
  background: var(--hb-surface);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.hb-csat-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--hb-text);
  text-align: center;
}

.hb-csat-stars {
  display: flex;
  justify-content: center;
  gap: 4px;
}

.hb-star-btn {
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 24px;
  line-height: 1;
  padding: 2px 3px;
  color: var(--hb-border);
  transition: color 0.12s ease, transform 0.12s ease;
}

.hb-star-btn.hb-star-active,
.hb-star-btn:hover {
  color: #f59e0b;
  transform: scale(1.1);
}


.hb-badge {
  text-align: center;
  padding: 0 10px 10px;
  font-size: 11.5px;
  color: var(--hb-text-muted);
  background: var(--hb-bg);
  flex-shrink: 0;
}

.hb-badge a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  color: var(--hb-text-muted);
  text-decoration: none;
  font-weight: 500;
  transition: opacity 0.15s ease;
}

.hb-badge a:hover {
  opacity: 0.9;
  text-decoration: none;
}

.hb-badge-logo {
  flex-shrink: 0;
  display: block;
}

.hb-badge-brand {
  font-weight: 700;
  color: var(--hb-text);
  letter-spacing: -0.01em;
}

.hb-badge-kiwi {
  color: #6dbb1a;
}

.hb-root.hb-theme-dark .hb-badge-kiwi {
  color: #9be02d;
}

@media (prefers-color-scheme: dark) {
  .hb-root.hb-theme-auto .hb-badge-kiwi {
    color: #9be02d;
  }
}

.hb-hidden {
  display: none !important;
}

@media (max-width: 480px) {
  .hb-root:not(.hb-inline) {
    right: 12px;
    left: 12px;
    bottom: 12px;
  }
  .hb-root:not(.hb-inline) .hb-panel {
    width: 100%;
    max-width: 100%;
    height: min(78vh, 560px);
    max-height: calc(100vh - 88px);
  }
}
`;
}
