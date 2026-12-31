@extends('layouts.public', ['embedLiveWidget' => true])

@section('title', 'Documentation & Install Guides — HelpKiwi')
@section('meta_description', 'Copy-paste install guides for HTML, WordPress, Shopify, Wix, Squarespace, Laravel, Vue, and React, plus the window.HelpKiwi JavaScript API.')

@section('content')
    @php
        $appUrl = rtrim((string) config('app.url'), '/');
        $sampleKey = $liveSiteKey ?: 'hk_your_site_key_here';
        $snippet = '<script src="'.$appUrl.'/widget.js" data-site="'.$sampleKey.'" async></script>';
    @endphp

    <section class="py-16 sm:py-20">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="border-b border-slate-200 pb-8 dark:border-slate-800">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">Documentation</span>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Install Guides &amp; JS API</h1>
                <p class="mt-3 max-w-2xl text-base text-slate-600 dark:text-slate-400">
                    Add HelpKiwi to any website with a single lightweight <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm dark:bg-slate-800 dark:text-slate-200">&lt;script&gt;</code> tag.
                </p>
            </div>

            <!-- 1-Line Embed -->
            <div class="mt-10 rounded-2xl border border-slate-200 bg-slate-900 p-6 text-slate-100 shadow-sm dark:border-slate-800">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Universal 1-Line Embed Snippet</span>
                    <button
                        type="button"
                        data-copy-target="universal-embed-code"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700"
                    >
                        Copy Snippet
                    </button>
                </div>
                <pre id="universal-embed-code" class="mt-3 overflow-x-auto text-sm font-mono text-emerald-300">{{ $snippet }}</pre>
            </div>

            <!-- Platform Install Guides -->
            <div class="mt-12">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Platform Install Guides</h2>
                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Plain HTML / Static Sites</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            Paste the universal snippet right before the closing <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800 dark:text-slate-200">&lt;/body&gt;</code> tag in your HTML template.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">WordPress</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            Install <strong>WPCode (Insert Headers and Footers)</strong>, open <em>Code Snippets → Header &amp; Footer</em>, paste into the <strong>Footer</strong> box, and save.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Shopify</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            Go to <em>Online Store → Themes → Edit code → layout/theme.liquid</em> and paste the snippet just above <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800 dark:text-slate-200">&lt;/body&gt;</code>.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Wix &amp; Squarespace</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            In Wix open <em>Settings → Custom Code → Body - End</em>. In Squarespace open <em>Settings → Developer Tools → Code Injection → Footer</em>.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 md:col-span-2">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Laravel / Vue / React SPAs</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            Include the script in your root layout (<code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800 dark:text-slate-200">app.blade.php</code> or <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800 dark:text-slate-200">index.html</code>). HelpKiwi automatically reads <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800 dark:text-slate-200">window.location.href</code> and <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800 dark:text-slate-200">document.title</code> on every message so SPA route changes stay page-aware.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Knowledge Base Tips -->
            <div class="mt-12 rounded-2xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Knowledge Base Best Practices</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700 dark:text-slate-300">
                    <li>Keep a clean <code class="rounded bg-white px-1 text-xs dark:bg-slate-800">/sitemap.xml</code> so the crawler finds your pricing, FAQ, and product pages first.</li>
                    <li>Disable noisy pages (like old blog archives or legal boilerplate) in <strong>Knowledge Base</strong> to keep your token budget focused.</li>
                    <li>Add <strong>Custom Q&amp;A Snippets</strong> for policies that visitors ask about often (refund window, support hours, shipping regions).</li>
                    <li>Review <strong>Unanswered</strong> threads weekly and use <strong>1-Click Teach</strong> to close knowledge gaps permanently.</li>
                    <li>Close the full support circle in <strong>Conversations &amp; Leads</strong>: track <strong>Email the team</strong> clicks &amp; submitted leads, record private internal <strong>Notes</strong> after replying by email, and click <strong>Mark Resolved</strong> once handled.</li>
                </ul>
            </div>

            <!-- window.HelpKiwi JS API -->
            <div class="mt-12">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-slate-100"><code class="text-[var(--color-primary)]">window.HelpKiwi</code> JavaScript API</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                    Once <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800 dark:text-slate-200">widget.js</code> loads, you can control the widget programmatically from your own buttons or links:
                </p>

                <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 p-5 text-sm font-mono text-slate-100 dark:border-slate-800">
<pre class="overflow-x-auto"><code>// Open, close, or toggle the chat panel
window.HelpKiwi.open();
window.HelpKiwi.close();
window.HelpKiwi.toggle();

// Dynamically update appearance at runtime
window.HelpKiwi.updateSettings({
  accentColor: '#10B981',
  theme: 'dark',
  greeting: 'Need help checking out?',
});

// Mount manually (e.g. SPA or custom container)
window.HelpKiwi.mount({
  siteKey: '{{ $sampleKey }}',
  position: 'bottom-right',
  open: false,
});

// Remove the widget cleanly from the DOM
window.HelpKiwi.destroy();</code></pre>
                </div>
            </div>
        </div>
    </section>
@endsection
