(function(){"use strict";const I=/[\u0590-\u05FF\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/,E=/`([^`\n]+)`|\*\*([^*\n]+)\*\*|\[([^\]\n]+)\]\(([^)\s]+)\)|(https?:\/\/[^\s<>()]+)/g,S=/[.,!?;:]+$/;function g(s){return typeof s!="string"||s.length===0?"ltr":I.test(s)?"rtl":"ltr"}function y(s){if(typeof s!="string")return null;const e=s.trim();if(!e||/[\u0000-\u001F\u007F]/.test(e))return null;try{const t=new URL(e);return t.protocol==="http:"||t.protocol==="https:"?t.href:null}catch{return null}}function k(s,e,t,i){const n=e.createElement("a");n.setAttribute("href",t),n.setAttribute("target","_blank"),n.setAttribute("rel","noopener noreferrer"),n.textContent=i,s.appendChild(n)}function B(s,e,t){E.lastIndex=0;let i=0,n;for(;(n=E.exec(s))!==null;){n.index>i&&e.appendChild(t.createTextNode(s.slice(i,n.index)));const[,r,l,a,h,o]=n;if(r!==void 0){const c=t.createElement("code");c.textContent=r,e.appendChild(c)}else if(l!==void 0){const c=t.createElement("strong");c.textContent=l,e.appendChild(c)}else if(a!==void 0&&h!==void 0){const c=y(h);c?k(e,t,c,a):e.appendChild(t.createTextNode(a))}else if(o!==void 0){const c=o.match(S),d=c?c[0]:"",b=d?o.slice(0,-d.length):o,p=y(b);p?k(e,t,p,b):e.appendChild(t.createTextNode(b)),d&&e.appendChild(t.createTextNode(d))}i=E.lastIndex}i<s.length&&e.appendChild(t.createTextNode(s.slice(i)))}function _(s,e=typeof document<"u"?document:null){if(!e)throw new Error("A DOM Document instance is required.");const t=e.createDocumentFragment();if(s==null)return t;const i=String(s).replace(/\r\n?/g,`
`).trim();if(!i)return t;const n=i.split(/\n{2,}/);for(const r of n){const l=e.createElement("p");r.split(`
`).forEach((h,o)=>{o>0&&l.appendChild(e.createElement("br")),B(h,l,e)}),t.appendChild(l)}return t}function L(){return`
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
  background: #bbf7d0;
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
  color: var(--hb-text-muted);
  text-decoration: none;
  font-weight: 500;
}

