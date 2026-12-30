const RTL_REGEX = /[\u0590-\u05FF\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/;

const INLINE_TOKEN_REGEX =
    /`([^`\n]+)`|\*\*([^*\n]+)\*\*|(?<!\*)\*([^*\n]+)\*(?!\*)|\[([^\]\n]+)\]\(([^)\s]+)\)|(https?:\/\/[^\s<>()]+)/g;

const TRAILING_PUNCT_REGEX = /[.,!?;:]+$/;
const HEADING_REGEX = /^(#{1,4})\s+(.+)$/;
const UL_ITEM_REGEX = /^\s*[-*•]\s+(.+)$/;
const OL_ITEM_REGEX = /^\s*\d+[.)]\s+(.+)$/;
const FENCE_REGEX = /^```/;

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

        const [, codeText, boldText, italicText, linkLabel, linkHref, bareUrl] = match;

        if (codeText !== undefined) {
            const codeEl = doc.createElement('code');
            codeEl.textContent = codeText;
            parent.appendChild(codeEl);
        } else if (boldText !== undefined) {
            const strongEl = doc.createElement('strong');
            strongEl.textContent = boldText;
            parent.appendChild(strongEl);
        } else if (italicText !== undefined) {
            const emEl = doc.createElement('em');
            emEl.textContent = italicText;
            parent.appendChild(emEl);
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
 * Strictly XSS-safe DOM Markdown renderer. Never uses innerHTML.
 * Supports headings (#..####), bullet lists (- / *), numbered lists (1.),
 * fenced code blocks (```), paragraphs, line breaks, **bold**, *italic*,
 * `inline code`, and validated http:// or https:// links.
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

    const lines = normalized.split('\n');
    let i = 0;

    while (i < lines.length) {
        const line = lines[i];

        if (!line.trim()) {
            i++;
            continue;
        }

        // Fenced code block
        if (FENCE_REGEX.test(line.trim())) {
            i++;
            const codeLines = [];
            while (i < lines.length && !FENCE_REGEX.test(lines[i].trim())) {
                codeLines.push(lines[i]);
                i++;
            }
            if (i < lines.length) {
                i++;
            }
            const pre = doc.createElement('pre');
            const code = doc.createElement('code');
            code.textContent = codeLines.join('\n');
            pre.appendChild(code);
            fragment.appendChild(pre);
            continue;
        }

        // Heading (#, ##, ###, ####)
        const headingMatch = line.trim().match(HEADING_REGEX);
        if (headingMatch) {
            const level = headingMatch[1].length <= 2 ? 'h3' : 'h4';
            const h = doc.createElement(level);
            h.className = 'hb-md-h';
            renderInlineLine(headingMatch[2].trim(), h, doc);
            fragment.appendChild(h);
            i++;
            continue;
        }

        // Unordered bullet list (- / *)
        if (UL_ITEM_REGEX.test(line)) {
            const ul = doc.createElement('ul');
            ul.className = 'hb-md-list';
            while (i < lines.length && UL_ITEM_REGEX.test(lines[i])) {
                const m = lines[i].match(UL_ITEM_REGEX);
                const li = doc.createElement('li');
                renderInlineLine(m[1], li, doc);
                ul.appendChild(li);
                i++;
            }
            fragment.appendChild(ul);
            continue;
        }

        // Ordered numbered list (1. / 1))
        if (OL_ITEM_REGEX.test(line)) {
            const ol = doc.createElement('ol');
            ol.className = 'hb-md-list';
            while (i < lines.length && OL_ITEM_REGEX.test(lines[i])) {
                const m = lines[i].match(OL_ITEM_REGEX);
                const li = doc.createElement('li');
                renderInlineLine(m[1], li, doc);
                ol.appendChild(li);
                i++;
            }
            fragment.appendChild(ol);
            continue;
        }

        // Paragraph (consecutive non-block lines)
        const p = doc.createElement('p');
        let lineIdx = 0;
        while (
            i < lines.length &&
            lines[i].trim() !== '' &&
            !FENCE_REGEX.test(lines[i].trim()) &&
            !HEADING_REGEX.test(lines[i].trim()) &&
            !UL_ITEM_REGEX.test(lines[i]) &&
            !OL_ITEM_REGEX.test(lines[i])
        ) {
            if (lineIdx > 0) {
                p.appendChild(doc.createElement('br'));
            }
            renderInlineLine(lines[i], p, doc);
            lineIdx++;
            i++;
        }
        fragment.appendChild(p);
    }

    return fragment;
}
