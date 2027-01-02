import { detectDirection, isSafeHttpUrl, renderSafeContent } from './formatter.js';
import { getWidgetStyles } from './styles.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

const DEFAULTS = {
    siteKey: '',
    apiBase: '',
    demoToken: '',
    preview: false,
    container: null,
    open: false,
    name: 'HelpKiwi',
    accentColor: '#6dbb1a',
    accentTextColor: '',
    theme: 'auto',
    position: 'bottom-right',
    greeting: 'Hi! How can I help you today?',
    starterQuestions: [],
    showBadge: true,
    handoffEnabled: true,
    csatEnabled: true,
    avatarUrl: '',
    placeholder: 'Ask a question...',
    collectVisitorName: 'off',
    collectVisitorEmail: 'off',
    prechatIntro: 'Before we start, tell us a bit about yourself.',
    businessHours: null,
};

function createSvgIcon(paths, size = 20) {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('width', String(size));
    svg.setAttribute('height', String(size));
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    for (const d of paths) {
        const path = document.createElementNS(SVG_NS, 'path');
        path.setAttribute('d', d);
        svg.appendChild(path);
    }
    return svg;
}

const ICONS = {
    assistant: () => createSvgIcon([
        'M10 4Q11 12 19 13Q11 14 10 22Q9 14 1 13Q9 12 10 4Z',
        'M19 2v6M16 5h6',
    ]),
    chat: () =>
        createSvgIcon([
            'M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z',
        ], 24),
    close: () => createSvgIcon(['M18 6L6 18', 'M6 6l12 12'], 18),
    send: () => createSvgIcon(['M22 2L11 13', 'M22 2l-7 20-4-9-9-4 20-7z'], 18),
    mail: () =>
        createSvgIcon([
            'M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z',
            'M22 6l-10 7L2 6',
        ], 17),
    thumbUp: () =>
        createSvgIcon([
            'M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z',
            'M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3',
        ], 13),
    thumbDown: () =>
        createSvgIcon([
            'M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3H10z',
            'M17 2h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17',
        ], 13),
};

function normalizeOptions(raw = {}) {
    const merged =
        raw && typeof raw.widget_settings === 'object' && raw.widget_settings !== null
            ? { ...raw.widget_settings, ...raw }
            : raw || {};
    const out = {};
    const map = [
        ['siteKey', 'site_key'],
        ['apiBase', 'api_base'],
        ['demoToken', 'demo_token'],
        ['preview', 'preview'],
        ['container', 'container'],
        ['open', 'open'],
        ['name', 'name'],
        ['accentColor', 'accent_color'],
        ['accentTextColor', 'accent_text_color'],
        ['theme', 'theme'],
        ['position', 'position'],
        ['greeting', 'greeting'],
        ['starterQuestions', 'starter_questions'],
        ['showBadge', 'show_badge'],
        ['handoffEnabled', 'handoff_enabled'],
        ['csatEnabled', 'csat_enabled'],
        ['avatarUrl', 'avatar_url'],
        ['placeholder', 'placeholder'],
        ['collectVisitorName', 'collect_visitor_name'],
        ['collectVisitorEmail', 'collect_visitor_email'],
        ['prechatIntro', 'prechat_intro'],
        ['businessHours', 'business_hours'],
    ];

    for (const [camel, snake] of map) {
        if (merged[camel] !== undefined) {
            out[camel] = merged[camel];
        } else if (merged[snake] !== undefined) {
            out[camel] = merged[snake];
        }
    }

    if (out.starterQuestions !== undefined) {
        out.starterQuestions = Array.isArray(out.starterQuestions)
            ? out.starterQuestions.filter((q) => typeof q === 'string' && q.trim()).slice(0, 3)
            : [];
    }

    for (const field of ['collectVisitorName', 'collectVisitorEmail']) {
        if (out[field] !== undefined && !['off', 'optional', 'required'].includes(out[field])) {
            out[field] = 'off';
        }
    }

    return out;
}

function loadVisitorIdentity(scope) {
    try {
        const raw = window.sessionStorage.getItem(`hk_visitor_${scope || 'default'}`);
        if (!raw) return { name: '', email: '', completed: false };
        const parsed = JSON.parse(raw);
        return {
            name: typeof parsed?.name === 'string' ? parsed.name : '',
            email: typeof parsed?.email === 'string' ? parsed.email : '',
            completed: Boolean(parsed?.completed),
        };
    } catch {
        return { name: '', email: '', completed: false };
    }
}

function saveVisitorIdentity(scope, identity) {
    try {
        window.sessionStorage.setItem(
            `hk_visitor_${scope || 'default'}`,
            JSON.stringify({
                name: identity.name || '',
                email: identity.email || '',
                completed: Boolean(identity.completed),
            })
        );
    } catch {
        // ignore storage errors
    }
}

function getOrCreateSessionId(scope) {
    const key = `hk_session_${scope || 'default'}`;
    try {
        const existing = window.sessionStorage.getItem(key);
        if (existing) return existing;
        const fresh =
            typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
                ? crypto.randomUUID()
                : `hk_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 10)}`;
        window.sessionStorage.setItem(key, fresh);
        return fresh;
    } catch {
        return `hk_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 10)}`;
    }
}

function sanitizeColor(color, fallback = '#2563eb') {
    if (typeof color !== 'string') return fallback;
    const trimmed = color.trim();
    return /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(trimmed) ? trimmed : fallback;
}

