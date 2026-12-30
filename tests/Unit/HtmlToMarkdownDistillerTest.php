<?php

namespace Tests\Unit;

use App\Services\HtmlToMarkdownDistiller;
use App\Services\TokenEstimator;
use Tests\TestCase;

class HtmlToMarkdownDistillerTest extends TestCase
{
    public function test_it_strips_noise_and_preserves_structured_markdown(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
    <title>Pricing — Acme SaaS</title>
    <style>body { color: red; }</style>
    <script>console.log('secret');</script>
</head>
<body>
    <header><nav><a href="/home">Home</a><a href="/login">Login</a></nav></header>
    <aside>Sidebar ads and cookie banner</aside>
    <main>
        <h1>Simple Pricing</h1>
        <p>Start free and upgrade anytime. Read our <a href="/faq">FAQ page</a>.</p>
        <h2>Included Features</h2>
        <ul>
            <li>Fast setup</li>
            <li>24/7 AI replies</li>
        </ul>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th></tr>
            </thead>
            <tbody>
                <tr><td>Starter</td><td>$9/mo</td></tr>
                <tr><td>Pro</td><td>$29/mo</td></tr>
            </tbody>
        </table>
        <form><input type="email" name="email"><button>Subscribe</button></form>
        <svg><circle cx="10" cy="10" r="5"></circle></svg>
        <iframe src="https://tracker.example.com"></iframe>
        <noscript>Enable JS</noscript>
    </main>
    <footer>Copyright 2026 Acme</footer>
</body>
</html>
HTML;

        $estimator = new TokenEstimator;
        $distiller = new HtmlToMarkdownDistiller($estimator);

        $result = $distiller->distill($html, 'https://acme.test/pricing');

        $this->assertSame('Pricing — Acme SaaS', $result['title']);
        $this->assertStringContainsString('# Simple Pricing', $result['markdown']);
        $this->assertStringContainsString('[FAQ page](https://acme.test/faq)', $result['markdown']);
        $this->assertStringContainsString('## Included Features', $result['markdown']);
        $this->assertStringContainsString('- Fast setup', $result['markdown']);
        $this->assertStringContainsString('- 24/7 AI replies', $result['markdown']);
        $this->assertStringContainsString('| Plan | Price |', $result['markdown']);
        $this->assertStringContainsString('| Starter | $9/mo |', $result['markdown']);

        // Noise must be stripped
        $this->assertStringNotContainsString('console.log', $result['markdown']);
        $this->assertStringNotContainsString('color: red', $result['markdown']);
        $this->assertStringNotContainsString('Sidebar ads', $result['markdown']);
        $this->assertStringNotContainsString('Copyright 2026', $result['markdown']);
        $this->assertStringNotContainsString('Subscribe', $result['markdown']);
        $this->assertStringNotContainsString('Enable JS', $result['markdown']);

        $expectedTokens = (int) ceil(mb_strlen($result['markdown'], 'UTF-8') / 4);
        $this->assertSame($expectedTokens, $result['token_count']);
    }

    public function test_token_estimator_uses_ceil_mb_strlen_div_4(): void
    {
        $estimator = new TokenEstimator;

        $this->assertSame(0, $estimator->estimate(''));
        $this->assertSame(0, $estimator->estimate('   '));
        $this->assertSame(1, $estimator->estimate('Hi'));
        $this->assertSame(1, $estimator->estimate('1234'));
        $this->assertSame(2, $estimator->estimate('12345'));
    }

    public function test_it_strips_dom_elements_matching_css_exclusion_selectors(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head><title>Docs</title></head>
<body>
    <main>
        <h1>API Guide</h1>
        <div class="cookie-banner notice">Accept cookies now</div>
        <section id="promo-sidebar">Limited time discount banner</section>
        <div class="callout-ad">Sponsored advertisement</div>
        <blockquote data-noindex="true">Internal draft note</blockquote>
        <span data-secret>Hidden secret badge</span>
        <p>Authenticate requests using a Bearer token.</p>
    </main>
</body>
</html>
HTML;

        $distiller = new HtmlToMarkdownDistiller(new TokenEstimator);
        $result = $distiller->distill($html, 'https://acme.test/docs', [
            '.cookie-banner',
            '#promo-sidebar',
            'div.callout-ad',
            '[data-noindex="true"]',
            '[data-secret]',
            'invalid[selector::xpath()injection]',
        ]);

        $this->assertStringContainsString('# API Guide', $result['markdown']);
        $this->assertStringContainsString('Authenticate requests using a Bearer token.', $result['markdown']);
        $this->assertStringNotContainsString('Accept cookies now', $result['markdown']);
        $this->assertStringNotContainsString('Limited time discount banner', $result['markdown']);
        $this->assertStringNotContainsString('Sponsored advertisement', $result['markdown']);
        $this->assertStringNotContainsString('Internal draft note', $result['markdown']);
        $this->assertStringNotContainsString('Hidden secret badge', $result['markdown']);
    }
}
