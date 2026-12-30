<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $allArticles = self::articles();
        $categories = array_values(array_unique(array_column($allArticles, 'category')));

        $filtered = array_values(array_filter($allArticles, function (array $article) use ($search, $category): bool {
            if ($category !== '' && strcasecmp($article['category'], $category) !== 0) {
                return false;
            }

            if ($search !== '') {
                $haystack = strtolower($article['title'].' '.$article['summary'].' '.$article['body_text'].' '.$article['category']);

                return str_contains($haystack, strtolower($search));
            }

            return true;
        }));

        return view('public.help.index', [
            'articles' => $filtered,
            'categories' => $categories,
            'activeCategory' => $category,
            'search' => $search,
            'liveSiteKey' => PublicSiteController::resolvePublicWidgetSiteKey(),
        ]);
    }

    public function show(string $slug): View
    {
        $allArticles = self::articles();
        $article = null;

        foreach ($allArticles as $candidate) {
            if ($candidate['slug'] === $slug) {
                $article = $candidate;
                break;
            }
        }

        if ($article === null) {
            abort(404);
        }

        $related = array_values(array_filter(
            $allArticles,
            fn (array $item): bool => $item['slug'] !== $slug
        ));

        return view('public.help.show', [
            'article' => $article,
            'related' => array_slice($related, 0, 3),
            'liveSiteKey' => PublicSiteController::resolvePublicWidgetSiteKey(),
        ]);
    }

    /**
     * @return list<array{slug: string, category: string, title: string, summary: string, read_time: string, updated_at: string, body_html: string, body_text: string}>
     */
    public static function articles(): array
    {
        return [
            [
                'slug' => 'getting-started-install-widget',
                'category' => 'Getting Started',
                'title' => 'Install HelpKiwi on any website in 60 seconds',
                'summary' => 'Add a single asynchronous script tag to HTML, WordPress, Shopify, Wix, Squarespace, or Vue/React without slowing down your site.',
                'read_time' => '2 min read',
                'updated_at' => '2026-12-01',
                'body_text' => 'Install HelpKiwi widget script tag HTML WordPress Shopify Wix Squarespace Vue React Shadow DOM async defer site key.',
                'body_html' => <<<'HTML'
<p>HelpKiwi ships as a single standalone <code>&lt;script&gt;</code> tag under 15 KB gzipped. It renders inside an isolated Shadow DOM so it never inherits or breaks your site's CSS.</p>
<h3>Step 1: Create your site &amp; copy your snippet</h3>
<p>Log into your <a href="/author/dashboard">Owner Dashboard</a>, create a site with your homepage URL, and copy your unique <code>hk_</code> embed snippet from <strong>Security &amp; Embed</strong>:</p>
<pre><code>&lt;script src="https://helpkiwi.com/widget.js" data-site="hk_your_site_key" async&gt;&lt;/script&gt;</code></pre>
<h3>Step 2: Paste before <code>&lt;/body&gt;</code></h3>
<ul>
  <li><strong>Plain HTML / Laravel / Rails:</strong> Paste the snippet right before the closing <code>&lt;/body&gt;</code> tag in your main layout.</li>
  <li><strong>WordPress:</strong> Use <em>WPCode</em> (Headers &amp; Footers) or your theme's footer script area.</li>
  <li><strong>Shopify:</strong> Go to <em>Online Store → Themes → Edit Code → theme.liquid</em> and paste before <code>&lt;/body&gt;</code>.</li>
  <li><strong>Wix &amp; Squarespace:</strong> Open <em>Settings → Custom Code / Code Injection → Footer</em> and paste the snippet.</li>
</ul>
<h3>Step 3: Verify Allowed Domains</h3>
<p>Make sure your live domain (and <code>www.</code> variant if used) is listed under <strong>Security &amp; Embed → Allowed Domains</strong> so the widget accepts requests from your visitors.</p>
HTML,
            ],
            [
                'slug' => 'crawling-and-knowledge-base',
                'category' => 'Knowledge Base',
                'title' => 'How website crawling & Markdown distillation work',
                'summary' => 'Understand how HelpKiwi discovers pages via sitemap.xml and internal links, strips navigation noise, and manages your token budget.',
                'read_time' => '3 min read',
                'updated_at' => '2026-12-01',
                'body_text' => 'Website crawler sitemap.xml BFS same-host Markdown distillation token budget enable disable pages custom Q&A snippets.',
                'body_html' => <<<'HTML'
<p>Instead of complex vector databases or manual PDF uploads, HelpKiwi crawls your live website and distills each page into clean, compact Markdown.</p>
<h3>Discovery order</h3>
<ol>
  <li><strong>Sitemap first:</strong> HelpKiwi checks <code>/sitemap.xml</code> on your primary host for canonical URLs.</li>
  <li><strong>Same-host BFS crawl:</strong> If no sitemap is found (or more capacity remains), it follows internal links on the same hostname up to your plan's page limit (15 on Free, 50 on Starter, 200 on Pro).</li>
</ol>
<h3>Clean Markdown distillation</h3>
<p>Scripts, styles, cookie banners, sidebars, and repetitive footers are stripped automatically. Headings, paragraphs, lists, and tables are preserved as concise Markdown so the AI reads accurate facts while keeping token usage low.</p>
<h3>Curating pages &amp; Custom Q&amp;A Snippets</h3>
<p>In <strong>Knowledge Base</strong>, you can preview the extracted Markdown for any page, toggle individual pages off without deleting them, or add <strong>Custom Q&amp;A Snippets</strong> for internal policies (like refund windows or shipping cutoffs) that aren't on a public webpage.</p>
HTML,
            ],
            [
                'slug' => 'allowed-domains-and-security',
                'category' => 'Security',
                'title' => 'Protecting your widget with Allowed Domains & key rotation',
                'summary' => 'Prevent unauthorized embeds and quota abuse with strict Origin whitelisting, per-IP rate limits, and 1-click site key rotation.',
                'read_time' => '3 min read',
                'updated_at' => '2026-12-01',
                'body_text' => 'Allowed domains origin whitelist referer check SSRF protection site key regeneration hk_ key rate limiting.',
                'body_html' => <<<'HTML'
<p>Because your widget's <code>hk_</code> site key is placed in client-side HTML, HelpKiwi enforces multi-layer security on the server so nobody else can steal your AI reply quota.</p>
<h3>Origin &amp; Referer Whitelist</h3>
<p>Every request to <code>/api/widget/{site_key}/*</code> checks the browser's <code>Origin</code> (or <code>Referer</code>) header against your site's <strong>Allowed Domains</strong> list. If a third party copies your script tag onto another domain, the API rejects it immediately with HTTP 403.</p>
<ul>
  <li>Add both <code>example.com</code> and <code>www.example.com</code> if your site serves both.</li>
  <li>Add <code>localhost</code> or <code>127.0.0.1</code> temporarily while testing locally, then remove them when live.</li>
</ul>
<h3>Instant Key Rotation</h3>
<p>Need to revoke an old embed? Open <strong>Security &amp; Embed</strong> and click <strong>Regenerate Key</strong>. A new <code>hk_</code> key is issued immediately and the previous key stops working.</p>
<h3>Built-in Rate Limits</h3>
<p>Widget chat endpoints are rate-limited per IP (20 messages/minute) and handoff emails are capped at 5/minute per IP to block spam bots automatically.</p>
HTML,
            ],
            [
                'slug' => 'no-hallucination-and-one-click-teach',
                'category' => 'AI & Training',
                'title' => 'Strict no-hallucination guardrails & 1-Click Teach',
                'summary' => 'See how HelpKiwi refuses to guess when info is missing, routes visitors to your email, and lets you teach the bot in one click.',
                'read_time' => '3 min read',
                'updated_at' => '2026-12-01',
                'body_text' => 'No hallucination unanswered questions email handoff lead summary 1-Click Teach Q&A snippet.',
                'body_html' => <<<'HTML'
<p>Small businesses can't afford an AI widget inventing fake prices or return policies. HelpKiwi is instructed to answer <strong>strictly from your crawled pages and Q&amp;A snippets</strong>.</p>
<h3>What happens when the answer isn't on your site?</h3>
<ol>
  <li>The widget politely lets the visitor know it doesn't have that exact detail yet.</li>
  <li>It flags the conversation as <strong>Unanswered</strong> in your inbox and offers an inline <strong>Email the team</strong> handoff form.</li>
  <li>If the visitor submits their email, HelpKiwi sends you a 3-bullet AI summary of their question so you can reply fast.</li>
</ol>
<h3>1-Click Teach</h3>
<p>Open <strong>Conversations &amp; Leads</strong>, filter by <strong>Unanswered</strong>, and type the right answer directly inside the thread. Clicking <strong>Save &amp; Teach</strong> creates a verified Q&amp;A snippet immediately—so the very next visitor who asks gets the exact right answer.</p>
HTML,
            ],
            [
                'slug' => 'plans-usage-and-billing',
                'category' => 'Billing & Plans',
                'title' => 'Plans, monthly AI reply limits, and upgrading',
                'summary' => 'Compare Free ($0), Starter ($9/mo), and Pro ($29/mo), learn how monthly replies are counted, and see what happens if you hit your limit.',
                'read_time' => '2 min read',
                'updated_at' => '2026-12-01',
                'body_text' => 'Pricing Free Starter Pro monthly AI replies quota limit badge removal auto recrawl billing Stripe PayPal.',
                'body_html' => <<<'HTML'
<p>HelpKiwi keeps pricing simple and predictable with flat monthly plans—no surprise per-seat charges or complex token invoices.</p>
<ul>
  <li><strong>Free ($0/mo):</strong> 1 site, up to 15 crawled pages, 100 AI replies/month, includes the subtle <em>Powered by HelpKiwi</em> badge.</li>
  <li><strong>Starter ($9/mo):</strong> 1 site, up to 50 crawled pages, 2,000 AI replies/month, removes the HelpKiwi badge.</li>
  <li><strong>Pro ($29/mo):</strong> Up to 5 sites, 200 crawled pages per site, 10,000 AI replies/month, badge removed, and weekly automatic re-crawling.</li>
</ul>
<h3>What happens if a site reaches 100% of its monthly replies?</h3>
<p>Your widget never shows an ugly error. Instead, it gracefully switches to email handoff mode so visitors can still reach your inbox while you decide whether to upgrade in <a href="/author/plans">Plans &amp; Billing</a>.</p>
HTML,
            ],
        ];
    }
}