.hb-badge a:hover {
  color: var(--hb-accent);
  text-decoration: underline;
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
`}const N="http://www.w3.org/2000/svg",w={siteKey:"",apiBase:"",demoToken:"",preview:!1,container:null,open:!1,name:"HelpKiwi",accentColor:"#2563eb",theme:"auto",position:"bottom-right",greeting:"Hi! How can I help you today?",starterQuestions:[],showBadge:!0,handoffEnabled:!0,avatarUrl:"",placeholder:"Ask a question...",collectVisitorName:"off",collectVisitorEmail:"off",prechatIntro:"Before we start, tell us a bit about yourself.",businessHours:null};function x(s,e=20){const t=document.createElementNS(N,"svg");t.setAttribute("viewBox","0 0 24 24"),t.setAttribute("width",String(e)),t.setAttribute("height",String(e)),t.setAttribute("fill","none"),t.setAttribute("stroke","currentColor"),t.setAttribute("stroke-width","2"),t.setAttribute("stroke-linecap","round"),t.setAttribute("stroke-linejoin","round"),t.setAttribute("aria-hidden","true");for(const i of s){const n=document.createElementNS(N,"path");n.setAttribute("d",i),t.appendChild(n)}return t}const v={chat:()=>x(["M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"],24),close:()=>x(["M18 6L6 18","M6 6l12 12"],18),send:()=>x(["M22 2L11 13","M22 2l-7 20-4-9-9-4 20-7z"],18),mail:()=>x(["M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z","M22 6l-10 7L2 6"],17),thumbUp:()=>x(["M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z","M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"],13),thumbDown:()=>x(["M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3H10z","M17 2h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"],13)};function C(s={}){const e=s&&typeof s.widget_settings=="object"&&s.widget_settings!==null?{...s.widget_settings,...s}:s||{},t={},i=[["siteKey","site_key"],["apiBase","api_base"],["demoToken","demo_token"],["preview","preview"],["container","container"],["open","open"],["name","name"],["accentColor","accent_color"],["theme","theme"],["position","position"],["greeting","greeting"],["starterQuestions","starter_questions"],["showBadge","show_badge"],["handoffEnabled","handoff_enabled"],["avatarUrl","avatar_url"],["placeholder","placeholder"],["collectVisitorName","collect_visitor_name"],["collectVisitorEmail","collect_visitor_email"],["prechatIntro","prechat_intro"],["businessHours","business_hours"]];for(const[n,r]of i)e[n]!==void 0?t[n]=e[n]:e[r]!==void 0&&(t[n]=e[r]);t.starterQuestions!==void 0&&(t.starterQuestions=Array.isArray(t.starterQuestions)?t.starterQuestions.filter(n=>typeof n=="string"&&n.trim()).slice(0,3):[]);for(const n of["collectVisitorName","collectVisitorEmail"])t[n]!==void 0&&!["off","optional","required"].includes(t[n])&&(t[n]="off");return t}function T(s){try{const e=window.sessionStorage.getItem(`hk_visitor_${s||"default"}`);if(!e)return{name:"",email:"",completed:!1};const t=JSON.parse(e);return{name:typeof t?.name=="string"?t.name:"",email:typeof t?.email=="string"?t.email:"",completed:!!t?.completed}}catch{return{name:"",email:"",completed:!1}}}function H(s,e){try{window.sessionStorage.setItem(`hk_visitor_${s||"default"}`,JSON.stringify({name:e.name||"",email:e.email||"",completed:!!e.completed}))}catch{}}function z(s){const e=`hk_session_${s}`;try{const t=window.sessionStorage.getItem(e);if(t)return t;const i=typeof crypto<"u"&&typeof crypto.randomUUID=="function"?crypto.randomUUID():`hk_${Date.now().toString(36)}_${Math.random().toString(36).slice(2,10)}`;return window.sessionStorage.setItem(e,i),i}catch{return`hk_${Date.now().toString(36)}_${Math.random().toString(36).slice(2,10)}`}}function M(s,e="#2563eb"){if(typeof s!="string")return e;const t=s.trim();return/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(t)?t:e}function O(s,e){if(s&&typeof s=="string")return s.replace(/\/+$/,"");if(e&&e.src)try{return new URL(e.src,window.location.href).origin}catch{}return window.location.origin}class P{constructor(e={}){this.settings={...w,...C(e)},this.isOpen=!!this.settings.open,this.isSending=!1,this.hasInteracted=!1,this.conversationId=null,this.lastUserMessage="",this.handoffOpen=!1,this.previewPrechatDismissed=!1;const t=this.settings.siteKey||this.settings.demoToken||"preview";this.sessionId=z(t),this.visitorIdentity=this.settings.preview?{name:"",email:"",completed:!1}:T(t),this.host=document.createElement("div"),this.host.setAttribute("data-helpkiwi-host","true"),this.shadow=this.host.attachShadow({mode:"open"}),this._buildDom(),this._applySettings(),(this.settings.container||document.body).appendChild(this.host),this.settings.siteKey&&!this.settings.demoToken&&!this.settings.preview&&this._fetchConfig()}_buildDom(){const e=document.createElement("style");e.textContent=L(),this.shadow.appendChild(e),this.root=document.createElement("div"),this.root.className="hb-root",this.panel=document.createElement("section"),this.panel.className="hb-panel",this.panel.setAttribute("role","dialog"),this.panel.setAttribute("aria-label","HelpKiwi Chat");const t=document.createElement("header");t.className="hb-header";const i=document.createElement("div");i.className="hb-header-info",this.avatarEl=document.createElement("div"),this.avatarEl.className="hb-avatar";const n=document.createElement("div");n.className="hb-title-wrap",this.titleEl=document.createElement("div"),this.titleEl.className="hb-title";const r=document.createElement("div");r.className="hb-subtitle";const l=document.createElement("span");l.className="hb-ai-dot",l.setAttribute("aria-hidden","true");const a=document.createElement("span");a.textContent="AI Assistant",r.appendChild(l),r.appendChild(a),n.appendChild(this.titleEl),n.appendChild(r),i.appendChild(this.avatarEl),i.appendChild(n);const h=document.createElement("div");h.className="hb-header-actions",this.handoffHeaderBtn=document.createElement("button"),this.handoffHeaderBtn.type="button",this.handoffHeaderBtn.className="hb-icon-btn",this.handoffHeaderBtn.setAttribute("aria-label","Email the team"),this.handoffHeaderBtn.setAttribute("title","Email the team"),this.handoffHeaderBtn.appendChild(v.mail()),this.handoffHeaderBtn.addEventListener("click",()=>this._openHandoffForm());const o=document.createElement("button");o.type="button",o.className="hb-icon-btn",o.setAttribute("aria-label","Close chat"),o.appendChild(v.close()),o.addEventListener("click",()=>this.close()),h.appendChild(this.handoffHeaderBtn),h.appendChild(o),t.appendChild(i),t.appendChild(h),this.prechatEl=document.createElement("div"),this.prechatEl.className="hb-prechat hb-hidden",this.messagesEl=document.createElement("div"),this.messagesEl.className="hb-messages",this.messagesEl.setAttribute("aria-live","polite"),this.greetingRow=this._createMessageRow("bot",this.settings.greeting),this.messagesEl.appendChild(this.greetingRow),this.startersEl=document.createElement("div"),this.startersEl.className="hb-starters",this.messagesEl.appendChild(this.startersEl);const c=document.createElement("form");this.composerEl=c,c.className="hb-composer",c.addEventListener("submit",b=>{b.preventDefault(),this._handleSend()}),this.inputEl=document.createElement("textarea"),this.inputEl.className="hb-input",this.inputEl.rows=1,this.inputEl.setAttribute("aria-label","Type your message"),this.inputEl.addEventListener("input",()=>{this.inputEl.setAttribute("dir",g(this.inputEl.value||this.settings.placeholder)),this.inputEl.style.height="auto",this.inputEl.style.height=`${Math.min(this.inputEl.scrollHeight,96)}px`}),this.inputEl.addEventListener("keydown",b=>{b.key==="Enter"&&!b.shiftKey&&(b.preventDefault(),this._handleSend())}),this.sendBtn=document.createElement("button"),this.sendBtn.type="submit",this.sendBtn.className="hb-send-btn",this.sendBtn.setAttribute("aria-label","Send message"),this.sendBtn.appendChild(v.send()),c.appendChild(this.inputEl),c.appendChild(this.sendBtn),this.badgeEl=document.createElement("div"),this.badgeEl.className="hb-badge";const d=document.createElement("a");d.href="https://helpkiwi.com",d.target="_blank",d.rel="nofollow noopener noreferrer",d.textContent="Powered by HelpKiwi AI",this.badgeEl.appendChild(d),this.panel.appendChild(t),this.panel.appendChild(this.prechatEl),this.panel.appendChild(this.messagesEl),this.panel.appendChild(c),this.panel.appendChild(this.badgeEl),this.launcherBtn=document.createElement("button"),this.launcherBtn.type="button",this.launcherBtn.className="hb-launcher",this.launcherBtn.setAttribute("aria-label","Open chat"),this.launcherBtn.addEventListener("click",()=>this.toggle()),this.root.appendChild(this.panel),this.root.appendChild(this.launcherBtn),this.shadow.appendChild(this.root),this._onKeyDown=b=>{b.key==="Escape"&&this.isOpen&&this.close()},document.addEventListener("keydown",this._onKeyDown)}_renderAvatarInto(e,t){for(;e.firstChild;)e.removeChild(e.firstChild);const i=y(this.settings.avatarUrl);if(i){const n=document.createElement("img");n.src=i,n.alt=this.settings.name||"Assistant",e.appendChild(n)}else e.appendChild(t())}_applySettings(){const e=this.settings,t=M(e.accentColor);this.host.style.setProperty("--hb-accent",t),this.root.style.setProperty("--hb-accent",t);const i=["light","dark","auto"].includes(e.theme)?e.theme:"auto";this.root.setAttribute("data-theme",i),this.root.classList.toggle("hb-pos-left",e.position==="bottom-left"),this.root.classList.toggle("hb-pos-right",e.position!=="bottom-left"),this.root.classList.toggle("hb-inline",!!e.container),this.titleEl.textContent=e.name||w.name,this._renderAvatarInto(this.avatarEl,()=>x(["M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2z"],18)),this._renderLauncherIcon(),this.handoffHeaderBtn.classList.toggle("hb-hidden",!e.handoffEnabled),this.badgeEl.classList.toggle("hb-hidden",e.showBadge===!1),this.inputEl.placeholder=e.placeholder||w.placeholder,this.inputEl.setAttribute("dir",g(this.inputEl.value||this.inputEl.placeholder));const n=this.greetingRow.querySelector(".hb-bubble");if(n){for(;n.firstChild;)n.removeChild(n.firstChild);n.setAttribute("dir",g(e.greeting)),n.appendChild(_(e.greeting,document))}this._renderStarters(),this._renderPrechat(),this.panel.classList.toggle("hb-open",this.isOpen),this.launcherBtn.setAttribute("aria-expanded",String(this.isOpen))}_shouldShowPrechat(){const e=this.settings.collectVisitorName,t=this.settings.collectVisitorEmail;return e!=="off"||t!=="off"?this.settings.preview?!this.previewPrechatDismissed:!this.visitorIdentity.completed:!1}_renderPrechat(){const e=this._shouldShowPrechat();for(this.prechatEl.classList.toggle("hb-hidden",!e),this.messagesEl.classList.toggle("hb-hidden",e),this.composerEl.classList.toggle("hb-hidden",e);this.prechatEl.firstChild;)this.prechatEl.removeChild(this.prechatEl.firstChild);if(!e)return;const t=this.settings.collectVisitorName,i=this.settings.collectVisitorEmail,n=(this.settings.prechatIntro||"").trim()||w.prechatIntro,r=document.createElement("form");r.className="hb-prechat-card",r.noValidate=!0;const l=document.createElement("p");l.className="hb-prechat-intro",l.setAttribute("dir",g(n)),l.textContent=n,r.appendChild(l);let a=null;if(t!=="off"){const p=document.createElement("div"),u=document.createElement("label");if(u.className="hb-prechat-label",u.textContent=t==="required"?"Name":"Name (optional)",t==="required"){const m=document.createElement("span");m.className="hb-prechat-req",m.textContent="*",u.appendChild(m)}a=document.createElement("input"),a.type="text",a.maxLength=120,a.className="hb-field",a.placeholder="Your name",a.value=this.visitorIdentity.name||"",a.setAttribute("aria-label","Your name"),p.appendChild(u),p.appendChild(a),r.appendChild(p)}let h=null;if(i!=="off"){const p=document.createElement("div"),u=document.createElement("label");if(u.className="hb-prechat-label",u.textContent=i==="required"?"Email":"Email (optional)",i==="required"){const m=document.createElement("span");m.className="hb-prechat-req",m.textContent="*",u.appendChild(m)}h=document.createElement("input"),h.type="email",h.maxLength=255,h.className="hb-field",h.placeholder="you@example.com",h.value=this.visitorIdentity.email||"",h.setAttribute("aria-label","Your email address"),p.appendChild(u),p.appendChild(h),r.appendChild(p)}const o=document.createElement("p");o.className="hb-prechat-error hb-hidden",r.appendChild(o);const c=document.createElement("div");c.className="hb-prechat-actions";const d=document.createElement("button");d.type="submit",d.className="hb-btn hb-btn-primary",d.textContent="Start chatting",c.appendChild(d);const b=(p,u)=>{if(this.visitorIdentity={name:p,email:u,completed:!0},this.settings.preview)this.previewPrechatDismissed=!0;else{const m=this.settings.siteKey||this.settings.demoToken||"default";H(m,this.visitorIdentity)}this._renderPrechat(),setTimeout(()=>this.inputEl.focus(),30)};if(t!=="required"&&i!=="required"){const p=document.createElement("button");p.type="button",p.className="hb-btn",p.textContent="Skip & start chatting",p.addEventListener("click",()=>b("","")),c.appendChild(p)}r.appendChild(c),r.addEventListener("submit",p=>{p.preventDefault();const u=a?a.value.trim():"",m=h?h.value.trim():"";if(t==="required"&&!u){o.textContent="Please enter your name.",o.classList.remove("hb-hidden"),a&&a.focus();return}if(i==="required"&&!m){o.textContent="Please enter your email address.",o.classList.remove("hb-hidden"),h&&h.focus();return}if(m&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(m)){o.textContent="Please enter a valid email address.",o.classList.remove("hb-hidden"),h&&h.focus();return}o.classList.add("hb-hidden"),b(u,m)}),this.prechatEl.appendChild(r)}_renderLauncherIcon(){if(this.isOpen){for(;this.launcherBtn.firstChild;)this.launcherBtn.removeChild(this.launcherBtn.firstChild);this.launcherBtn.appendChild(v.close())}else this._renderAvatarInto(this.launcherBtn,v.chat)}_renderStarters(){for(;this.startersEl.firstChild;)this.startersEl.removeChild(this.startersEl.firstChild);const e=this.settings.starterQuestions||[];if(this.hasInteracted||e.length===0){this.startersEl.classList.add("hb-hidden");return}this.startersEl.classList.remove("hb-hidden");for(const t of e.slice(0,3)){const i=document.createElement("button");i.type="button",i.className="hb-chip",i.setAttribute("dir",g(t)),i.textContent=t,i.addEventListener("click",()=>{this.inputEl.value=t,this._handleSend()}),this.startersEl.appendChild(i)}}_createMessageRow(e,t,i={}){const n=document.createElement("div");n.className=`hb-msg-row hb-${e}`;const r=document.createElement("div");if(r.className="hb-bubble",r.setAttribute("dir",g(t)),r.appendChild(_(t,document)),n.appendChild(r),e==="bot"&&Array.isArray(i.sources)&&i.sources.length>0){const l=[];for(const a of i.sources.slice(0,5)){const h=a&&typeof a.url=="string"?y(a.url):null;if(!h)continue;const o=typeof a.title=="string"&&a.title.trim()?a.title.trim():h;l.push({title:o,url:h})}if(l.length>0){const a=document.createElement("div");a.className="hb-sources";for(const h of l){const o=document.createElement("a");o.className="hb-source-pill",o.href=h.url,o.target="_blank",o.rel="noopener noreferrer",o.textContent=h.title,a.appendChild(o)}n.appendChild(a)}}if(e==="bot"&&i.messageId){const l=document.createElement("div");l.className="hb-rate";const a=(h,o,c)=>{const d=document.createElement("button");return d.type="button",d.className="hb-rate-btn",d.setAttribute("aria-label",o),d.setAttribute("title",o),d.setAttribute("aria-pressed","false"),d.appendChild(c()),d.addEventListener("click",()=>{l.querySelectorAll(".hb-rate-btn").forEach(p=>{p.classList.remove("hb-rate-active"),p.setAttribute("aria-pressed","false")}),d.classList.add("hb-rate-active"),d.setAttribute("aria-pressed","true"),this._sendRating(i.messageId,h)}),d};l.appendChild(a(1,"Helpful",v.thumbUp)),l.appendChild(a(-1,"Not helpful",v.thumbDown)),n.appendChild(l)}if(e==="bot"&&i.offerHandoff&&this.settings.handoffEnabled){const l=document.createElement("div");l.className="hb-handoff-prompt";const a=document.createElement("button");a.type="button",a.className="hb-handoff-btn",a.textContent="Email the team",a.addEventListener("click",()=>this._openHandoffForm()),l.appendChild(a),n.appendChild(l)}return n}_scrollToBottom(){this.messagesEl.scrollTop=this.messagesEl.scrollHeight}_showTyping(){if(this.typingEl)return;const e=document.createElement("div");e.className="hb-typing",e.setAttribute("aria-label","Assistant is typing");for(let t=0;t<3;t++){const i=document.createElement("span");i.className="hb-dot",e.appendChild(i)}this.typingEl=e,this.messagesEl.appendChild(e),this._scrollToBottom()}_hideTyping(){this.typingEl&&this.typingEl.parentNode&&this.typingEl.parentNode.removeChild(this.typingEl),this.typingEl=null}async _fetchConfig(){try{const e=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/config`,t=await fetch(e,{method:"GET",headers:{Accept:"application/json"}});if(!t.ok)return;const i=await t.json();i&&typeof i=="object"&&this.updateSettings(i)}catch{}}async _handleSend(){const e=this.inputEl.value.trim();if(!(!e||this.isSending)){this.hasInteracted=!0,this.lastUserMessage=e,this.startersEl.classList.add("hb-hidden"),this.inputEl.value="",this.inputEl.style.height="auto",this.inputEl.setAttribute("dir",g(this.settings.placeholder)),this.messagesEl.appendChild(this._createMessageRow("user",e)),this._scrollToBottom(),this.isSending=!0,this.sendBtn.disabled=!0,this._showTyping();try{const t=await this._sendChatRequest(e);this._hideTyping(),t.conversation_id&&(this.conversationId=t.conversation_id);const i=!!(t.offer_handoff||t.unanswered),n=typeof t.reply=="string"&&t.reply.trim()?t.reply:"Sorry, I could not find an answer right now.";this.messagesEl.appendChild(this._createMessageRow("bot",n,{messageId:t.message_id||null,offerHandoff:i,sources:Array.isArray(t.sources)?t.sources:[]})),this._scrollToBottom()}catch{this._hideTyping(),this.messagesEl.appendChild(this._createMessageRow("bot","Sorry, something went wrong while connecting. Please try again.",{offerHandoff:!0})),this._scrollToBottom()}finally{this.isSending=!1,this.sendBtn.disabled=!1}}}async _sendChatRequest(e){if(this.settings.preview||!this.settings.siteKey&&!this.settings.demoToken)return await new Promise(l=>setTimeout(l,250)),{reply:`Preview reply for **"${e}"** — your live widget will answer using your crawled website pages.`,conversation_id:"preview",message_id:`preview_${Date.now()}`,unanswered:!1,offer_handoff:!1};const i={message:e,session_id:this.sessionId,visitor_session_id:this.sessionId,page_url:window.location.href,page_title:document.title||"",referrer:document.referrer||null,language:navigator.language||null};this.conversationId&&this.conversationId!=="preview"&&(i.conversation_id=this.conversationId),this.visitorIdentity.name&&(i.visitor_name=this.visitorIdentity.name),this.visitorIdentity.email&&(i.visitor_email=this.visitorIdentity.email);let n;this.settings.demoToken?(n=`${this.settings.apiBase}/api/demo/chat`,i.demo_token=this.settings.demoToken):n=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/chat`;const r=await fetch(n,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify(i)});if(!r.ok)throw new Error(`HTTP ${r.status}`);return r.json()}async _sendRating(e,t){if(!(!e||this.settings.preview||!this.settings.siteKey||this.settings.demoToken||String(e).startsWith("preview_")))try{const i=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/messages/${encodeURIComponent(e)}/rate`;await fetch(i,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify({rating:t})})}catch{}}_openHandoffForm(){if(!this.settings.handoffEnabled||this.handoffOpen)return;this.handoffOpen=!0;const e=document.createElement("form");e.className="hb-handoff";const t=document.createElement("div");t.className="hb-handoff-title",t.textContent="Email the team",e.appendChild(t);const i=this.settings.businessHours;if(i&&i.enabled&&typeof i.status_message=="string"&&i.status_message.trim()){const d=document.createElement("div");d.className=`hb-bh-status ${i.is_online?"hb-bh-online":"hb-bh-offline"}`;const b=document.createElement("span");b.className="hb-bh-dot";const p=document.createElement("span");p.setAttribute("dir",g(i.status_message)),p.textContent=i.status_message.trim(),d.appendChild(b),d.appendChild(p),e.appendChild(d)}const n=document.createElement("input");n.type="text",n.className="hb-field",n.placeholder="Your name (optional)",n.value=this.visitorIdentity.name||"",n.setAttribute("aria-label","Your name");const r=document.createElement("input");r.type="email",r.required=!0,r.className="hb-field",r.placeholder="Your email address",r.value=this.visitorIdentity.email||"",r.setAttribute("aria-label","Your email address");const l=document.createElement("textarea");l.rows=3,l.required=!0,l.className="hb-field",l.placeholder="How can we help?",l.value=this.lastUserMessage||"",l.setAttribute("aria-label","Your message");const a=document.createElement("div");a.className="hb-status hb-hidden";const h=document.createElement("div");h.className="hb-handoff-actions";const o=document.createElement("button");o.type="button",o.className="hb-btn",o.textContent="Cancel",o.addEventListener("click",()=>{e.parentNode&&e.parentNode.removeChild(e),this.handoffOpen=!1});const c=document.createElement("button");c.type="submit",c.className="hb-btn hb-btn-primary",c.textContent="Send email",h.appendChild(o),h.appendChild(c),e.appendChild(n),e.appendChild(r),e.appendChild(l),e.appendChild(a),e.appendChild(h),e.addEventListener("submit",async d=>{d.preventDefault();const b=r.value.trim(),p=n.value.trim(),u=l.value.trim();if(!(!b||!u)){c.disabled=!0,a.classList.remove("hb-hidden"),a.textContent="Sending...";try{if(!(this.settings.preview||!this.settings.siteKey||!!this.settings.demoToken)){const D=`${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/handoff`,A=await fetch(D,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify({conversation_id:this.conversationId,visitor_email:b,visitor_name:p,message:u})});if(!A.ok)throw new Error(`HTTP ${A.status}`)}e.parentNode&&e.parentNode.removeChild(e),this.handoffOpen=!1,this.messagesEl.appendChild(this._createMessageRow("bot","Thanks! Your message has been sent to the team. We will get back to you by email soon.")),this._scrollToBottom()}catch{c.disabled=!1,a.textContent="Could not send right now. Please try again."}}}),this.messagesEl.appendChild(e),this._scrollToBottom(),r.focus()}open(){this.isOpen=!0,this.panel.classList.add("hb-open"),this.launcherBtn.setAttribute("aria-expanded","true"),this._renderLauncherIcon(),setTimeout(()=>{if(this._shouldShowPrechat()){const e=this.prechatEl.querySelector("input");e&&e.focus()}else this.inputEl.focus()},50)}close(){this.isOpen=!1,this.panel.classList.remove("hb-open"),this.launcherBtn.setAttribute("aria-expanded","false"),this._renderLauncherIcon()}toggle(){this.isOpen?this.close():this.open()}updateSettings(e={}){const t=C(e),i=t.collectVisitorName!==void 0&&t.collectVisitorName!==this.settings.collectVisitorName||t.collectVisitorEmail!==void 0&&t.collectVisitorEmail!==this.settings.collectVisitorEmail;Object.assign(this.settings,t),this.settings.preview&&i&&(this.previewPrechatDismissed=!1),this._applySettings()}destroy(){document.removeEventListener("keydown",this._onKeyDown),this.host&&this.host.parentNode&&this.host.parentNode.removeChild(this.host)}}let f=null;function R(s){return{mount(e={}){f&&(f.destroy(),f=null);const t=C(e),i=O(t.apiBase,s);return f=new P({...t,apiBase:i}),f},open(){f&&f.open()},close(){f&&f.close()},toggle(){f&&f.toggle()},updateSettings(e={}){f&&f.updateSettings(e)},destroy(){f&&(f.destroy(),f=null)}}}function $(){if(typeof window>"u"||typeof document>"u")return;const s=document.currentScript||document.querySelector("script[data-site], script[data-demo-token]"),e=R(s);if(window.HelpKiwi=e,window.HelpBubble=e,!s)return;const t=s.getAttribute("data-site")||"",i=s.getAttribute("data-demo-token")||"",n=s.getAttribute("data-api-base")||"";if(!t&&!i)return;const r=()=>{e.mount({siteKey:t,demoToken:i,apiBase:n})};document.readyState==="loading"?document.addEventListener("DOMContentLoaded",r,{once:!0}):r()}$()})();
