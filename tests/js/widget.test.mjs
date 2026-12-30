import test from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';
import { detectDirection, isSafeHttpUrl, renderSafeContent } from '../../resources/widget/formatter.js';

const ROOT = fileURLToPath(new URL('../..', import.meta.url));
const WIDGET_BUNDLE_PATH = `${ROOT}/public/widget.js`;

/**
 * Minimal DOM Document mock for strictly testing DOM node creation without innerHTML.
 */
function createMockDocument() {
    class MockNode {
        constructor(nodeType, tagName = null, nodeValue = null) {
            this.nodeType = nodeType;
            this.tagName = tagName ? tagName.toLowerCase() : null;
            this.nodeValue = nodeValue;
            this.attributes = new Map();
            this.childNodes = [];
        }
        appendChild(child) {
            if (child.nodeType === 11) {
                for (const nested of child.childNodes) {
                    this.childNodes.push(nested);
                }
                child.childNodes = [];
            } else {
                this.childNodes.push(child);
            }
            return child;
        }
        setAttribute(name, value) {
            this.attributes.set(String(name).toLowerCase(), String(value));
        }
        getAttribute(name) {
            return this.attributes.get(String(name).toLowerCase()) ?? null;
        }
        set textContent(val) {
            this.childNodes = [new MockNode(3, null, String(val))];
        }
        get textContent() {
            if (this.nodeType === 3) return this.nodeValue ?? '';
            return this.childNodes.map((c) => c.textContent).join('');
        }
    }

    return {
        createDocumentFragment: () => new MockNode(11),
        createElement: (tag) => new MockNode(1, tag),
        createTextNode: (text) => new MockNode(3, null, String(text)),
    };
}

function walkElements(node, out = []) {
    if (node.nodeType === 1) {
        out.push(node);
    }
    for (const child of node.childNodes || []) {
        walkElements(child, out);
    }
    return out;
}

test('detectDirection detects RTL for Hebrew, Arabic, Persian, and Urdu', () => {
    assert.equal(detectDirection('שלום עולם'), 'rtl');
    assert.equal(detectDirection('Hello שלום'), 'rtl');
    assert.equal(detectDirection('مرحبا بكم في المساعد'), 'rtl');
    assert.equal(detectDirection('سلام دنیا'), 'rtl');
    assert.equal(detectDirection('خوش آمدید'), 'rtl');
});

test('detectDirection detects LTR for English, numbers, and empty values', () => {
    assert.equal(detectDirection('Hello, how can I help you today?'), 'ltr');
    assert.equal(detectDirection('12345 !@#$%'), 'ltr');
    assert.equal(detectDirection(''), 'ltr');
    assert.equal(detectDirection(null), 'ltr');
    assert.equal(detectDirection(undefined), 'ltr');
});

test('isSafeHttpUrl allows only http: and https: URLs', () => {
    assert.equal(isSafeHttpUrl('https://helpkiwi.com/docs'), 'https://helpkiwi.com/docs');
    assert.equal(isSafeHttpUrl('http://example.com'), 'http://example.com/');
    assert.equal(isSafeHttpUrl('javascript:alert(1)'), null);
    assert.equal(isSafeHttpUrl('JAVASCRIPT:alert(1)'), null);
    assert.equal(isSafeHttpUrl('data:text/html,<script>alert(1)</script>'), null);
    assert.equal(isSafeHttpUrl('vbscript:msgbox(1)'), null);
    assert.equal(isSafeHttpUrl('ftp://example.com/file'), null);
});

test('renderSafeContent neutralizes XSS payloads (<script>, <img onerror>, javascript: links)', () => {
    const doc = createMockDocument();
    const payloads = [
        '<script>alert(1)</script>',
        '<img src=x onerror=alert(1)>',
        '[click](javascript:alert(1))',
        '[bad](data:text/html,<script>alert(1)</script>)',
        '**<script>alert(2)</script>** and `<img src=x onerror=alert(3)>`',
    ];

    const allowedTags = new Set(['p', 'br', 'strong', 'code', 'a']);

    for (const payload of payloads) {
        const frag = renderSafeContent(payload, doc);
        const elements = walkElements(frag);

        for (const el of elements) {
            assert.ok(
                allowedTags.has(el.tagName),
                `Unexpected element <${el.tagName}> created for payload: ${payload}`
            );
            assert.notEqual(el.tagName, 'script');
            assert.notEqual(el.tagName, 'img');
            assert.notEqual(el.tagName, 'a', `Unsafe link should not produce <a> for: ${payload}`);

            for (const [attr, val] of el.attributes.entries()) {
                assert.ok(!attr.startsWith('on'), `Event handler attribute ${attr} must not exist`);
                assert.ok(!/javascript:/i.test(val), `javascript: value must not exist in ${attr}`);
            }
        }
    }

    const scriptFrag = renderSafeContent('<script>alert(1)</script>', doc);
    assert.equal(scriptFrag.textContent, '<script>alert(1)</script>');
});

