const THEME_KEY = 'theme';
const COLOR_THEME_KEY = 'helpkiwi_theme';
const LEGACY_COLOR_THEME_KEY = 'helpbubble_theme';
const THEME_CHANGED_EVENT = 'helpkiwi:theme-changed';
const COLOR_THEME_CHANGED_EVENT = 'helpkiwi:color-theme-changed';

export const COLOR_THEME_IDS = ['primary', 'ocean', 'summer', 'purple', 'sunset', 'success'];

let initialized = false;
let mediaQuery = null;
let mediaQueryListener = null;

export function getThemePreference() {
    if (typeof window === 'undefined') {
        return 'system';
    }

    try {
        const stored = window.localStorage.getItem(THEME_KEY);
        if (stored === 'dark' || stored === 'light' || stored === 'system') {
            return stored;
        }
    } catch {
        // ignore storage errors
    }

    return 'system';
}

export function applyThemePreference(preference = getThemePreference()) {
    if (typeof document === 'undefined') {
        return;
    }

    const html = document.documentElement;
    const theme = preference || 'system';

    if (theme === 'dark') {
        html.classList.add('dark');
        return;
    }

    if (theme === 'light') {
        html.classList.remove('dark');
        return;
    }

    const prefersDark =
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-color-scheme: dark)').matches;

    html.classList.toggle('dark', prefersDark);
}

export function setThemePreference(preference) {
    const next = preference === 'dark' || preference === 'light' ? preference : 'system';

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(THEME_KEY, next);
        } catch {
            // ignore storage errors
        }
        window.dispatchEvent(new CustomEvent(THEME_CHANGED_EVENT, { detail: { theme: next } }));
    }

    applyThemePreference(next);
}

export function getColorTheme() {
    return 'success';
}

export function applyColorTheme() {
    if (typeof document === 'undefined') {
        return;
    }

    const html = document.documentElement;
    COLOR_THEME_IDS.forEach((id) => html.classList.remove(`theme-${id}`));
    html.classList.add('theme-success');
}

export function setColorTheme() {
    applyColorTheme();
}

export function initDarkMode() {
    if (initialized) {
        return;
    }

    initialized = true;
    applyThemePreference(getThemePreference());
    applyColorTheme(getColorTheme());

    if (typeof window === 'undefined') {
        return;
    }

    window.addEventListener(THEME_CHANGED_EVENT, (event) => {
        applyThemePreference(event?.detail?.theme);
    });

    window.addEventListener(COLOR_THEME_CHANGED_EVENT, (event) => {
        applyColorTheme(event?.detail?.colorTheme);
    });

    window.addEventListener('storage', (event) => {
        if (event.key === THEME_KEY) {
            applyThemePreference(getThemePreference());
        } else if (event.key === COLOR_THEME_KEY || event.key === LEGACY_COLOR_THEME_KEY) {
            applyColorTheme(getColorTheme());
        }
    });

    if (typeof window.matchMedia === 'function') {
        mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        mediaQueryListener = () => {
            if (getThemePreference() === 'system') {
                applyThemePreference('system');
            }
        };
        mediaQuery.addEventListener('change', mediaQueryListener);
    }
}

export function applyDarkModeFromLocalStorage() {
    applyThemePreference(getThemePreference());
    applyColorTheme(getColorTheme());
}