function resolveApiBase(explicitBase, scriptEl) {
    if (explicitBase && typeof explicitBase === 'string') {
        return explicitBase.replace(/\/+$/, '');
    }
    if (scriptEl && scriptEl.src) {
        try {
            return new URL(scriptEl.src, window.location.href).origin;
        } catch {
            // fall through
        }
    }
    return window.location.origin;
}

class HelpKiwiInstance {
    constructor(options = {}) {
        this.settings = { ...DEFAULTS, ...normalizeOptions(options) };
        this.isOpen = Boolean(this.settings.open);
        this.isSending = false;
        this.hasInteracted = false;
        this.aiRepliesCount = 0;
        this.conversationId = null;
        this.lastUserMessage = '';
        this.handoffOpen = false;
        this.csatPromptOpen = false;
        this.csatDismissed = false;
        this.csatCardEl = null;
        this.previewPrechatDismissed = false;
        const storageScope = this.settings.siteKey || this.settings.demoToken || 'preview';
        this.sessionId = getOrCreateSessionId(storageScope);
        this.visitorIdentity = this.settings.preview
            ? { name: '', email: '', completed: false }
            : loadVisitorIdentity(storageScope);

        this.host = document.createElement('div');
        this.host.setAttribute('data-helpkiwi-host', 'true');
        this.shadow = this.host.attachShadow({ mode: 'open' });

        this._buildDom();
        this._applySettings();

        const target = this.settings.container || document.body;
        target.appendChild(this.host);

        if (this.settings.siteKey && !this.settings.demoToken && !this.settings.preview) {
            this.root.classList.add('hb-hidden');
            this._fetchConfig();
        }
    }