test('renderSafeContent formats paragraphs, line breaks, bold, inline code, and safe links', () => {
    const doc = createMockDocument();
    const input =
        'Hello **world**!\nUse `npm run build` and visit [Docs](https://helpkiwi.com/docs).\n\nSecond paragraph: https://helpkiwi.com/pricing.';

    const frag = renderSafeContent(input, doc);
    const paragraphs = frag.childNodes.filter((n) => n.tagName === 'p');
    assert.equal(paragraphs.length, 2);

    const allEls = walkElements(frag);
    const strong = allEls.find((e) => e.tagName === 'strong');
    const code = allEls.find((e) => e.tagName === 'code');
    const br = allEls.find((e) => e.tagName === 'br');
    const links = allEls.filter((e) => e.tagName === 'a');

    assert.equal(strong?.textContent, 'world');
    assert.equal(code?.textContent, 'npm run build');
    assert.ok(br, 'Expected <br> element for single newline');

    assert.equal(links.length, 2);
    assert.equal(links[0].getAttribute('href'), 'https://helpkiwi.com/docs');
    assert.equal(links[0].getAttribute('target'), '_blank');
    assert.equal(links[0].getAttribute('rel'), 'noopener noreferrer');
    assert.equal(links[0].textContent, 'Docs');

    assert.equal(links[1].getAttribute('href'), 'https://helpkiwi.com/pricing');
    assert.equal(links[1].getAttribute('target'), '_blank');
    assert.equal(links[1].getAttribute('rel'), 'noopener noreferrer');
    assert.equal(links[1].textContent, 'https://helpkiwi.com/pricing');
});

test('renderSafeContent renders headings, bullet/numbered lists, italics, and fenced code safely', () => {
    const doc = createMockDocument();
    const md = [
        '### Setup Steps',
        '- Install *one* **script** tag',
        '* Check <script>alert(1)</script> safety',
        '',
        '1. Paste URL',
        '2. Publish',
        '',
        '```html',
        '<script src="https://helpkiwi.com/widget.js"></script>',
        '```',
    ].join('\n');

    const frag = renderSafeContent(md, doc);
    const allEls = walkElements(frag);

    assert.ok(allEls.some((e) => e.tagName === 'h4' && e.textContent === 'Setup Steps'));
    assert.ok(allEls.some((e) => e.tagName === 'ul'));
    assert.ok(allEls.some((e) => e.tagName === 'ol'));
    assert.ok(allEls.some((e) => e.tagName === 'em' && e.textContent === 'one'));
    assert.ok(allEls.some((e) => e.tagName === 'pre'));
    assert.equal(allEls.filter((e) => e.tagName === 'script').length, 0);
});

test('built public/widget.js exists, avoids innerHTML, and is strictly < 15 KB gzipped', () => {
    assert.ok(existsSync(WIDGET_BUNDLE_PATH), 'public/widget.js must exist after build');

    const raw = readFileSync(WIDGET_BUNDLE_PATH);
    const text = raw.toString('utf8');
    const gzipped = gzipSync(raw);

    assert.ok(raw.length > 0, 'public/widget.js must not be empty');
    assert.ok(!text.includes('innerHTML'), 'public/widget.js must not use innerHTML');
    assert.ok(text.includes('HelpKiwi'), 'public/widget.js must expose HelpKiwi API');
    assert.ok(text.includes('HelpBubble'), 'public/widget.js must keep HelpBubble alias');
    assert.ok(
        text.includes('Powered by ') && text.includes('hb-badge-kiwi'),
        'public/widget.js must include styled Free-plan badge'
    );
    assert.ok(
        gzipped.length < 15360,
        `public/widget.js gzipped size (${gzipped.length} bytes) must be < 15360 bytes`
    );
});
