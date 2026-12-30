function loadWidgetScript() {
    if (window.HelpKiwi) {
        return Promise.resolve(window.HelpKiwi);
    }

    return new Promise((resolve, reject) => {
        const existing = document.querySelector('script[data-hk-loader="true"]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.HelpKiwi), { once: true });
            existing.addEventListener('error', reject, { once: true });
            return;
        }

        const script = document.createElement('script');
        script.src = '/widget.js';
        script.async = true;
        script.setAttribute('data-hk-loader', 'true');
        script.addEventListener('load', () => resolve(window.HelpKiwi), { once: true });
        script.addEventListener('error', () => reject(new Error('Failed to load widget.js')), { once: true });
        document.body.appendChild(script);
    });
}

const APPEARANCE_LABELS = {
    system: 'System',
    light: 'Light',
    dark: 'Dark',
};

const VALID_COLOR_THEMES = ['primary', 'ocean', 'summer', 'purple', 'sunset', 'success'];

function getStoredTheme() {
    try {
        const stored = localStorage.getItem('theme');
        if (stored === 'dark' || stored === 'light' || stored === 'system') {
            return stored;
        }
    } catch {
        // ignore storage errors
    }
    return 'system';
}

function applyPublicColorTheme() {
    try {
        const html = document.documentElement;
        const stored =
            localStorage.getItem('helpkiwi_theme') ||
            localStorage.getItem('helpbubble_theme') ||
            'primary';
        const colorTheme = VALID_COLOR_THEMES.includes(stored) ? stored : 'primary';
        VALID_COLOR_THEMES.forEach((id) => html.classList.remove(`theme-${id}`));
        html.classList.add(`theme-${colorTheme}`);
    } catch {
        // ignore
    }
}

function applyPublicAppearance(mode = getStoredTheme()) {
    const html = document.documentElement;
    const prefersDark =
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = mode === 'dark' || (mode !== 'light' && prefersDark);
    html.classList.toggle('dark', isDark);

    document.querySelectorAll('[data-appearance-option]').forEach((option) => {
        const value = option.getAttribute('data-appearance-option');
        option.setAttribute('aria-checked', String(value === mode));
    });

    const labelEl = document.querySelector('[data-appearance-label]');
    if (labelEl) {
        labelEl.textContent = APPEARANCE_LABELS[mode] || 'System';
    }

    document.querySelectorAll('[data-appearance-icon]').forEach((icon) => {
        const iconMode = icon.getAttribute('data-appearance-icon');
        icon.classList.toggle('hidden', iconMode !== mode);
    });
}

function initAppearanceMenu() {
    const menu = document.querySelector('[data-appearance-menu]');
    const toggle = menu?.querySelector('[data-appearance-toggle]');
    const dropdown = menu?.querySelector('[data-appearance-dropdown]');

    const closeDropdown = () => {
        if (!dropdown || !toggle) return;
        dropdown.classList.add('hidden');
        toggle.setAttribute('aria-expanded', 'false');
    };

    if (toggle && dropdown) {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = dropdown.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', String(!isHidden));
        });

        document.addEventListener('click', (event) => {
            if (!menu.contains(event.target)) {
                closeDropdown();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeDropdown();
            }
        });
    }

    document.querySelectorAll('[data-appearance-option]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = btn.getAttribute('data-appearance-option') || 'system';
            try {
                localStorage.setItem('theme', next);
            } catch {
                // ignore
            }
            applyPublicAppearance(next);
            closeDropdown();
        });
    });

    applyPublicAppearance(getStoredTheme());
    applyPublicColorTheme();

    window.addEventListener('storage', (event) => {
        if (event.key === 'theme') {
            applyPublicAppearance(getStoredTheme());
        } else if (event.key === 'helpkiwi_theme' || event.key === 'helpbubble_theme') {
            applyPublicColorTheme();
        }
    });

    if (typeof window.matchMedia === 'function') {
        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        mq.addEventListener('change', () => {
            if (getStoredTheme() === 'system') {
                applyPublicAppearance('system');
            }
        });
    }
}

function initMobileMenu() {
    const toggle = document.querySelector('[data-mobile-menu-toggle]');
    const menu = document.querySelector('[data-mobile-menu]');
    if (!toggle || !menu) return;

    toggle.addEventListener('click', () => {
        const isHidden = menu.classList.toggle('hidden');
        toggle.setAttribute('aria-expanded', String(!isHidden));
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const targetId = btn.getAttribute('data-copy-target');
            const el = targetId ? document.getElementById(targetId) : null;
            const text = el ? el.textContent.trim() : btn.getAttribute('data-copy-text') || '';
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
                const original = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => {
                    btn.textContent = original;
                }, 1800);
            } catch {
                // Fallback ignored
            }
        });
    });
}