    _buildDom() {
        const style = document.createElement('style');
        style.textContent = getWidgetStyles();
        this.shadow.appendChild(style);

        this.root = document.createElement('div');
        this.root.className = 'hb-root';

        // Chat Panel
        this.panel = document.createElement('section');
        this.panel.className = 'hb-panel';
        this.panel.setAttribute('role', 'dialog');
        this.panel.setAttribute('aria-label', 'HelpKiwi Chat');

        // Header
        const header = document.createElement('header');
        header.className = 'hb-header';

        const headerInfo = document.createElement('div');
        headerInfo.className = 'hb-header-info';

        this.avatarEl = document.createElement('div');
        this.avatarEl.className = 'hb-avatar';

        const titleWrap = document.createElement('div');
        titleWrap.className = 'hb-title-wrap';

        this.titleEl = document.createElement('div');
        this.titleEl.className = 'hb-title';

        const subEl = document.createElement('div');
        subEl.className = 'hb-subtitle';
        const dotEl = document.createElement('span');
        dotEl.className = 'hb-ai-dot';
        dotEl.setAttribute('aria-hidden', 'true');
        const subText = document.createElement('span');
        subText.textContent = 'AI Assistant';
        subEl.appendChild(dotEl);
        subEl.appendChild(subText);

        titleWrap.appendChild(this.titleEl);
        titleWrap.appendChild(subEl);

        headerInfo.appendChild(this.avatarEl);
        headerInfo.appendChild(titleWrap);

        const headerActions = document.createElement('div');
        headerActions.className = 'hb-header-actions';

        this.handoffHeaderBtn = document.createElement('button');
        this.handoffHeaderBtn.type = 'button';
        this.handoffHeaderBtn.className = 'hb-icon-btn';
        this.handoffHeaderBtn.setAttribute('aria-label', 'Email the team');
        this.handoffHeaderBtn.setAttribute('title', 'Email the team');
        this.handoffHeaderBtn.appendChild(ICONS.mail());
        this.handoffHeaderBtn.addEventListener('click', () => this._openHandoffForm());

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'hb-icon-btn';
        closeBtn.setAttribute('aria-label', 'Close chat');
        closeBtn.appendChild(ICONS.close());
        closeBtn.addEventListener('click', () => this.close());

        headerActions.appendChild(this.handoffHeaderBtn);
        headerActions.appendChild(closeBtn);

        header.appendChild(headerInfo);
        header.appendChild(headerActions);

        // Pre-chat visitor identity container
        this.prechatEl = document.createElement('div');
        this.prechatEl.className = 'hb-prechat hb-hidden';

        // Messages area
        this.messagesEl = document.createElement('div');
        this.messagesEl.className = 'hb-messages';
        this.messagesEl.setAttribute('aria-live', 'polite');

        // Greeting bubble + starter chips container
        this.greetingRow = this._createMessageRow('bot', this.settings.greeting);
        this.messagesEl.appendChild(this.greetingRow);

        this.startersEl = document.createElement('div');
        this.startersEl.className = 'hb-starters';
        this.messagesEl.appendChild(this.startersEl);

        // Composer
        const composer = document.createElement('form');
        this.composerEl = composer;
        composer.className = 'hb-composer';
        composer.addEventListener('submit', (e) => {
            e.preventDefault();
            this._handleSend();
        });

        this.inputEl = document.createElement('textarea');
        this.inputEl.className = 'hb-input';
        this.inputEl.rows = 1;
        this.inputEl.setAttribute('aria-label', 'Type your message');
        this.inputEl.addEventListener('input', () => {
            this.inputEl.setAttribute(
                'dir',
                detectDirection(this.inputEl.value || this.settings.placeholder)
            );
            this.inputEl.style.height = 'auto';
            this.inputEl.style.height = `${Math.min(this.inputEl.scrollHeight, 96)}px`;
        });
        this.inputEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this._handleSend();
            }
        });

        this.sendBtn = document.createElement('button');
        this.sendBtn.type = 'submit';
        this.sendBtn.className = 'hb-send-btn';
        this.sendBtn.setAttribute('aria-label', 'Send message');
        this.sendBtn.appendChild(ICONS.send());

        composer.appendChild(this.inputEl);
        composer.appendChild(this.sendBtn);

        // Free-plan badge (inline Kiwi Chat Bubble SVG + green "Kiwi" wordmark, zero innerHTML)
        this.badgeEl = document.createElement('div');
        this.badgeEl.className = 'hb-badge';
        const badgeLink = document.createElement('a');
        badgeLink.href = 'https://helpkiwi.com';
        badgeLink.target = '_blank';
        badgeLink.rel = 'nofollow noopener noreferrer';

        const kiwiLogo = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        kiwiLogo.setAttribute('viewBox', '0 0 64 64');
        kiwiLogo.setAttribute('width', '14');
        kiwiLogo.setAttribute('height', '14');
        kiwiLogo.setAttribute('aria-hidden', 'true');
        kiwiLogo.classList.add('hb-badge-logo');
        const bodyPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        bodyPath.setAttribute('fill', '#9BE02D');
        bodyPath.setAttribute('d', 'M32 1A30 30 0 1 1 19.6 58.32L7.65 62.9Q4.12 64.23 5.44 60.65L9.6 50.96A30 30 0 0 1 32 1Z');
        const core = document.createElementNS('http://www.w3.org/2000/svg', 'ellipse');
        core.setAttribute('cx', '32');
        core.setAttribute('cy', '31');
        core.setAttribute('rx', '9.5');
        core.setAttribute('ry', '8.25');
        core.setAttribute('fill', '#fff');
        const seedsG = document.createElementNS('http://www.w3.org/2000/svg', 'g');
        seedsG.setAttribute('fill', '#101317');
        for (let deg = 0; deg < 360; deg += 45) {
            const sp = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            sp.setAttribute('transform', `rotate(${deg} 32 31)`);
            sp.setAttribute('d', 'M28.3 11.8a3.7 3.7 0 1 1 7.4 0C35.7 13.95 33.28 19.4 32 19.4S28.3 13.95 28.3 11.8Z');
            seedsG.appendChild(sp);
        }
        kiwiLogo.appendChild(bodyPath);
        kiwiLogo.appendChild(core);
        kiwiLogo.appendChild(seedsG);

        const brandSpan = document.createElement('span');
        brandSpan.className = 'hb-badge-brand';
        brandSpan.appendChild(document.createTextNode('Help'));
        const kiwiWord = document.createElement('span');
        kiwiWord.className = 'hb-badge-kiwi';
        kiwiWord.textContent = 'Kiwi';
        brandSpan.appendChild(kiwiWord);

        badgeLink.appendChild(kiwiLogo);
        badgeLink.appendChild(document.createTextNode('Powered by '));
        badgeLink.appendChild(brandSpan);
        badgeLink.appendChild(document.createTextNode(' AI'));
        this.badgeEl.appendChild(badgeLink);

        this.panel.appendChild(header);
        this.panel.appendChild(this.prechatEl);
        this.panel.appendChild(this.messagesEl);
        this.panel.appendChild(composer);
        this.panel.appendChild(this.badgeEl);

        // Launcher button
        this.launcherBtn = document.createElement('button');
        this.launcherBtn.type = 'button';
        this.launcherBtn.className = 'hb-launcher';
        this.launcherBtn.addEventListener('click', () => this.toggle());

        this.root.appendChild(this.panel);
        this.root.appendChild(this.launcherBtn);
        this.shadow.appendChild(this.root);

        this._onKeyDown = (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
            }
        };
        document.addEventListener('keydown', this._onKeyDown);
    }

    _renderAvatarInto(container, fallbackIconFn) {
        while (container.firstChild) {
            container.removeChild(container.firstChild);
        }
        const safeAvatar = isSafeHttpUrl(this.settings.avatarUrl);
        if (safeAvatar) {
            const img = document.createElement('img');
            img.src = safeAvatar;
            img.alt = this.settings.name || 'Assistant';
            container.appendChild(img);
        } else {
            container.appendChild(fallbackIconFn());
        }
    }

    _applySettings() {
        const s = this.settings;
        const accent = sanitizeColor(s.accentColor);
        const accentFg = s.accentTextColor && /^#[0-9a-fA-F]{6}$/.test(String(s.accentTextColor).trim())
            ? String(s.accentTextColor).trim()
            : '#ffffff';
        this.host.style.setProperty('--hb-accent', accent);
        this.root.style.setProperty('--hb-accent', accent);
        this.host.style.setProperty('--hb-accent-fg', accentFg);
        this.root.style.setProperty('--hb-accent-fg', accentFg);

        const theme = ['light', 'dark', 'auto'].includes(s.theme) ? s.theme : 'auto';
        this.root.setAttribute('data-theme', theme);

        this.root.classList.toggle('hb-pos-left', s.position === 'bottom-left');
        this.root.classList.toggle('hb-pos-right', s.position !== 'bottom-left');
        this.root.classList.toggle('hb-inline', Boolean(s.container));

        this.titleEl.textContent = s.name || DEFAULTS.name;
        this._renderAvatarInto(this.avatarEl, ICONS.assistant);
        this._renderLauncherIcon();

        this.handoffHeaderBtn.classList.toggle('hb-hidden', !s.handoffEnabled);
        this.badgeEl.classList.toggle('hb-hidden', s.showBadge === false);

        this.inputEl.placeholder = s.placeholder || DEFAULTS.placeholder;
        this.inputEl.setAttribute(
            'dir',
            detectDirection(this.inputEl.value || this.inputEl.placeholder)
        );

        // Update greeting bubble content
        const greetingBubble = this.greetingRow.querySelector('.hb-bubble');
        if (greetingBubble) {
            while (greetingBubble.firstChild) {
                greetingBubble.removeChild(greetingBubble.firstChild);
            }
            greetingBubble.setAttribute('dir', detectDirection(s.greeting));
            greetingBubble.appendChild(renderSafeContent(s.greeting, document));
        }

        // Update starter chips (visible until first message)
        this._renderStarters();
        this._renderPrechat();

        this.panel.classList.toggle('hb-open', this.isOpen);
        this.launcherBtn.setAttribute('aria-expanded', String(this.isOpen));
    }

    _shouldShowPrechat() {
        const nameMode = this.settings.collectVisitorName;
        const emailMode = this.settings.collectVisitorEmail;
        const enabled = nameMode !== 'off' || emailMode !== 'off';
        if (!enabled) return false;
        if (this.settings.preview) return !this.previewPrechatDismissed;
        return !this.visitorIdentity.completed;
    }

    _renderPrechat() {
        const show = this._shouldShowPrechat();
        this.prechatEl.classList.toggle('hb-hidden', !show);
        this.messagesEl.classList.toggle('hb-hidden', show);
        this.composerEl.classList.toggle('hb-hidden', show);

        while (this.prechatEl.firstChild) {
            this.prechatEl.removeChild(this.prechatEl.firstChild);
        }
        if (!show) return;

        const nameMode = this.settings.collectVisitorName;
        const emailMode = this.settings.collectVisitorEmail;
        const introText = (this.settings.prechatIntro || '').trim() || DEFAULTS.prechatIntro;

        const form = document.createElement('form');
        form.className = 'hb-prechat-card';
        form.noValidate = true;

        const intro = document.createElement('p');
        intro.className = 'hb-prechat-intro';
        intro.setAttribute('dir', detectDirection(introText));
        intro.textContent = introText;
        form.appendChild(intro);

        let nameInput = null;
        if (nameMode !== 'off') {
            const wrap = document.createElement('div');
            const label = document.createElement('label');
            label.className = 'hb-prechat-label';
            label.textContent = nameMode === 'required' ? 'Name' : 'Name (optional)';
            if (nameMode === 'required') {
                const req = document.createElement('span');
                req.className = 'hb-prechat-req';
                req.textContent = '*';
                label.appendChild(req);
            }
            nameInput = document.createElement('input');
            nameInput.type = 'text';
            nameInput.maxLength = 120;
            nameInput.className = 'hb-field';
            nameInput.placeholder = 'Your name';
            nameInput.value = this.visitorIdentity.name || '';
            nameInput.setAttribute('aria-label', 'Your name');
            wrap.appendChild(label);
            wrap.appendChild(nameInput);
            form.appendChild(wrap);
        }

        let emailInput = null;
        if (emailMode !== 'off') {
            const wrap = document.createElement('div');
            const label = document.createElement('label');
            label.className = 'hb-prechat-label';
            label.textContent = emailMode === 'required' ? 'Email' : 'Email (optional)';
            if (emailMode === 'required') {
                const req = document.createElement('span');
                req.className = 'hb-prechat-req';
                req.textContent = '*';
                label.appendChild(req);
            }
            emailInput = document.createElement('input');
            emailInput.type = 'email';
            emailInput.maxLength = 255;
            emailInput.className = 'hb-field';
            emailInput.placeholder = 'you@example.com';
            emailInput.value = this.visitorIdentity.email || '';
            emailInput.setAttribute('aria-label', 'Your email address');
            wrap.appendChild(label);
            wrap.appendChild(emailInput);
            form.appendChild(wrap);
        }

        const errorEl = document.createElement('p');
        errorEl.className = 'hb-prechat-error hb-hidden';
        form.appendChild(errorEl);

        const actions = document.createElement('div');
        actions.className = 'hb-prechat-actions';

        const startBtn = document.createElement('button');
        startBtn.type = 'submit';
        startBtn.className = 'hb-btn hb-btn-primary';
        startBtn.textContent = 'Start chatting';
        actions.appendChild(startBtn);

        const finishPrechat = (name, email) => {
            this.visitorIdentity = { name, email, completed: true };
            if (this.settings.preview) {
                this.previewPrechatDismissed = true;
            } else {
                const scope = this.settings.siteKey || this.settings.demoToken || 'default';
                saveVisitorIdentity(scope, this.visitorIdentity);
            }
            this._renderPrechat();
            setTimeout(() => this.inputEl.focus(), 30);
        };

        if (nameMode !== 'required' && emailMode !== 'required') {
            const skipBtn = document.createElement('button');
            skipBtn.type = 'button';
            skipBtn.className = 'hb-btn';
            skipBtn.textContent = 'Skip & start chatting';
            skipBtn.addEventListener('click', () => finishPrechat('', ''));
            actions.appendChild(skipBtn);
        }

        form.appendChild(actions);

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const nameVal = nameInput ? nameInput.value.trim() : '';
            const emailVal = emailInput ? emailInput.value.trim() : '';

            if (nameMode === 'required' && !nameVal) {
                errorEl.textContent = 'Please enter your name.';
                errorEl.classList.remove('hb-hidden');
                if (nameInput) nameInput.focus();
                return;
            }
            if (emailMode === 'required' && !emailVal) {
                errorEl.textContent = 'Please enter your email address.';
                errorEl.classList.remove('hb-hidden');
                if (emailInput) emailInput.focus();
                return;
            }
            if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                errorEl.textContent = 'Please enter a valid email address.';
                errorEl.classList.remove('hb-hidden');
                if (emailInput) emailInput.focus();
                return;
            }

            errorEl.classList.add('hb-hidden');
            finishPrechat(nameVal, emailVal);
        });

        this.prechatEl.appendChild(form);
    }

    _renderLauncherIcon() {
        this.launcherBtn.setAttribute('aria-label', this.isOpen ? 'Close chat' : 'Open chat with AI Assistant');
        if (this.isOpen) {
            while (this.launcherBtn.firstChild) {
                this.launcherBtn.removeChild(this.launcherBtn.firstChild);
            }
            this.launcherBtn.appendChild(ICONS.close());
        } else {
            this._renderAvatarInto(this.launcherBtn, ICONS.chat);
        }
    }

    _renderStarters() {
        while (this.startersEl.firstChild) {
            this.startersEl.removeChild(this.startersEl.firstChild);
        }
        const questions = this.settings.starterQuestions || [];
        if (this.hasInteracted || questions.length === 0) {
            this.startersEl.classList.add('hb-hidden');
            return;
        }
        this.startersEl.classList.remove('hb-hidden');
        for (const q of questions.slice(0, 3)) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'hb-chip';
            btn.setAttribute('dir', detectDirection(q));
            btn.textContent = q;
            btn.addEventListener('click', () => {
                this.inputEl.value = q;
                this._handleSend();
            });
            this.startersEl.appendChild(btn);
        }
    }

    _createMessageRow(role, text, options = {}) {
        const row = document.createElement('div');
        row.className = `hb-msg-row hb-${role}`;

        const bubble = document.createElement('div');
        bubble.className = 'hb-bubble';
        bubble.setAttribute('dir', detectDirection(text));
        bubble.appendChild(renderSafeContent(text, document));
        row.appendChild(bubble);

        if (role === 'bot' && Array.isArray(options.sources) && options.sources.length > 0) {
            const validSources = [];
            for (const src of options.sources.slice(0, 5)) {
                const safeUrl = src && typeof src.url === 'string' ? isSafeHttpUrl(src.url) : null;
                if (!safeUrl) continue;
                const title =
                    typeof src.title === 'string' && src.title.trim() ? src.title.trim() : safeUrl;
                validSources.push({ title, url: safeUrl });
            }
            if (validSources.length > 0) {
                const sourcesWrap = document.createElement('div');
                sourcesWrap.className = 'hb-sources';
                for (const src of validSources) {
                    const link = document.createElement('a');
                    link.className = 'hb-source-pill';
                    link.href = src.url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = src.title;
                    sourcesWrap.appendChild(link);
                }
                row.appendChild(sourcesWrap);
            }
        }

        if (role === 'bot' && options.messageId) {
            const rateWrap = document.createElement('div');
            rateWrap.className = 'hb-rate';

            const makeRateBtn = (val, label, iconFn) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'hb-rate-btn';
                btn.setAttribute('aria-label', label);
                btn.setAttribute('title', label);
                btn.setAttribute('aria-pressed', 'false');
                btn.appendChild(iconFn());
                btn.addEventListener('click', () => {
                    const buttons = rateWrap.querySelectorAll('.hb-rate-btn');
                    buttons.forEach((b) => {
                        b.classList.remove('hb-rate-active');
                        b.setAttribute('aria-pressed', 'false');
                    });
                    btn.classList.add('hb-rate-active');
                    btn.setAttribute('aria-pressed', 'true');
                    this._sendRating(options.messageId, val);
                });
                return btn;
            };

            rateWrap.appendChild(makeRateBtn(1, 'Helpful', ICONS.thumbUp));
            rateWrap.appendChild(makeRateBtn(-1, 'Not helpful', ICONS.thumbDown));
            row.appendChild(rateWrap);
        }

        if (role === 'bot' && options.offerHandoff && this.settings.handoffEnabled) {
            const wrap = document.createElement('div');
            wrap.className = 'hb-handoff-prompt';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'hb-handoff-btn';
            btn.textContent = 'Email the team';
            btn.addEventListener('click', () => this._openHandoffForm());
            wrap.appendChild(btn);
            row.appendChild(wrap);
        }

        return row;
    }

    _scrollToBottom() {
        this.messagesEl.scrollTop = this.messagesEl.scrollHeight;
    }

    _showTyping() {
        if (this.typingEl) return;
        const el = document.createElement('div');
        el.className = 'hb-typing';
        el.setAttribute('aria-label', 'Assistant is typing');
        for (let i = 0; i < 3; i++) {
            const dot = document.createElement('span');
            dot.className = 'hb-dot';
            el.appendChild(dot);
        }
        this.typingEl = el;
        this.messagesEl.appendChild(el);
        this._scrollToBottom();
    }

    _hideTyping() {
        if (this.typingEl && this.typingEl.parentNode) {
            this.typingEl.parentNode.removeChild(this.typingEl);
        }
        this.typingEl = null;
    }

    async _fetchConfig() {
        try {
            const url = `${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/config`;
            const res = await fetch(url, {
                method: 'GET',
                headers: { Accept: 'application/json' },
            });
            if (res.status === 403 || res.status === 404) {
                // Site is paused, deleted, or on an unauthorized domain — remove cleanly without flashing
                this.destroy();
                return;
            }
            if (!res.ok) return;
            const data = await res.json();
            if (data && typeof data === 'object') {
                this.updateSettings(data);
            }
            this.root.classList.remove('hb-hidden');
        } catch {
            // Silently keep defaults if config endpoint is unreachable
        }
    }

    async _handleSend() {
        const text = this.inputEl.value.trim();
        if (!text || this.isSending) return;

        this.hasInteracted = true;
        this.lastUserMessage = text;
        this.startersEl.classList.add('hb-hidden');

        this.inputEl.value = '';
        this.inputEl.style.height = 'auto';
        this.inputEl.setAttribute('dir', detectDirection(this.settings.placeholder));

        this.messagesEl.appendChild(this._createMessageRow('user', text));
        this._scrollToBottom();

        this.isSending = true;
        this.sendBtn.disabled = true;
        this._showTyping();

        try {
            const result = await this._sendChatRequest(text);
            this._hideTyping();

            if (result.conversation_id) {
                this.conversationId = result.conversation_id;
            }
            this.aiRepliesCount += 1;

            const shouldOfferHandoff = Boolean(result.offer_handoff || result.unanswered);
            const replyText =
                typeof result.reply === 'string' && result.reply.trim()
                    ? result.reply
                    : 'Sorry, I could not find an answer right now.';

            this.messagesEl.appendChild(
                this._createMessageRow('bot', replyText, {
                    messageId: result.message_id || null,
                    offerHandoff: shouldOfferHandoff,
                    sources: Array.isArray(result.sources) ? result.sources : [],
                })
            );
            this._scrollToBottom();
        } catch {
            this._hideTyping();
            this.messagesEl.appendChild(
                this._createMessageRow(
                    'bot',
                    'Sorry, something went wrong while connecting. Please try again.',
                    { offerHandoff: true }
                )
            );
            this._scrollToBottom();
        } finally {
            this.isSending = false;
            this.sendBtn.disabled = false;
        }
    }

    async _sendChatRequest(message) {
        const isLocalPreview =
            this.settings.preview || (!this.settings.siteKey && !this.settings.demoToken);

        if (isLocalPreview) {
            await new Promise((r) => setTimeout(r, 250));
            return {
                reply: `Preview reply for **"${message}"** — your live widget will answer using your crawled website pages.`,
                conversation_id: 'preview',
                message_id: `preview_${Date.now()}`,
                unanswered: false,
                offer_handoff: false,
            };
        }

        const payload = {
            message,
            session_id: this.sessionId,
            visitor_session_id: this.sessionId,
            page_url: window.location.href,
            page_title: document.title || '',
            referrer: document.referrer || null,
            language: navigator.language || null,
        };
        if (this.conversationId && this.conversationId !== 'preview') {
            payload.conversation_id = this.conversationId;
        }
        if (this.visitorIdentity.name) {
            payload.visitor_name = this.visitorIdentity.name;
        }
        if (this.visitorIdentity.email) {
            payload.visitor_email = this.visitorIdentity.email;
        }

        let url;
        if (this.settings.demoToken) {
            url = `${this.settings.apiBase}/api/demo/chat`;
            payload.demo_token = this.settings.demoToken;
        } else {
            url = `${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/chat`;
        }

        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify(payload),
        });

        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        return res.json();
    }

    async _sendRating(messageId, rating) {
        if (
            !messageId ||
            this.settings.preview ||
            !this.settings.siteKey ||
            Boolean(this.settings.demoToken) ||
            String(messageId).startsWith('preview_')
        ) {
            return;
        }
        try {
            const url = `${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/messages/${encodeURIComponent(messageId)}/rate`;
            await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ rating }),
            });
        } catch {
            // Silently ignore transient rating errors
        }
    }

    _trackHandoffClick() {
        if (this.settings.preview || this.settings.demoToken || !this.settings.siteKey) return;

        try {
            const url = `${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/handoff-click`;
            fetch(url, {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    conversation_id: this.conversationId,
                    session_id: this.sessionId,
                    page_url: window.location.href,
                    page_title: document.title || '',
                }),
            })
                .then((res) => (res.ok ? res.json() : null))
                .then((data) => {
                    if (data && data.conversation_id && !this.conversationId) {
                        this.conversationId = data.conversation_id;
                    }
                })
                .catch(() => {});
        } catch {
            // Silently ignore telemetry errors
        }
    }

    _openHandoffForm() {
        if (!this.settings.handoffEnabled || this.handoffOpen) return;
        this.handoffOpen = true;
        this._trackHandoffClick();

        const form = document.createElement('form');
        form.className = 'hb-handoff';

        const title = document.createElement('div');
        title.className = 'hb-handoff-title';
        title.textContent = 'Email the team';

        form.appendChild(title);

        const bh = this.settings.businessHours;
        if (bh && bh.enabled && typeof bh.status_message === 'string' && bh.status_message.trim()) {
            const bhBanner = document.createElement('div');
            bhBanner.className = `hb-bh-status ${bh.is_online ? 'hb-bh-online' : 'hb-bh-offline'}`;
            const dot = document.createElement('span');
            dot.className = 'hb-bh-dot';
            const msg = document.createElement('span');
            msg.setAttribute('dir', detectDirection(bh.status_message));
            msg.textContent = bh.status_message.trim();
            bhBanner.appendChild(dot);
            bhBanner.appendChild(msg);
            form.appendChild(bhBanner);
        }

        const nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.className = 'hb-field';
        nameInput.placeholder = 'Your name (optional)';
        nameInput.value = this.visitorIdentity.name || '';
        nameInput.setAttribute('aria-label', 'Your name');

        const emailInput = document.createElement('input');
        emailInput.type = 'email';
        emailInput.required = true;
        emailInput.className = 'hb-field';
        emailInput.placeholder = 'Your email address';
        emailInput.value = this.visitorIdentity.email || '';
        emailInput.setAttribute('aria-label', 'Your email address');

        const msgInput = document.createElement('textarea');
        msgInput.rows = 3;
        msgInput.required = true;
        msgInput.className = 'hb-field';
        msgInput.placeholder = 'How can we help?';
        msgInput.value = this.lastUserMessage || '';
        msgInput.setAttribute('aria-label', 'Your message');

        const status = document.createElement('div');
        status.className = 'hb-status hb-hidden';

        const actions = document.createElement('div');
        actions.className = 'hb-handoff-actions';

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'hb-btn';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.addEventListener('click', () => {
            if (form.parentNode) form.parentNode.removeChild(form);
            this.handoffOpen = false;
        });

        const submitBtn = document.createElement('button');
        submitBtn.type = 'submit';
        submitBtn.className = 'hb-btn hb-btn-primary';
        submitBtn.textContent = 'Send email';

        actions.appendChild(cancelBtn);
        actions.appendChild(submitBtn);

        form.appendChild(nameInput);
        form.appendChild(emailInput);
        form.appendChild(msgInput);
        form.appendChild(status);
        form.appendChild(actions);

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const visitor_email = emailInput.value.trim();
            const visitor_name = nameInput.value.trim();
            const message = msgInput.value.trim();
            if (!visitor_email || !message) return;

            submitBtn.disabled = true;
            status.classList.remove('hb-hidden');
            status.textContent = 'Sending...';

            try {
                const isLocal =
                    this.settings.preview || !this.settings.siteKey || Boolean(this.settings.demoToken);

                if (!isLocal) {
                    const url = `${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/handoff`;
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                        },
                        body: JSON.stringify({
                            conversation_id: this.conversationId,
                            visitor_email,
                            visitor_name,
                            message,
                        }),
                    });
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                }

                if (form.parentNode) form.parentNode.removeChild(form);
                this.handoffOpen = false;
                this.messagesEl.appendChild(
                    this._createMessageRow(
                        'bot',
                        'Thanks! Your message has been sent to the team. We will get back to you by email soon.'
                    )
                );
                this._scrollToBottom();
            } catch {
                submitBtn.disabled = false;
                status.textContent = 'Could not send right now. Please try again.';
            }
        });

        this.messagesEl.appendChild(form);
        this._scrollToBottom();
        emailInput.focus();
    }

    open() {
        this.isOpen = true;
        this.panel.classList.add('hb-open');
        this.launcherBtn.setAttribute('aria-expanded', 'true');
        this._renderLauncherIcon();
        setTimeout(() => {
            if (this._shouldShowPrechat()) {
                const firstInput = this.prechatEl.querySelector('input');
                if (firstInput) firstInput.focus();
            } else {
                this.inputEl.focus();
            }
        }, 50);
    }

    _shouldOfferCsat() {
        return (
            Boolean(this.settings.csatEnabled) &&
            !this.settings.preview &&
            !this.settings.demoToken &&
            Boolean(this.settings.siteKey) &&
            Boolean(this.conversationId) &&
            this.aiRepliesCount > 0 &&
            !this.csatDismissed &&
            !this.csatPromptOpen
        );
    }

    _openCsatPrompt() {
        this.csatPromptOpen = true;
        let selected = 0;

        const card = document.createElement('form');
        card.className = 'hb-csat';

        const title = document.createElement('div');
        title.className = 'hb-csat-title';
        title.textContent = 'How helpful was this chat?';
        card.appendChild(title);

        const starsRow = document.createElement('div');
        starsRow.className = 'hb-csat-stars';
        starsRow.setAttribute('role', 'radiogroup');
        starsRow.setAttribute('aria-label', 'Rate this conversation from 1 to 5 stars');

        const starBtns = [];
        const paintStars = (n) => {
            starBtns.forEach((btn, i) => {
                const active = i < n;
                btn.classList.toggle('hb-star-active', active);
                btn.setAttribute('aria-checked', i + 1 === selected ? 'true' : 'false');
            });
        };

        for (let i = 1; i <= 5; i++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'hb-star-btn';
            btn.textContent = '★';
            btn.setAttribute('role', 'radio');
            btn.setAttribute('aria-label', `${i} ${i === 1 ? 'star' : 'stars'}`);
            btn.setAttribute('aria-checked', 'false');
            btn.addEventListener('mouseenter', () => paintStars(i));
            btn.addEventListener('mouseleave', () => paintStars(selected));
            btn.addEventListener('click', () => {
                selected = i;
                paintStars(selected);
                submitBtn.disabled = false;
            });
            starBtns.push(btn);
            starsRow.appendChild(btn);
        }
        card.appendChild(starsRow);

        const commentInput = document.createElement('input');
        commentInput.type = 'text';
        commentInput.maxLength = 500;
        commentInput.className = 'hb-field';
        commentInput.placeholder = 'Anything we can improve? (optional)';
        commentInput.setAttribute('aria-label', 'Optional feedback comment');
        card.appendChild(commentInput);

        const actions = document.createElement('div');
        actions.className = 'hb-handoff-actions';

        const submitBtn = document.createElement('button');
        submitBtn.type = 'submit';
        submitBtn.className = 'hb-btn hb-btn-primary';
        submitBtn.textContent = 'Submit & Close';
        submitBtn.disabled = true;

        const skipBtn = document.createElement('button');
        skipBtn.type = 'button';
        skipBtn.className = 'hb-btn hb-btn-ghost';
        skipBtn.textContent = 'Skip & Close';
        skipBtn.addEventListener('click', () => {
            this.csatDismissed = true;
            this._removeCsatCard();
            this.close(true);
        });

        actions.appendChild(submitBtn);
        actions.appendChild(skipBtn);
        card.appendChild(actions);

        card.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (selected < 1 || selected > 5) return;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending…';
            this.csatDismissed = true;

            try {
                const url = `${this.settings.apiBase}/api/widget/${encodeURIComponent(this.settings.siteKey)}/conversations/${encodeURIComponent(this.conversationId)}/rate`;
                await fetch(url, {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        session_id: this.sessionId,
                        rating: selected,
                        comment: commentInput.value.trim() || null,
                    }),
                });
            } catch {
                // Silently ignore transient rating errors
            }

            title.textContent = 'Thanks for your feedback!';
            starsRow.classList.add('hb-hidden');
            commentInput.classList.add('hb-hidden');
            actions.classList.add('hb-hidden');
            setTimeout(() => {
                this._removeCsatCard();
                this.close(true);
            }, 600);
        });

        this.csatCardEl = card;
        this.messagesEl.appendChild(card);
        this._scrollToBottom();
    }

    _removeCsatCard() {
        this.csatPromptOpen = false;
        if (this.csatCardEl && this.csatCardEl.parentNode) {
            this.csatCardEl.parentNode.removeChild(this.csatCardEl);
        }
        this.csatCardEl = null;
    }

    close(force = false) {
        if (!force && this._shouldOfferCsat()) {
            this._openCsatPrompt();
            return;
        }
        if (this.csatPromptOpen) {
            this.csatDismissed = true;
            this._removeCsatCard();
        }
        this.isOpen = false;
        this.panel.classList.remove('hb-open');
        this.launcherBtn.setAttribute('aria-expanded', 'false');
        this._renderLauncherIcon();
    }

    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    updateSettings(partial = {}) {
        const normalized = normalizeOptions(partial);
        const prechatChanged =
            (normalized.collectVisitorName !== undefined &&
                normalized.collectVisitorName !== this.settings.collectVisitorName) ||
            (normalized.collectVisitorEmail !== undefined &&
                normalized.collectVisitorEmail !== this.settings.collectVisitorEmail);
        Object.assign(this.settings, normalized);
        if (this.settings.preview && prechatChanged) {
            this.previewPrechatDismissed = false;
        }
        this._applySettings();
    }

    destroy() {
        document.removeEventListener('keydown', this._onKeyDown);
        if (this.host && this.host.parentNode) {
            this.host.parentNode.removeChild(this.host);
        }
    }
}

