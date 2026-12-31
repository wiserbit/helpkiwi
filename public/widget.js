(function(){"use strict";const z=/[\u0590-\u05FF\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/,I=new RegExp("`([^`\\n]+)`|\\*\\*([^*\\n]+)\\*\\*|(?<!\\*)\\*([^*\\n]+)\\*(?!\\*)|\\[([^\\]\\n]+)\\]\\(([^)\\s]+)\\)|(https?:\\/\\/[^\\s<>()]+)","g"),M=/[.,!?;:]+$/,T=/^(#{1,4})\s+(.+)$/,C=/^\s*[-*•]\s+(.+)$/,k=/^\s*\d+[.)]\s+(.+)$/,S=/^```/;function x(h){return typeof h!="string"||h.length===0?"ltr":z.test(h)?"rtl":"ltr"}function _(h){if(typeof h!="string")return null;const e=h.trim();if(!e||/[\u0000-\u001F\u007F]/.test(e))return null;try{const t=new URL(e);return t.protocol==="http:"||t.protocol==="https:"?t.href:null}catch{return null}}function H(h,e,t,s){const i=e.createElement("a");i.setAttribute("href",t),i.setAttribute("target","_blank"),i.setAttribute("rel","noopener noreferrer"),i.textContent=s,h.appendChild(i)}function N(h,e,t){I.lastIndex=0;let s=0,i;for(;(i=I.exec(h))!==null;){i.index>s&&e.appendChild(t.createTextNode(h.slice(s,i.index)));const[,n,c,o,d,l,p]=i;if(n!==void 0){const a=t.createElement("code");a.textContent=n,e.appendChild(a)}else if(c!==void 0){const a=t.createElement("strong");a.textContent=c,e.appendChild(a)}else if(o!==void 0){const a=t.createElement("em");a.textContent=o,e.appendChild(a)}else if(d!==void 0&&l!==void 0){const a=_(l);a?H(e,t,a,d):e.appendChild(t.createTextNode(d))}else if(p!==void 0){const a=p.match(M),r=a?a[0]:"",b=r?p.slice(0,-r.length):p,u=_(b);u?H(e,t,u,b):e.appendChild(t.createTextNode(b)),r&&e.appendChild(t.createTextNode(r))}s=I.lastIndex}s<h.length&&e.appendChild(t.createTextNode(h.slice(s)))}function O(h,e=typeof document<"u"?document:null){if(!e)throw new Error("A DOM Document instance is required.");const t=e.createDocumentFragment();if(h==null)return t;const s=String(h).replace(/\r\n?/g,`
`).trim();if(!s)return t;const i=s.split(`
`);let n=0;for(;n<i.length;){const c=i[n];if(!c.trim()){n++;continue}if(S.test(c.trim())){n++;const p=[];for(;n<i.length&&!S.test(i[n].trim());)p.push(i[n]),n++;n<i.length&&n++;const a=e.createElement("pre"),r=e.createElement("code");r.textContent=p.join(`
`),a.appendChild(r),t.appendChild(a);continue}const o=c.trim().match(T);if(o){const p=o[1].length<=2?"h3":"h4",a=e.createElement(p);a.className="hb-md-h",N(o[2].trim(),a,e),t.appendChild(a),n++;continue}if(C.test(c)){const p=e.createElement("ul");for(p.className="hb-md-list";n<i.length&&C.test(i[n]);){const a=i[n].match(C),r=e.createElement("li");N(a[1],r,e),p.appendChild(r),n++}t.appendChild(p);continue}if(k.test(c)){const p=e.createElement("ol");for(p.className="hb-md-list";n<i.length&&k.test(i[n]);){const a=i[n].match(k),r=e.createElement("li");N(a[1],r,e),p.appendChild(r),n++}t.appendChild(p);continue}const d=e.createElement("p");let l=0;for(;n<i.length&&i[n].trim()!==""&&!S.test(i[n].trim())&&!T.test(i[n].trim())&&!C.test(i[n])&&!k.test(i[n]);)l>0&&d.appendChild(e.createElement("br")),N(i[n],d,e),l++,n++;t.appendChild(d)}return t}function R(){return`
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
  --hb-shadow: 0 18px 45px rgba(15, 23, 42, 0.18), 0 4px 12px rgba(15, 23, 42, 0.08);
  --hb-launcher-shadow: 0 10px 24px rgba(15, 23, 42, 0.22);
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
  --hb-shadow: 0 20px 50px rgba(0, 0, 0, 0.45), 0 4px 14px rgba(0, 0, 0, 0.3);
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
    --hb-shadow: 0 20px 50px rgba(0, 0, 0, 0.45), 0 4px 14px rgba(0, 0, 0, 0.3);
  }
}

.hb-root {
  position: fixed;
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
  overflow: hidden;
  transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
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
  background: var(--hb-bg);
  border: 1px solid var(--hb-border);
  border-radius: 16px;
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
  padding: 14px 16px;
  background: var(--hb-accent);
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
  width: 32px;
  height: 32px;
  border-radius: 9999px;
  background: rgba(255, 255, 255, 0.2);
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
  gap: 1px;
}

.hb-title {
  font-weight: 600;
  font-size: 14.5px;
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.hb-subtitle {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 11px;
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

.hb-icon-btn:hover {
  background: rgba(255, 255, 255, 0.18);
}

.hb-messages {
  flex: 1;
  overflow-y: auto;
  padding: 14px 14px 10px;
  display: flex;
  flex-direction: column;
  gap: 10px;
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
  padding: 10px 13px;
  border-radius: 14px;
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
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 2px;
}

.hb-chip {
  border: 1px solid var(--hb-border);
  background: var(--hb-surface);
  color: var(--hb-text);
  border-radius: 9999px;
  padding: 6px 12px;
  font-size: 12.5px;
  line-height: 1.3;
  cursor: pointer;
  font-family: inherit;
  transition: background 0.15s ease, border-color 0.15s ease;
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
  padding: 10px 12px;
  border-top: 1px solid var(--hb-border);
  background: var(--hb-bg);
  flex-shrink: 0;
}

.hb-input {
  flex: 1;
  border: 1px solid var(--hb-border);
  background: var(--hb-surface);
  color: var(--hb-text);
  border-radius: 10px;
  padding: 9px 12px;
  font-size: 14px;
  font-family: inherit;
  resize: none;
  max-height: 96px;
  min-height: 38px;
  line-height: 1.4;
}

.hb-input:focus {
  outline: none;
  border-color: var(--hb-accent);
  background: var(--hb-bg);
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
  padding: 6px 10px 8px;
  font-size: 11.5px;
  color: var(--hb-text-muted);
  background: var(--hb-bg);
  border-top: 1px solid var(--hb-border);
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
`}const P="http://www.w3.org/2000/svg",A={siteKey:"",apiBase:"",demoToken:"",preview:!1,container:null,open:!1,name:"HelpKiwi",accentColor:"#6dbb1a",accentTextColor:"",theme:"auto",position:"bottom-right",greeting:"Hi! How can I help you today?",starterQuestions:[],showBadge:!0,handoffEnabled:!0,csatEnabled:!0,avatarUrl:"",placeholder:"Ask a question...",collectVisitorName:"off",collectVisitorEmail:"off",prechatIntro:"Before we start, tell us a bit about yourself.",businessHours:null};function v(h,e=20){const t=document.createElementNS(P,"svg");t.setAttribute("viewBox","0 0 24 24"),t.setAttribute("width",String(e)),t.setAttribute("height",String(e)),t.setAttribute("fill","none"),t.setAttribute("stroke","currentColor"),t.setAttribute("stroke-width","2"),t.setAttribute("stroke-linecap","round"),t.setAttribute("stroke-linejoin","round"),t.setAttribute("aria-hidden","true");for(const s of h){const i=document.createElementNS(P,"path");i.setAttribute("d",s),t.appendChild(i)}return t}const y={chat:()=>v(["M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"],24),close:()=>v(["M18 6L6 18","M6 6l12 12"],18),send:()=>v(["M22 2L11 13","M22 2l-7 20-4-9-9-4 20-7z"],18),mail:()=>v(["M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z","M22 6l-10 7L2 6"],17),thumbUp:()=>v(["M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z","M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"],13),thumbDown:()=>v(["M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3H10z","M17 2h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"],13)};function B(h={}){const e=h&&typeof h.widget_settings=="object"&&h.widget_settings!==null?{...h.widget_settings,...h}:h||{},t={},s=[["siteKey","site_key"],["apiBase","api_base"],["demoToken","demo_token"],["preview","preview"],["container","container"],["open","open"],["name","name"],["accentColor","accent_color"],["accentTextColor","accent_text_color"],["theme","theme"],["position","position"],["greeting","greeting"],["starterQuestions","starter_questions"],["showBadge","show_badge"],["handoffEnabled","handoff_enabled"],["csatEnabled","csat_enabled"],["avatarUrl","avatar_url"],["placeholder","placeholder"],["collectVisitorName","collect_visitor_name"],["collectVisitorEmail","collect_visitor_email"],["prechatIntro","prechat_intro"],["businessHours","business_hours"]];for(const[i,n]of s)e[i]!==void 0?t[i]=e[i]:e[n]!==void 0&&(t[i]=e[n]);t.starterQuestions!==void 0&&(t.starterQuestions=Array.isArray(t.starterQuestions)?t.starterQuestions.filter(i=>typeof i=="string"&&i.trim()).slice(0,3):[]);for(const i of["collectVisitorName","collectVisitorEmail"])t[i]!==void 0&&!["off","optional","required"].includes(t[i])&&(t[i]="off");return t}function $(h){try{const e=window.sessionStorage.getItem(`hk_visitor_${h||"default"}`);if(!e)return{name:"",email:"",completed:!1};const t=JSON.parse(e);return{name:typeof t?.name=="string"?t.name:"",email:typeof t?.email=="string"?t.email:"",completed:!!t?.completed}}catch{return{name:"",email:"",completed:!1}}}function D(h,e){try{window.sessionStorage.setItem(`hk_visitor_${h||"default"}`,JSON.stringify({name:e.name||"",email:e.email||"",completed:!!e.completed}))}catch{}}function j(h){const e=`hk_session_${h}`;try{const t=window.sessionStorage.getItem(e);if(t)return t;const s=typeof crypto<"u"&&typeof crypto.randomUUID=="function"?crypto.randomUUID():`hk_${Date.now().toString(36)}_${Math.random().toString(36).slice(2,10)}`;return window.sessionStorage.setItem(e,s),s}catch{return`hk_${Date.now().toString(36)}_${Math.random().toString(36).slice(2,10)}`}}function F(h,e="#2563eb"){if(typeof h!="string")return e;const t=h.trim();return/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(t)?t:e}function U(h,e){if(h&&typeof h=="string")return h.replace(/\/+$/,"");if(e&&e.src)try{return new URL(e.src,window.location.href).origin}catch{}return window.location.origin}class K{constructor(e={}){this.settings={...A,...B(e)},this.isOpen=!!this.settings.open,this.isSending=!1,this.hasInteracted=!1,this.aiRepliesCount=0,this.conversationId=null,this.lastUserMessage="",this.handoffOpen=!1,this.csatPromptOpen=!1,this.csatDismissed=!1,this.csatCardEl=null,this.previewPrechatDismissed=!1;const t=this.settings.siteKey||this.settings.demoToken||"preview";this.sessionId=j(t),this.visitorIdentity=this.settings.preview?{name:"",email:"",completed:!1}:$(t),this.host=document.createElement("div"),this.host.setAttribute("data-helpkiwi-host","true"),this.shadow=this.host.attachShadow({mode:"open"}),this._buildDom(),this._applySettings(),(this.settings.container||document.body).appendChild(this.host),this.settings.siteKey&&!this.settings.demoToken&&!this.settings.preview&&(this.root.classList.add("hb-hidden"),this._fetchConfig())}_buildDom(){const e=document.createElement("style");e.textContent=R(),this.shadow.appendChild(e),this.root=document.createElement("div"),this.root.className="hb-root",this.panel=document.createElement("section"),this.panel.className="hb-panel",this.panel.setAttribute("role","dialog"),this.panel.setAttribute("aria-label","HelpKiwi Chat");const t=document.createElement("header");t.className="hb-header";const s=document.createElement("div");s.className="hb-header-info",this.avatarEl=document.createElement("div"),this.avatarEl.className="hb-avatar";const i=document.createElement("div");i.className="hb-title-wrap",this.titleEl=document.createElement("div"),this.titleEl.className="hb-title";const n=document.createElement("div");n.className="hb-subtitle";const c=document.createElement("span");c.className="hb-ai-dot",c.setAttribute("aria-hidden","true");const o=document.createElement("span");o.textContent="AI Assistant",n.appendChild(c),n.appendChild(o),i.appendChild(this.titleEl),i.appendChild(n),s.appendChild(this.avatarEl),s.appendChild(i);const d=document.createElement("div");d.className="hb-header-actions",this.handoffHeaderBtn=document.createElement("button"),this.handoffHeaderBtn.type="button",this.handoffHeaderBtn.className="hb-icon-btn",this.handoffHeaderBtn.setAttribute("aria-label","Email the team"),this.handoffHeaderBtn.setAttribute("title","Email the team"),this.handoffHeaderBtn.appendChild(y.mail()),this.handoffHeaderBtn.addEventListener("click",()=>this._openHandoffForm());const l=document.createElement("button");l.type="button",l.className="hb-icon-btn",l.setAttribute("aria-label","Close chat"),l.appendChild(y.close()),l.addEventListener("click",()=>this.close()),d.appendChild(this.handoffHeaderBtn),d.appendChild(l),t.appendChild(s),t.appendChild(d),this.prechatEl=document.createElement("div"),this.prechatEl.className="hb-prechat hb-hidden",this.messagesEl=document.createElement("div"),this.messagesEl.className="hb-messages",this.messagesEl.setAttribute("aria-live","polite"),this.greetingRow=this._createMessageRow("bot",this.settings.greeting),this.messagesEl.appendChild(this.greetingRow),this.startersEl=document.createElement("div"),this.startersEl.className="hb-starters",this.messagesEl.appendChild(this.startersEl);const p=document.createElement("form");this.composerEl=p,p.className="hb-composer",p.addEventListener("submit",g=>{g.preventDefault(),this._handleSend()}),this.inputEl=document.createElement("textarea"),this.inputEl.className="hb-input",this.inputEl.rows=1,this.inputEl.setAttribute("aria-label","Type your message"),this.inputEl.addEventListener("input",()=>{this.inputEl.setAttribute("dir",x(this.inputEl.value||this.settings.placeholder)),this.inputEl.style.height="auto",this.inputEl.style.height=`${Math.min(this.inputEl.scrollHeight,96)}px`}),this.inputEl.addEventListener("keydown",g=>{g.key==="Enter"&&!g.shiftKey&&(g.preventDefault(),this._handleSend())}),this.sendBtn=document.createElement("button"),this.sendBtn.type="submit",this.sendBtn.className="hb-send-btn",this.sendBtn.setAttribute("aria-label","Send message"),this.sendBtn.appendChild(y.send()),p.appendChild(this.inputEl),p.appendChild(this.sendBtn),this.badgeEl=document.createElement("div"),this.badgeEl.className="hb-badge";const a=document.createElement("a");a.href="https://helpkiwi.com",a.target="_blank",a.rel="nofollow noopener noreferrer";const r=document.createElementNS("http://www.w3.org/2000/svg","svg");r.setAttribute("viewBox","0 0 64 64"),r.setAttribute("width","14"),r.setAttribute("height","14"),r.setAttribute("aria-hidden","true"),r.classList.add("hb-badge-logo");const b=document.createElementNS("http://www.w3.org/2000/svg","path");b.setAttribute("fill","#9BE02D"),b.setAttribute("d","M32 1A30 30 0 1 1 19.6 58.32L7.65 62.9Q4.12 64.23 5.44 60.65L9.6 50.96A30 30 0 0 1 32 1Z");const u=document.createElementNS("http://www.w3.org/2000/svg","ellipse");u.setAttribute("cx","32"),u.setAttribute("cy","31"),u.setAttribute("rx","9.5"),u.setAttribute("ry","8.25"),u.setAttribute("fill","#fff");const m=document.createElementNS("http://www.w3.org/2000/svg","g");m.setAttribute("fill","#101317");for(let g=0;g<360;g+=45){const L=document.createElementNS("http://www.w3.org/2000/svg","path");L.setAttribute("transform",`rotate(${g} 32 31)`),L.setAttribute("d","M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z"),m.appendChild(L)}r.appendChild(b),r.appendChild(u),r.appendChild(m);const w=document.createElement("span");w.className="hb-badge-brand",w.appendChild(document.createTextNode("Help"));const E=document.createElement("span");E.className="hb-badge-kiwi",E.textContent="Kiwi",w.appendChild(E),a.appendChild(r),a.appendChild(document.createTextNode("Powered by ")),a.appendChild(w),a.appendChild(document.createTextNode(" AI")),this.badgeEl.appendChild(a),this.panel.appendChild(t),this.panel.appendChild(this.prechatEl),this.panel.appendChild(this.messagesEl),this.panel.appendChild(p),this.panel.appendChild(this.badgeEl),this.launcherBtn=document.createElement("button"),this.launcherBtn.type="button",this.launcherBtn.className="hb-launcher",this.launcherBtn.setAttribute("aria-label","Open chat"),this.launcherBtn.addEventListener("click",()=>this.toggle()),this.root.appendChild(this.panel),this.root.appendChild(this.launcherBtn),this.shadow.appendChild(this.root),this._onKeyDown=g=>{g.key==="Escape"&&this.isOpen&&this.close()},document.addEventListener("keydown",this._onKeyDown)}_renderAvatarInto(e,t){for(;e.firstChild;)e.removeChild(e.firstChild);const s=_(this.settings.avatarUrl);if(s){const i=document.createElement("img");i.src=s,i.alt=this.settings.name||"Assistant",e.appendChild(i)}else e.appendChild(t())}_applySettings(){const e=this.settings,t=F(e.accentColor),s=e.accentTextColor&&/^#[0-9a-fA-F]{6}$/.test(String(e.accentTextColor).trim())?String(e.accentTextColor).trim():"#ffffff";this.host.style.setProperty("--hb-accent",t),this.root.style.setProperty("--hb-accent",t),this.host.style.setProperty("--hb-accent-fg",s),this.root.style.setProperty("--hb-accent-fg",s);const i=["light","dark","auto"].includes(e.theme)?e.theme:"auto";this.root.setAttribute("data-theme",i),this.root.classList.toggle("hb-pos-left",e.position==="bottom-left"),this.root.classList.toggle("hb-pos-right",e.position!=="bottom-left"),this.root.classList.toggle("hb-inline",!!e.container),this.titleEl.textContent=e.name||A.name,this._renderAvatarInto(this.avatarEl,()=>v(["M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2z"],18)),this._renderLauncherIcon(),this.handoffHeaderBtn.classList.toggle("hb-hidden",!e.handoffEnabled),this.badgeEl.classList.toggle("hb-hidden",e.showBadge===!1),this.inputEl.placeholder=e.placeholder||A.placeholder,this.inputEl.setAttribute("dir",x(this.inputEl.value||this.inputEl.placeholder));const n=this.greetingRow.querySelector(".hb-bubble");if(n){for(;n.firstChild;)n.removeChild(n.firstChild);n.setAttribute("dir",x(e.greeting)),n.appendChild(O(e.greeting,document))}this._renderStarters(),this._renderPrechat(),this.panel.classList.toggle("hb-open",this.isOpen),this.launcherBtn.setAttribute("aria-expanded",String(this.isOpen))}_shouldShowPrechat(){const e=this.settings.collectVisitorName,t=this.settings.collectVisitorEmail;return e!=="off"||t!=="off"?this.settings.preview?!this.previewPrechatDismissed:!this.visitorIdentity.completed:!1}_renderPrechat(){const e=this._shouldShowPrechat();for(this.prechatEl.classList.toggle("hb-hidden",!e),this.messagesEl.classList.toggle("hb-hidden",e),this.composerEl.classList.toggle("hb-hidden",e);this.prechatEl.firstChild;)this.prechatEl.removeChild(this.prechatEl.firstChild);if(!e)return;const t=this.settings.collectVisitorName,s=this.settings.collectVisitorEmail,i=(this.settings.prechatIntro||"").trim()||A.prechatIntro,n=document.createElement("form");n.className="hb-prechat-card",n.noValidate=!0;const c=document.createElement("p");c.className="hb-prechat-intro",c.setAttribute("dir",x(i)),c.textContent=i,n.appendChild(c);let o=null;if(t!=="off"){const b=document.createElement("div"),u=document.createElement("label");if(u.className="hb-prechat-label",u.textContent=t==="required"?"Name":"Name (optional)",t==="required"){const m=document.createElement("span");m.className="hb-prechat-req",m.textContent="*",u.appendChild(m)}o=document.createElement("input"),o.type="text",o.maxLength=120,o.className="hb-field",o.placeholder="Your name",o.value=this.visitorIdentity.name||"",o.setAttribute("aria-label","Your name"),b.appendChild(u),b.appendChild(o),n.appendChild(b)}let d=null;if(s!=="off"){const b=document.createElement("div"),u=document.createElement("label");if(u.className="hb-prechat-label",u.textContent=s==="required"?"Email":"Email (optional)",s==="required"){const m=document.createElement("span");m.className="hb-prechat-req",m.textContent="*",u.appendChild(m)}d=document.createElement("input"),d.type="email",d.maxLength=255,d.className="hb-field",d.placeholder="you@example.com",d.value=this.visitorIdentity.email||"",d.setAttribute("aria-label","Your email address"),b.appendChild(u),b.appendChild(d),n.appendChild(b)}const l=document.createElement("p");l.className="hb-prechat-error hb-hidden",n.appendChild(l);const p=document.createElement("div");p.className="hb-prechat-actions";const a=document.createElement("button");a.type="submit",a.className="hb-btn hb-btn-primary",a.textContent="Start chatting",p.appendChild(a);const r=(b,u)=>{if(this.visitorIdentity={name:b,email:u,completed:!0},this.settings.preview)this.previewPrechatDismissed=!0;else{const m=this.settings.siteKey||this.settings.demoToken||"default";D(m,this.visitorIdentity)}this._renderPrechat(),setTimeout(()=>this.inputEl.focus(),30)};if(t!=="required"&&s!=="required"){const b=document.createElement("button");b.type="button",b.className="hb-btn",b.textContent="Skip & start chatting",b.addEventListener("click",()=>r("","")),p.appendChild(b)}n.appendChild(p),n.addEventListener("submit",b=>{b.preventDefault();const u=o?o.value.trim():"",m=d?d.value.trim():"";if(t==="required"&&!u){l.textContent="Please enter your name.",l.classList.remove("hb-hidden"),o&&o.focus();return}if(s==="required"&&!m){l.textContent="Please enter your email address.",l.classList.remove("hb-hidden"),d&&d.focus();return}if(m&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(m)){l.textContent="Please enter a valid email address.",l.classList.remove("hb-hidden"),d&&d.focus();return}l.classList.add("hb-hidden"),r(u,m)}),this.prechatEl.appendChild(n)}_renderLauncherIcon(){if(this.isOpen){for(;this.launcherBtn.firstChild;)this.launcherBtn.removeChild(this.launcherBtn.firstChild);this.launcherBtn.appendChild(y.close())}else this._renderAvatarInto(this.launcherBtn,y.chat)}_renderStarters(){for(;this.startersEl.firstChild;)this.startersEl.removeChild(this.startersEl.firstChild);const e=this.settings.starterQuestions||[];if(this.hasInteracted||e.length===0){this.startersEl.classList.add("hb-hidden");return}this.startersEl.classList.remove("hb-hidden");for(const t of e.slice(0,3)){const s=document.createElement("button");s.type="button",s.className="hb-chip",s.setAttribute("dir",x(t)),s.textContent=t,s.addEventListener("click",()=>{this.inputEl.value=t,this._handleSend()}),this.startersEl.appendChild(s)}}_createMessageRow(e,t,s={}){const i=document.createElement("div");i.className=`hb-msg-row hb-${e}`;const n=document.createElement("div");if(n.className="hb-bubble",n.setAttribute("dir",x(t)),n.appendChild(O(t,document)),i.appendChild(n),e==="bot"&&Array.isArray(s.sources)&&s.sources.length>0){const c=[];for(const o of s.sources.slice(0,5)){const d=o&&typeof o.url=="string"?_(o.url):null;if(!d)continue;const l=typeof o.title=="string"&&o.title.trim()?o.title.trim():d;c.push({title:l,url:d})}if(c.length>0){const o=document.createElement("div");o.className="hb-sources";for(const d of c){const l=document.createElement("a");l.className="hb-source-pill",l.href=d.url,l.target="_blank",l.rel="noopener noreferrer",l.textContent=d.title,o.appendChild(l)}i.appendChild(o)}}if(e==="bot"&&s.messageId){const c=document.createElement("div");c.className="hb-rate";const o=(d,l,p)=>{const a=document.createElement("button");return a.type="button",a.className="hb-rate-btn",a.setAttribute("aria-label",l),a.setAttribute("title",l),a.setAttribute("aria-pressed","false"),a.appendChild(p()),a.addEventListener("click",()=>{c.querySelectorAll(".hb-rate-btn").forEach(b=>{b.classList.remove("hb-rate-active"),b.setAttribute("aria-pressed","false")}),a.classList.add("hb-rate-active"),a.setAttribute("aria-pressed","true"),this._sendRating(s.messageId,d)}),a};c.appendChild(o(1,"Helpful",y.thumbUp)),c.appendChild(o(-1,"Not helpful",y.thumbDown)),i.appendChild(c)}if(e==="bot"&&s.offerHandoff&&this.settings.handoffEnabled){const c=document.createElement("div");c.className="hb-handoff-prompt";const o=document.createElement("button");o.type="button",o.className="hb-handoff-btn",o.textContent="Email the team",o.addEventListener("click",()=>this._openHandoffForm()),c.appendChild(o),i.appendChild(c)}return i}_scrollToBottom(){this.messagesEl.scrollTop=this.messagesEl.scrollHeight}_showTyping(){if(this.typingEl)return;const e=document.createElement("div");e.className="hb-typing",e.setAttribute("aria-label","Assistant is typing");for(let t=0;t<3;t++){const s=document.createElement("span");s.className="hb-dot",e.appendChild(s)}this.typingEl=e,this.messagesEl.appendChild(e),this._scrollToBottom()}_hideTyping(){this.typingEl&&this.typingEl.parentNode&&this.typingEl.parentNode.removeChild(this.typingEl),this.typingEl=null}async _fetchConfig(){try{const e=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/config`,t=await fetch(e,{method:"GET",headers:{Accept:"application/json"}});if(t.status===403||t.status===404){this.destroy();return}if(!t.ok)return;const s=await t.json();s&&typeof s=="object"&&this.updateSettings(s),this.root.classList.remove("hb-hidden")}catch{}}async _handleSend(){const e=this.inputEl.value.trim();if(!(!e||this.isSending)){this.hasInteracted=!0,this.lastUserMessage=e,this.startersEl.classList.add("hb-hidden"),this.inputEl.value="",this.inputEl.style.height="auto",this.inputEl.setAttribute("dir",x(this.settings.placeholder)),this.messagesEl.appendChild(this._createMessageRow("user",e)),this._scrollToBottom(),this.isSending=!0,this.sendBtn.disabled=!0,this._showTyping();try{const t=await this._sendChatRequest(e);this._hideTyping(),t.conversation_id&&(this.conversationId=t.conversation_id),this.aiRepliesCount+=1;const s=!!(t.offer_handoff||t.unanswered),i=typeof t.reply=="string"&&t.reply.trim()?t.reply:"Sorry, I could not find an answer right now.";this.messagesEl.appendChild(this._createMessageRow("bot",i,{messageId:t.message_id||null,offerHandoff:s,sources:Array.isArray(t.sources)?t.sources:[]})),this._scrollToBottom()}catch{this._hideTyping(),this.messagesEl.appendChild(this._createMessageRow("bot","Sorry, something went wrong while connecting. Please try again.",{offerHandoff:!0})),this._scrollToBottom()}finally{this.isSending=!1,this.sendBtn.disabled=!1}}}async _sendChatRequest(e){if(this.settings.preview||!this.settings.siteKey&&!this.settings.demoToken)return await new Promise(c=>setTimeout(c,250)),{reply:`Preview reply for **"${e}"** — your live widget will answer using your crawled website pages.`,conversation_id:"preview",message_id:`preview_${Date.now()}`,unanswered:!1,offer_handoff:!1};const s={message:e,session_id:this.sessionId,visitor_session_id:this.sessionId,page_url:window.location.href,page_title:document.title||"",referrer:document.referrer||null,language:navigator.language||null};this.conversationId&&this.conversationId!=="preview"&&(s.conversation_id=this.conversationId),this.visitorIdentity.name&&(s.visitor_name=this.visitorIdentity.name),this.visitorIdentity.email&&(s.visitor_email=this.visitorIdentity.email);let i;this.settings.demoToken?(i=`${this.settings.apiBase}/api/demo/chat`,s.demo_token=this.settings.demoToken):i=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/chat`;const n=await fetch(i,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify(s)});if(!n.ok)throw new Error(`HTTP ${n.status}`);return n.json()}async _sendRating(e,t){if(!(!e||this.settings.preview||!this.settings.siteKey||this.settings.demoToken||String(e).startsWith("preview_")))try{const s=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/messages/${encodeURIComponent(e)}/rate`;await fetch(s,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify({rating:t})})}catch{}}_trackHandoffClick(){if(!(this.settings.preview||this.settings.demoToken||!this.settings.siteKey))try{const e=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/handoff-click`;fetch(e,{method:"POST",keepalive:!0,headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify({conversation_id:this.conversationId,session_id:this.sessionId,page_url:window.location.href,page_title:document.title||""})}).then(t=>t.ok?t.json():null).then(t=>{t&&t.conversation_id&&!this.conversationId&&(this.conversationId=t.conversation_id)}).catch(()=>{})}catch{}}_openHandoffForm(){if(!this.settings.handoffEnabled||this.handoffOpen)return;this.handoffOpen=!0,this._trackHandoffClick();const e=document.createElement("form");e.className="hb-handoff";const t=document.createElement("div");t.className="hb-handoff-title",t.textContent="Email the team",e.appendChild(t);const s=this.settings.businessHours;if(s&&s.enabled&&typeof s.status_message=="string"&&s.status_message.trim()){const a=document.createElement("div");a.className=`hb-bh-status ${s.is_online?"hb-bh-online":"hb-bh-offline"}`;const r=document.createElement("span");r.className="hb-bh-dot";const b=document.createElement("span");b.setAttribute("dir",x(s.status_message)),b.textContent=s.status_message.trim(),a.appendChild(r),a.appendChild(b),e.appendChild(a)}const i=document.createElement("input");i.type="text",i.className="hb-field",i.placeholder="Your name (optional)",i.value=this.visitorIdentity.name||"",i.setAttribute("aria-label","Your name");const n=document.createElement("input");n.type="email",n.required=!0,n.className="hb-field",n.placeholder="Your email address",n.value=this.visitorIdentity.email||"",n.setAttribute("aria-label","Your email address");const c=document.createElement("textarea");c.rows=3,c.required=!0,c.className="hb-field",c.placeholder="How can we help?",c.value=this.lastUserMessage||"",c.setAttribute("aria-label","Your message");const o=document.createElement("div");o.className="hb-status hb-hidden";const d=document.createElement("div");d.className="hb-handoff-actions";const l=document.createElement("button");l.type="button",l.className="hb-btn",l.textContent="Cancel",l.addEventListener("click",()=>{e.parentNode&&e.parentNode.removeChild(e),this.handoffOpen=!1});const p=document.createElement("button");p.type="submit",p.className="hb-btn hb-btn-primary",p.textContent="Send email",d.appendChild(l),d.appendChild(p),e.appendChild(i),e.appendChild(n),e.appendChild(c),e.appendChild(o),e.appendChild(d),e.addEventListener("submit",async a=>{a.preventDefault();const r=n.value.trim(),b=i.value.trim(),u=c.value.trim();if(!(!r||!u)){p.disabled=!0,o.classList.remove("hb-hidden"),o.textContent="Sending...";try{if(!(this.settings.preview||!this.settings.siteKey||!!this.settings.demoToken)){const w=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/handoff`,E=await fetch(w,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify({conversation_id:this.conversationId,visitor_email:r,visitor_name:b,message:u})});if(!E.ok)throw new Error(`HTTP ${E.status}`)}e.parentNode&&e.parentNode.removeChild(e),this.handoffOpen=!1,this.messagesEl.appendChild(this._createMessageRow("bot","Thanks! Your message has been sent to the team. We will get back to you by email soon.")),this._scrollToBottom()}catch{p.disabled=!1,o.textContent="Could not send right now. Please try again."}}}),this.messagesEl.appendChild(e),this._scrollToBottom(),n.focus()}open(){this.isOpen=!0,this.panel.classList.add("hb-open"),this.launcherBtn.setAttribute("aria-expanded","true"),this._renderLauncherIcon(),setTimeout(()=>{if(this._shouldShowPrechat()){const e=this.prechatEl.querySelector("input");e&&e.focus()}else this.inputEl.focus()},50)}_shouldOfferCsat(){return!!this.settings.csatEnabled&&!this.settings.preview&&!this.settings.demoToken&&!!this.settings.siteKey&&!!this.conversationId&&this.aiRepliesCount>0&&!this.csatDismissed&&!this.csatPromptOpen}_openCsatPrompt(){this.csatPromptOpen=!0;let e=0;const t=document.createElement("form");t.className="hb-csat";const s=document.createElement("div");s.className="hb-csat-title",s.textContent="How helpful was this chat?",t.appendChild(s);const i=document.createElement("div");i.className="hb-csat-stars",i.setAttribute("role","radiogroup"),i.setAttribute("aria-label","Rate this conversation from 1 to 5 stars");const n=[],c=a=>{n.forEach((r,b)=>{const u=b<a;r.classList.toggle("hb-star-active",u),r.setAttribute("aria-checked",b+1===e?"true":"false")})};for(let a=1;a<=5;a++){const r=document.createElement("button");r.type="button",r.className="hb-star-btn",r.textContent="★",r.setAttribute("role","radio"),r.setAttribute("aria-label",`${a} ${a===1?"star":"stars"}`),r.setAttribute("aria-checked","false"),r.addEventListener("mouseenter",()=>c(a)),r.addEventListener("mouseleave",()=>c(e)),r.addEventListener("click",()=>{e=a,c(e),l.disabled=!1}),n.push(r),i.appendChild(r)}t.appendChild(i);const o=document.createElement("input");o.type="text",o.maxLength=500,o.className="hb-field",o.placeholder="Anything we can improve? (optional)",o.setAttribute("aria-label","Optional feedback comment"),t.appendChild(o);const d=document.createElement("div");d.className="hb-handoff-actions";const l=document.createElement("button");l.type="submit",l.className="hb-btn hb-btn-primary",l.textContent="Submit & Close",l.disabled=!0;const p=document.createElement("button");p.type="button",p.className="hb-btn hb-btn-ghost",p.textContent="Skip & Close",p.addEventListener("click",()=>{this.csatDismissed=!0,this._removeCsatCard(),this.close(!0)}),d.appendChild(l),d.appendChild(p),t.appendChild(d),t.addEventListener("submit",async a=>{if(a.preventDefault(),!(e<1||e>5)){l.disabled=!0,l.textContent="Sending…",this.csatDismissed=!0;try{const r=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/conversations/${encodeURIComponent(this.conversationId)}/rate`;await fetch(r,{method:"POST",keepalive:!0,headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify({session_id:this.sessionId,rating:e,comment:o.value.trim()||null})})}catch{}s.textContent="Thanks for your feedback!",i.classList.add("hb-hidden"),o.classList.add("hb-hidden"),d.classList.add("hb-hidden"),setTimeout(()=>{this._removeCsatCard(),this.close(!0)},600)}}),this.csatCardEl=t,this.messagesEl.appendChild(t),this._scrollToBottom()}_removeCsatCard(){this.csatPromptOpen=!1,this.csatCardEl&&this.csatCardEl.parentNode&&this.csatCardEl.parentNode.removeChild(this.csatCardEl),this.csatCardEl=null}close(e=!1){if(!e&&this._shouldOfferCsat()){this._openCsatPrompt();return}this.csatPromptOpen&&(this.csatDismissed=!0,this._removeCsatCard()),this.isOpen=!1,this.panel.classList.remove("hb-open"),this.launcherBtn.setAttribute("aria-expanded","false"),this._renderLauncherIcon()}toggle(){this.isOpen?this.close():this.open()}updateSettings(e={}){const t=B(e),s=t.collectVisitorName!==void 0&&t.collectVisitorName!==this.settings.collectVisitorName||t.collectVisitorEmail!==void 0&&t.collectVisitorEmail!==this.settings.collectVisitorEmail;Object.assign(this.settings,t),this.settings.preview&&s&&(this.previewPrechatDismissed=!1),this._applySettings()}destroy(){document.removeEventListener("keydown",this._onKeyDown),this.host&&this.host.parentNode&&this.host.parentNode.removeChild(this.host)}}let f=null;function q(h){return{mount(e={}){f&&(f.destroy(),f=null);const t=B(e),s=U(t.apiBase,h);return f=new K({...t,apiBase:s}),f},open(){f&&f.open()},close(){f&&f.close()},toggle(){f&&f.toggle()},updateSettings(e={}){f&&f.updateSettings(e)},destroy(){f&&(f.destroy(),f=null)}}}function V(){if(typeof window>"u"||typeof document>"u")return;const h=document.currentScript||document.querySelector("script[data-site], script[data-demo-token]"),e=q(h);if(window.HelpKiwi=e,window.HelpBubble=e,!h)return;const t=h.getAttribute("data-site")||"",s=h.getAttribute("data-demo-token")||"",i=h.getAttribute("data-api-base")||"";if(!t&&!s)return;const n=()=>{e.mount({siteKey:t,demoToken:s,apiBase:i})};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",n,{once:!0}):n()}V()})();