function initContactReveal() {
    const trigger = document.querySelector('[data-reveal-email]');
    const output = document.querySelector('[data-revealed-email]');
    if (!trigger || !output) return;

    trigger.addEventListener('click', () => {
        const u = trigger.getAttribute('data-u') || '';
        const d = trigger.getAttribute('data-d') || '';
        if (!u || !d) return;

        try {
            const email = `${atob(u)}@${atob(d)}`;
            output.textContent = '';

            const link = document.createElement('a');
            link.href = `mailto:${email}`;
            link.textContent = email;
            link.className = 'font-semibold text-blue-600 underline hover:text-blue-700';

            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.textContent = 'Copy';
            copyBtn.className = 'ml-3 rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50';
            copyBtn.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(email);
                    copyBtn.textContent = 'Copied!';
                    setTimeout(() => {
                        copyBtn.textContent = 'Copy';
                    }, 1800);
                } catch {
                    // ignore
                }
            });

            output.appendChild(link);
            output.appendChild(copyBtn);
            output.classList.remove('hidden');
            trigger.classList.add('hidden');
        } catch {
            output.textContent = 'Unable to reveal email address.';
            output.classList.remove('hidden');
        }
    });
}

function initLiveHeroDemo() {
    const form = document.querySelector('[data-demo-form]');
    if (!form) return;

    const urlInput = form.querySelector('[data-demo-url]');
    const submitBtn = form.querySelector('[data-demo-submit]');
    const statusBox = document.querySelector('[data-demo-status]');
    const errorBox = document.querySelector('[data-demo-error]');
    const resultBox = document.querySelector('[data-demo-result]');
    const titleEl = document.querySelector('[data-demo-title]');
    const pagesCountEl = document.querySelector('[data-demo-pages-count]');
    const tokensCountEl = document.querySelector('[data-demo-tokens-count]');
    const pagesListEl = document.querySelector('[data-demo-pages-list]');
    const openChatBtn = document.querySelector('[data-demo-open-chat]');

    let activeDemoToken = null;

    if (openChatBtn) {
        openChatBtn.addEventListener('click', () => {
            if (window.HelpKiwi) {
                window.HelpKiwi.open();
            }
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        let rawUrl = (urlInput?.value || '').trim();
        if (!rawUrl) return;

        if (!/^https?:\/\//i.test(rawUrl)) {
            rawUrl = `https://${rawUrl}`;
            if (urlInput) urlInput.value = rawUrl;
        }

        errorBox?.classList.add('hidden');
        resultBox?.classList.add('hidden');
        statusBox?.classList.remove('hidden');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.dataset.originalText = submitBtn.textContent || 'Build My Widget';
            submitBtn.textContent = 'Crawling...';
        }

        try {
            const response = await fetch('/api/demo/crawl', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ url: rawUrl }),
            });

            const data = await response.json();

            if (!response.ok) {
                const msg =
                    data?.errors?.url?.[0] ||
                    data?.message ||
                    'Could not crawl that URL. Please try a public https:// website.';
                throw new Error(msg);
            }

            activeDemoToken = data.demo_token;
            const siteTitle = data.site_title || rawUrl;

            if (titleEl) titleEl.textContent = siteTitle;
            if (pagesCountEl) pagesCountEl.textContent = String(data.pages_crawled ?? 0);
            if (tokensCountEl) tokensCountEl.textContent = Number(data.token_count ?? 0).toLocaleString();

            if (pagesListEl) {
                pagesListEl.textContent = '';
                (data.pages || []).slice(0, 5).forEach((page) => {
                    const li = document.createElement('li');
                    li.className = 'truncate text-xs text-slate-600';
                    li.textContent = `${page.title || page.url} — ${page.url}`;
                    pagesListEl.appendChild(li);
                });
            }

            statusBox?.classList.add('hidden');
            resultBox?.classList.remove('hidden');

            const hb = await loadWidgetScript();
            if (hb && activeDemoToken) {
                hb.mount({
                    demoToken: activeDemoToken,
                    name: `${siteTitle} Assistant`,
                    greeting: `Hi! I just read ${data.pages_crawled} page(s) from ${siteTitle}. Ask me anything about this website!`,
                    starterQuestions: [
                        'What does this website offer?',
                        'How can I get in touch or get started?',
                    ],
                    accentColor: '#2563EB',
                    theme: 'light',
                    position: 'bottom-right',
                    open: true,
                });
            }
        } catch (err) {
            statusBox?.classList.add('hidden');
            if (errorBox) {
                errorBox.textContent = err?.message || 'Unable to crawl that website right now.';
                errorBox.classList.remove('hidden');
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = submitBtn.dataset.originalText || 'Build My Widget';
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initAppearanceMenu();
    initMobileMenu();
    initCopyButtons();
    initContactReveal();
    initLiveHeroDemo();
});
