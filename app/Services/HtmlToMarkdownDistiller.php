<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

class HtmlToMarkdownDistiller
{
    private const STRIP_TAGS = [
        'script',
        'style',
        'noscript',
        'nav',
        'header',
        'footer',
        'aside',
        'svg',
        'iframe',
        'form',
        'button',
        'input',
        'select',
        'textarea',
        'template',
        'canvas',
        'object',
        'embed',
        'head',
    ];

    public function __construct(
        protected TokenEstimator $tokens,
    ) {}

    /**
     * @param  list<string>  $excludeSelectors
     * @return array{title: string, markdown: string, token_count: int}
     */
    public function distill(string $html, ?string $baseUrl = null, array $excludeSelectors = []): array
    {
        $html = trim($html);
        if ($html === '') {
            return [
                'title' => '',
                'markdown' => '',
                'token_count' => 0,
            ];
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previousErrors = libxml_use_internal_errors(true);

        $wrappedHtml = '<?xml encoding="utf-8" ?>'.$html;
        @$dom->loadHTML($wrappedHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOWARNING | LIBXML_NOERROR);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $title = $this->extractTitle($dom);

        $this->removeNoiseNodes($dom);
        if ($excludeSelectors !== []) {
            $this->removeExcludedSelectors($dom, $excludeSelectors);
        }

        $contentRoot = $this->selectContentRoot($dom);
        $rawMarkdown = $contentRoot !== null ? $this->renderChildren($contentRoot, $baseUrl, 0) : '';
        $markdown = $this->normalizeMarkdown($rawMarkdown);

        if ($title === '' && preg_match('/^#\s+(.+)$/m', $markdown, $matches)) {
            $title = trim($matches[1]);
        }

        $maxPageTokens = (int) config('helpkiwi.crawler.max_page_tokens', 8000);
        if ($maxPageTokens > 0) {
            $markdown = $this->tokens->truncateToTokens($markdown, $maxPageTokens);
        }

        return [
            'title' => mb_substr($title, 0, 255, 'UTF-8'),
            'markdown' => $markdown,
            'token_count' => $this->tokens->estimate($markdown),
        ];
    }

    protected function extractTitle(DOMDocument $dom): string
    {
        $titles = $dom->getElementsByTagName('title');
        if ($titles->length > 0) {
            $text = $this->cleanInlineWhitespace($titles->item(0)?->textContent ?? '');
            if ($text !== '') {
                return $text;
            }
        }

        $h1s = $dom->getElementsByTagName('h1');
        if ($h1s->length > 0) {
            return $this->cleanInlineWhitespace($h1s->item(0)?->textContent ?? '');
        }

        return '';
    }

    protected function removeNoiseNodes(DOMDocument $dom): void
    {
        foreach (self::STRIP_TAGS as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            $toRemove = [];
            foreach ($nodes as $node) {
                $toRemove[] = $node;
            }
            foreach ($toRemove as $node) {
                $node->parentNode?->removeChild($node);
            }
        }
    }

    /**
     * Strip DOM nodes matching simple CSS selectors (`.class`, `#id`, `tag`, `tag.class`, `tag#id`, `[attr]`, `[attr="val"]`).
     *
     * @param  list<string>  $selectors
     */
    protected function removeExcludedSelectors(DOMDocument $dom, array $selectors): void
    {
        $xpath = new DOMXPath($dom);

        foreach ($selectors as $rawSelector) {
            if (! is_string($rawSelector)) {
                continue;
            }
            $expr = $this->cssSelectorToXPath($rawSelector);
            if ($expr === null) {
                continue;
            }

            $nodes = @$xpath->query($expr);
            if ($nodes === false || $nodes->length === 0) {
                continue;
            }

            $toRemove = [];
            foreach ($nodes as $node) {
                $toRemove[] = $node;
            }
            foreach ($toRemove as $node) {
                $node->parentNode?->removeChild($node);
            }
        }
    }

    public function cssSelectorToXPath(string $selector): ?string
    {
        $s = trim($selector);
        if ($s === '' || strlen($s) > 120) {
            return null;
        }

        // .class
        if (preg_match('/^\.([a-zA-Z_-][a-zA-Z0-9_-]*)$/', $s, $m)) {
            $cls = $m[1];

            return "//*[contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')]";
        }

        // #id
        if (preg_match('/^#([a-zA-Z_-][a-zA-Z0-9_-]*)$/', $s, $m)) {
            $id = $m[1];

            return "//*[@id='{$id}']";
        }

        // tag
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9-]*)$/', $s, $m)) {
            $tag = strtolower($m[1]);