let activeInstance = null;

function createApi(defaultScriptEl) {
    return {
        mount(options = {}) {
            if (activeInstance) {
                activeInstance.destroy();
                activeInstance = null;
            }
            const normalized = normalizeOptions(options);
            const apiBase = resolveApiBase(normalized.apiBase, defaultScriptEl);
            activeInstance = new HelpKiwiInstance({ ...normalized, apiBase });
            return activeInstance;
        },
        open() {
            if (activeInstance) activeInstance.open();
        },
        close() {
            if (activeInstance) activeInstance.close();
        },
        toggle() {
            if (activeInstance) activeInstance.toggle();
        },
        updateSettings(partial = {}) {
            if (activeInstance) activeInstance.updateSettings(partial);
        },
        destroy() {
            if (activeInstance) {
                activeInstance.destroy();
                activeInstance = null;
            }
        },
    };
}

function autoInit() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;

    const scriptEl =
        document.currentScript ||
        document.querySelector('script[data-site], script[data-demo-token]');

    const api = createApi(scriptEl);
    window.HelpKiwi = api;
    window.HelpBubble = api;

    if (!scriptEl) return;

    const siteKey = scriptEl.getAttribute('data-site') || '';
    const demoToken = scriptEl.getAttribute('data-demo-token') || '';
    const apiBase = scriptEl.getAttribute('data-api-base') || '';

    if (!siteKey && !demoToken) return;

    const boot = () => {
        api.mount({ siteKey, demoToken, apiBase });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}

autoInit();
