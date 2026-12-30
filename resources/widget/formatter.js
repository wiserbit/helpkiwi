const RTL_REGEX = /[\u0590-\u05FF\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/;

const INLINE_TOKEN_REGEX =
    /`([^`\n]+)`|\*\*([^*\n]+)\*\*|\[([^\]\n]+)\]\(([^)\s]+)\)|(https?:\/\/[^\s<>()]+)/g;

const TRAILING_PUNCT_REGEX = /[.,!?;:]+$/;

/**
 * Detect text direction: returns 'rtl' if text contains Hebrew, Arabic,
 * Persian, or Urdu characters, otherwise 'ltr'.
 */
export function detectDirection(text) {
    if (typeof text !== 'string' || text.length === 0) {
        return 'ltr';
    }
    return RTL_REGEX.test(text) ? 'rtl' : 'ltr';
}

/**
 * Validate that a URL strictly uses http: or https: protocol.
 * Returns normalized href or null if invalid/unsafe.
 */
export function isSafeHttpUrl(rawUrl) {
    if (typeof rawUrl !== 'string') {
        return null;
    }
    const trimmed = rawUrl.trim();
    if (!trimmed || /[\u0000-\u001F\u007F]/.test(trimmed)) {
        return null;
    }
    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
            return parsed.href;
        }
        return null;
    } catch {
        return null;
    }
}

function appendSafeLink(parent, doc, href, label) {
    const a = doc.createElement('a');
    a.setAttribute('href', href);
    a.setAttribute('target', '_blank');
    a.setAttribute('rel', 'noopener noreferrer');
    a.textContent = label;
    parent.appendChild(a);
}

function renderInlineLine(line, parent, doc) {
    INLINE_TOKEN_REGEX.lastIndex = 0;
    let lastIndex = 0;
    let match;

    while ((match = INLINE_TOKEN_REGEX.exec(line)) !== null) {
        if (match.index > lastIndex) {
            parent.appendChild(doc.createTextNode(line.slice(lastIndex, match.index)));
        }

        const [, codeText, boldText, linkLabel, linkHref, bareUrl] = match;

        if (codeText !== undefined) {
            const codeEl = doc.createElement('code');
            codeEl.textContent = codeText;
            parent.appendChild(codeEl);
        } else if (boldText !== undefined) {
            const strongEl = doc.createElement('strong');
            strongEl.textContent = boldText;
            parent.appendChild(strongEl);
        } else if (linkLabel !== undefined && linkHref !== undefined) {
            const safeHref = isSafeHttpUrl(linkHref);
            if (safeHref) {
                appendSafeLink(parent, doc, safeHref, linkLabel);
            } else {
                parent.appendChild(doc.createTextNode(linkLabel));
            }
        } else if (bareUrl !== undefined) {
            const punctMatch = bareUrl.match(TRAILING_PUNCT_REGEX);
            const trailing = punctMatch ? punctMatch[0] : '';
            const candidate = trailing ? bareUrl.slice(0, -trailing.length) : bareUrl;
            const safeHref = isSafeHttpUrl(candidate);

            if (safeHref) {
                appendSafeLink(parent, doc, safeHref, candidate);
            } else {
                parent.appendChild(doc.createTextNode(candidate));
            }
            if (trailing) {
                parent.appendChild(doc.createTextNode(trailing));
            }
        }

        lastIndex = INLINE_TOKEN_REGEX.lastIndex;
    }

    if (lastIndex < line.length) {
        parent.appendChild(doc.createTextNode(line.slice(lastIndex)));
    }
}

/**
 * Strictly XSS-safe DOM renderer. Never uses innerHTML.
 * Supports paragraphs, line breaks, **bold**, `inline code`, and validated
 * http:// or https:// links. Everything else is escaped via textContent / Text nodes.
 */
export function renderSafeContent(text, doc = typeof document !== 'undefined' ? document : null) {
    if (!doc) {
        throw new Error('A DOM Document instance is required.');
    }

    const fragment = doc.createDocumentFragment();
    if (text === null || text === undefined) {
        return fragment;
    }

    const normalized = String(text).replace(/\r\n?/g, '\n').trim();
    if (!normalized) {
        return fragment;
    }

    const paragraphs = normalized.split(/\n{2,}/);
    for (const para of paragraphs) {
        const p = doc.createElement('p');
        const lines = para.split('\n');
        lines.forEach((line, idx) => {
            if (idx > 0) {
                p.appendChild(doc.createElement('br'));
            }
            renderInlineLine(line, p, doc);
        });
        fragment.appendChild(p);
    }

    return fragment;
}