            return "//{$tag}";
        }

        // tag.class
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9-]*)\.([a-zA-Z_-][a-zA-Z0-9_-]*)$/', $s, $m)) {
            $tag = strtolower($m[1]);
            $cls = $m[2];

            return "//{$tag}[contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')]";
        }

        // tag#id
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9-]*)#([a-zA-Z_-][a-zA-Z0-9_-]*)$/', $s, $m)) {
            $tag = strtolower($m[1]);
            $id = $m[2];

            return "//{$tag}[@id='{$id}']";
        }

        // [attr] or tag[attr]
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9-]*)?\[([a-zA-Z_:][a-zA-Z0-9_.:-]*)\]$/', $s, $m)) {
            $tag = $m[1] !== '' ? strtolower($m[1]) : '*';
            $attr = $m[2];

            return "//{$tag}[@{$attr}]";
        }

        // [attr=val], [attr="val"], [attr='val'], or tag[attr="val"]
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9-]*)?\[([a-zA-Z_:][a-zA-Z0-9_.:-]*)=["\']?([a-zA-Z0-9_.:\/ -]+)["\']?\]$/', $s, $m)) {
            $tag = $m[1] !== '' ? strtolower($m[1]) : '*';
            $attr = $m[2];
            $val = $m[3];

            return "//{$tag}[@{$attr}='{$val}']";
        }

        return null;
    }

    protected function selectContentRoot(DOMDocument $dom): ?DOMNode
    {
        foreach (['main', 'article'] as $preferredTag) {
            $nodes = $dom->getElementsByTagName($preferredTag);
            if ($nodes->length > 0) {
                $candidate = $nodes->item(0);
                if ($candidate !== null && mb_strlen(trim($candidate->textContent ?? ''), 'UTF-8') >= 40) {
                    return $candidate;
                }
            }
        }

        $bodies = $dom->getElementsByTagName('body');
        if ($bodies->length > 0) {
            return $bodies->item(0);
        }

        return $dom->documentElement;
    }

    protected function renderNode(DOMNode $node, ?string $baseUrl, int $listDepth): string
    {
        if ($node instanceof DOMText) {
            return $this->cleanInlineWhitespace($node->wholeText, preserveEdges: true);
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        return match ($tag) {
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => $this->renderHeading($node, (int) substr($tag, 1), $baseUrl),
            'p' => $this->renderBlock($this->renderChildren($node, $baseUrl, $listDepth)),
            'br' => "\n",
            'hr' => "\n\n---\n\n",
            'strong', 'b' => $this->wrapInline($this->renderChildren($node, $baseUrl, $listDepth), '**'),
            'em', 'i' => $this->wrapInline($this->renderChildren($node, $baseUrl, $listDepth), '*'),
            'code' => $this->renderInlineCode($node),
            'pre' => $this->renderPre($node),
            'blockquote' => $this->renderBlockquote($node, $baseUrl, $listDepth),
            'a' => $this->renderLink($node, $baseUrl, $listDepth),
            'ul' => $this->renderList($node, $baseUrl, $listDepth, ordered: false),
            'ol' => $this->renderList($node, $baseUrl, $listDepth, ordered: true),
            'table' => $this->renderTable($node, $baseUrl),
            'div', 'section', 'main', 'article', 'dl', 'dt', 'dd' => $this->renderBlock($this->renderChildren($node, $baseUrl, $listDepth)),
            default => $this->renderChildren($node, $baseUrl, $listDepth),
        };
    }

    protected function renderChildren(DOMNode $node, ?string $baseUrl, int $listDepth): string
    {
        $buffer = '';
        foreach ($node->childNodes as $child) {
            $buffer .= $this->renderNode($child, $baseUrl, $listDepth);
        }

        return $buffer;
    }

    protected function renderHeading(DOMElement $node, int $level, ?string $baseUrl): string
    {
        $text = trim($this->cleanInlineWhitespace($this->renderChildren($node, $baseUrl, 0)));
        if ($text === '') {
            return '';
        }

        return "\n\n".str_repeat('#', $level).' '.$text."\n\n";
    }

    protected function renderBlock(string $content): string
    {
        $trimmed = trim($content);
        if ($trimmed === '') {
            return '';
        }

        return "\n\n".$trimmed."\n\n";
    }

    protected function wrapInline(string $content, string $marker): string
    {
        $trimmed = trim($content);
        if ($trimmed === '') {
            return '';
        }

        return ' '.$marker.$trimmed.$marker.' ';
    }

    protected function renderInlineCode(DOMElement $node): string
    {
        if (strtolower($node->parentNode?->nodeName ?? '') === 'pre') {
            return $node->textContent ?? '';
        }

        $text = trim($node->textContent ?? '');
        if ($text === '') {
            return '';
        }

        return ' `'.str_replace('`', '\`', $text).'` ';
    }

    protected function renderPre(DOMElement $node): string
    {
        $text = trim($node->textContent ?? '');
        if ($text === '') {
            return '';
        }

        return "\n\n```\n".$text."\n```\n\n";
    }

    protected function renderBlockquote(DOMElement $node, ?string $baseUrl, int $listDepth): string
    {
        $inner = trim($this->renderChildren($node, $baseUrl, $listDepth));
        if ($inner === '') {
            return '';
        }

        $lines = preg_split('/\r?\n/', $inner) ?: [];
        $quoted = array_map(fn (string $line): string => '> '.trim($line), $lines);

        return "\n\n".implode("\n", $quoted)."\n\n";
    }

    protected function renderLink(DOMElement $node, ?string $baseUrl, int $listDepth): string
    {
        $text = trim($this->cleanInlineWhitespace($this->renderChildren($node, $baseUrl, $listDepth)));
        $href = trim($node->getAttribute('href'));

        if ($text === '') {
            return '';
        }

        if ($href === '' || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'javascript:')) {
            return ' '.$text.' ';
        }

        $resolved = $this->resolveUrl($href, $baseUrl);
        if ($resolved === null) {
            return ' '.$text.' ';
        }

        return ' ['.$text.']('.$resolved.') ';
    }

    protected function renderList(DOMElement $node, ?string $baseUrl, int $listDepth, bool $ordered): string
    {
        $items = [];
        $index = 1;
        $indent = str_repeat('  ', $listDepth);

        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement || strtolower($child->tagName) !== 'li') {
                continue;
            }

            $itemContent = '';
            $nestedLists = '';

            foreach ($child->childNodes as $liChild) {
                if ($liChild instanceof DOMElement && in_array(strtolower($liChild->tagName), ['ul', 'ol'], true)) {
                    $nestedLists .= "\n".$this->renderList(
                        $liChild,
                        $baseUrl,
                        $listDepth + 1,
                        strtolower($liChild->tagName) === 'ol',
                    );
                } else {
                    $itemContent .= $this->renderNode($liChild, $baseUrl, $listDepth + 1);
                }
            }

            $cleanItem = trim($this->cleanInlineWhitespace($itemContent));
            if ($cleanItem === '' && trim($nestedLists) === '') {
                continue;
            }

            $prefix = $ordered ? ($index++.'. ') : '- ';
            $items[] = $indent.$prefix.$cleanItem.rtrim($nestedLists);
        }

        if ($items === []) {
            return '';
        }

        $body = implode("\n", $items);

        return $listDepth === 0 ? "\n\n".$body."\n\n" : $body;
    }

    protected function renderTable(DOMElement $node, ?string $baseUrl): string
    {
        $rows = [];
        foreach ($node->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if (! $cell instanceof DOMElement) {
                    continue;
                }
                $cellTag = strtolower($cell->tagName);
                if (! in_array($cellTag, ['th', 'td'], true)) {
                    continue;
                }

                $cellText = trim($this->cleanInlineWhitespace($this->renderChildren($cell, $baseUrl, 0)));
                $cells[] = str_replace('|', '\|', $cellText);
            }

            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        if ($rows === []) {
            return '';
        }

        $colCount = max(array_map('count', $rows));
        $normalizedRows = array_map(
            fn (array $row): array => array_pad($row, $colCount, ''),
            $rows,
        );

        $header = $normalizedRows[0];
        $separator = array_fill(0, $colCount, '---');
        $bodyRows = array_slice($normalizedRows, 1);

        $lines = [
            '| '.implode(' | ', $header).' |',
            '| '.implode(' | ', $separator).' |',
        ];

        foreach ($bodyRows as $row) {
            $lines[] = '| '.implode(' | ', $row).' |';
        }

        return "\n\n".implode("\n", $lines)."\n\n";
    }

    protected function resolveUrl(string $href, ?string $baseUrl): ?string
    {
        if (preg_match('/^https?:\/\//i', $href)) {
            return $href;
        }

        if (str_starts_with(strtolower($href), 'mailto:') || str_starts_with(strtolower($href), 'tel:')) {
            return $href;
        }

        if ($baseUrl === null || $baseUrl === '') {
            return $href;
        }

        $base = parse_url($baseUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            return $href;
        }

        $origin = $base['scheme'].'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');

        if (str_starts_with($href, '//')) {
            return $base['scheme'].':'.$href;
        }

        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        $basePath = $base['path'] ?? '/';
        $dir = rtrim(dirname($basePath), '/');

        return $origin.($dir === '' ? '' : $dir).'/'.$href;
    }

    protected function cleanInlineWhitespace(string $text, bool $preserveEdges = false): string
    {
        $collapsed = preg_replace('/[\t\r\n\f ]+/u', ' ', $text) ?? $text;

        return $preserveEdges ? $collapsed : trim($collapsed);
    }

    protected function normalizeMarkdown(string $markdown): string
    {
        $lines = preg_split('/\r?\n/', $markdown) ?: [];
        $cleaned = [];

        foreach ($lines as $line) {
            if (preg_match('/^(\s*)([-*]|\d+\.)\s/', $line)) {
                $cleaned[] = rtrim($line);
            } else {
                $trimmed = trim($line);
                $trimmed = preg_replace('/[ ]{2,}/', ' ', $trimmed) ?? $trimmed;
                $trimmed = preg_replace('/ ([.,;:!?])/', '$1', $trimmed) ?? $trimmed;
                $cleaned[] = $trimmed;
            }
        }

        $joined = implode("\n", $cleaned);
        $joined = preg_replace('/\n{3,}/', "\n\n", $joined) ?? $joined;

        return trim($joined);
    }
}
