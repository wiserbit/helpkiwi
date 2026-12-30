let regionDisplayNames = null;

try {
    if (typeof Intl !== 'undefined' && typeof Intl.DisplayNames === 'function') {
        regionDisplayNames = new Intl.DisplayNames(['en'], { type: 'region' });
    }
} catch {
    regionDisplayNames = null;
}

/**
 * Convert a 2-letter ISO 3166-1 alpha-2 country code (e.g. "US", "IL")
 * into its Unicode regional-indicator flag emoji. Falls back to 🌐.
 */
export function countryFlag(code) {
    if (!code || typeof code !== 'string') {
        return '🌐';
    }

    const normalized = code.trim().toUpperCase();
    if (!/^[A-Z]{2}$/.test(normalized)) {
        return '🌐';
    }

    const first = 0x1f1e6 + (normalized.charCodeAt(0) - 65);
    const second = 0x1f1e6 + (normalized.charCodeAt(1) - 65);

    return String.fromCodePoint(first, second);
}

/**
 * Convert a 2-letter ISO country code into an English region name
 * using Intl.DisplayNames with a safe fallback.
 */
export function countryName(code) {
    if (!code || typeof code !== 'string') {
        return 'Unknown';
    }

    const normalized = code.trim().toUpperCase();
    if (!/^[A-Z]{2}$/.test(normalized)) {
        return 'Unknown';
    }

    if (regionDisplayNames) {
        try {
            const resolved = regionDisplayNames.of(normalized);
            if (resolved) {
                return resolved;
            }
        } catch {
            // Fall through to code
        }
    }

    return normalized;
}

/**
 * Extract a clean hostname from a referrer URL, or return "Direct".
 */
export function referrerHost(url) {
    if (!url || typeof url !== 'string') {
        return 'Direct';
    }

    const trimmed = url.trim();
    if (!trimmed) {
        return 'Direct';
    }

    try {
        const parsed = new URL(trimmed.includes('://') ? trimmed : `https://${trimmed}`);
        const host = parsed.hostname.replace(/^www\./i, '');
        return host || 'Direct';
    } catch {
        return trimmed;
    }
}

/**
 * Format an ISO timestamp into a concise human-friendly relative time string.
 */
export function formatRelativeTime(iso) {
    if (!iso) {
        return '—';
    }

    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return String(iso);
    }

    const diffSeconds = Math.floor((Date.now() - date.getTime()) / 1000);

    if (diffSeconds < 0) {
        return 'just now';
    }
    if (diffSeconds < 45) {
        return 'just now';
    }

    const diffMinutes = Math.floor(diffSeconds / 60);
    if (diffMinutes < 60) {
        return `${diffMinutes}m ago`;
    }

    const diffHours = Math.floor(diffMinutes / 60);
    if (diffHours < 24) {
        return `${diffHours}h ago`;
    }

    const diffDays = Math.floor(diffHours / 24);
    if (diffDays < 7) {
        return `${diffDays}d ago`;
    }

    const diffWeeks = Math.floor(diffDays / 7);
    if (diffDays < 30) {
        return `${diffWeeks}w ago`;
    }

    try {
        const sameYear = date.getFullYear() === new Date().getFullYear();
        return new Intl.DateTimeFormat(undefined, {
            month: 'short',
            day: 'numeric',
            ...(sameYear ? {} : { year: 'numeric' }),
        }).format(date);
    } catch {
        return date.toLocaleDateString();
    }
}

/**
 * Format an ISO timestamp into a full localized date & time string.
 */
export function formatDateTime(iso) {
    if (!iso) {
        return '—';
    }

    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return String(iso);
    }

    try {
        return new Intl.DateTimeFormat(undefined, {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(date);
    } catch {
        return date.toLocaleString();
    }
}

/**
 * Return a clean display label for a device_type value.
 */
export function deviceLabel(deviceType) {
    const normalized = String(deviceType || '').trim().toLowerCase();
    if (normalized === 'desktop') return 'Desktop';
    if (normalized === 'mobile') return 'Mobile';
    if (normalized === 'tablet') return 'Tablet';
    if (normalized === 'bot') return 'Bot';
    return 'Unknown';
}
