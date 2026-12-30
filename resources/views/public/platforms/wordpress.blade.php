@extends('layouts.public')

@section('title', config('seo.pages.wordpress.title', 'Add an AI Chatbot to WordPress in 60 Seconds (No Heavy Plugin) | HelpKiwi'))
@section('meta_description', config('seo.pages.wordpress.description', 'Embed a lightweight AI support chatbot on WordPress using one script tag via WPCode or your theme footer. Zero plugin bloat, zero CSS conflicts.'))

@section('content')
    @php
        $appUrl = rtrim((string) config('app.url'), '/');
        $sampleKey = $liveSiteKey ?: 'hk_your_site_key_here';
        $snippet = '<script src="'.$appUrl.'/widget.js" data-site="'.$sampleKey.'" async></script>';
    @endphp

    <section class="bg-gradient-to-b from-slate-100/80 via-white to-white py-16 dark:from-slate-900 dark:via-slate-950 dark:to-slate-950 sm:py-24">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-900 bg-slate-900 px-3.5 py-1 text-xs font-semibold text-white shadow-sm dark:border-slate-700 dark:bg-slate-800/90 dark:text-slate-100">
                <span class="h-1.5 w-1.5 rounded-full bg-green-400"></span>
                    WordPress Install Guide · 1-Line Embed · Under 15 KB gzipped
                </span>
                <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-5xl">
                    Add an <span class="text-[var(--color-primary)]">AI chatbot to WordPress</span> without plugin bloat
                </h1>
                <p class="mt-5 text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                    HelpKiwi installs on any WordPress site with a single async <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm font-mono dark:bg-slate-800">&lt;script&gt;</code> tag—no proprietary WordPress plugin required. It crawls your posts, pages, and FAQs, cites exact source URLs, and emails your team a 3-bullet summary whenever a visitor asks something new.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="rounded-xl bg-[var(--color-primary)] px-6 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                        Create Your Free WordPress Chatbot
                    </a>
                    <a href="{{ route('public.home') }}#demo" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                        Preview Your Site in 10 Seconds
                    </a>
                </div>
            </div>

            <!-- Embed Snippet -->
            <div class="mt-12 rounded-2xl border border-slate-200 bg-slate-900 p-6 text-slate-100 shadow-sm dark:border-slate-800">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">WordPress Footer Embed Snippet</span>
                    <button
                        type="button"
                        data-copy-target="wp-embed-code"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700"
                    >
                        Copy Snippet
                    </button>
                </div>
                <pre id="wp-embed-code" class="mt-3 overflow-x-auto text-sm font-mono text-emerald-300">{{ $snippet }}</pre>
            </div>
        </div>
    </section>

    <!-- Step-by-Step Instructions -->
    <section class="border-t border-slate-100 py-16 dark:border-slate-800">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">
                How to install HelpKiwi on WordPress
            </h2>
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
                Works with Elementor, Gutenberg, Divi, Astra, GeneratePress, WooCommerce, and custom themes. Shadow DOM isolation prevents any CSS clashes with your theme or page builder.
            </p>

            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">Option A · Recommended</span>
                    <h3 class="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">Using WPCode (Insert Headers &amp; Footers)</h3>
                    <ol class="mt-4 list-decimal space-y-2.5 pl-5 text-sm text-slate-600 dark:text-slate-400">
                        <li>In your HelpKiwi dashboard, add your WordPress URL, run a crawl, and copy your 1-line snippet from <strong>Embed</strong>.</li>
                        <li>In WordPress Admin, open <strong>Plugins → Add New</strong> and install <strong>WPCode</strong> (or use your existing header/footer script manager).</li>
                        <li>Go to <strong>Code Snippets → Header &amp; Footer</strong> and paste the snippet into the <strong>Footer</strong> box.</li>
                        <li>Click <strong>Save Changes</strong>, then clear your cache plugin (WP Rocket, LiteSpeed Cache, W3 Total Cache, or Cloudflare).</li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Option B · Developer</span>
                    <h3 class="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">Using a Child Theme <code class="text-sm">footer.php</code></h3>
                    <ol class="mt-4 list-decimal space-y-2.5 pl-5 text-sm text-slate-600 dark:text-slate-400">
                        <li>Open your active child theme’s <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800">footer.php</code> (avoid editing a parent theme directly so updates don’t overwrite it).</li>
                        <li>Paste the HelpKiwi <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800">&lt;script&gt;</code> tag immediately before the closing <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800">&lt;/body&gt;</code> tag.</li>
                        <li>Save the file and purge any server or CDN page cache.</li>
                    </ol>
                </div>
            </div>

            <!-- WordPress-specific Crawl Tips -->
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">WordPress crawling tips</h3>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700 dark:text-slate-300">
                    <li>Use <strong>URL Exclusions</strong> in HelpKiwi Knowledge Base to skip paths like <code class="text-xs">/tag/</code>, <code class="text-xs">/author/</code>, or <code class="text-xs">/cart</code> so your page quota focuses on key pages and FAQs.</li>
                    <li>Add your production domain (both <code class="text-xs">www</code> and apex if used) in <strong>Security → Allowed Domains</strong>.</li>
                    <li>If you use a caching plugin that minifies or defers external JS, exclude <code class="text-xs">widget.js</code>—it is already <code class="text-xs">async</code> and under 15 KB gzipped.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Verification & Removal -->
    <section class="border-t border-slate-100 bg-slate-50 py-16 dark:border-slate-800 dark:bg-slate-900/60">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Verify on your WordPress site</h2>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
                        <li>Open your site in an incognito browser (logged out of wp-admin) to test the exact cached visitor view.</li>
                        <li>Click the floating widget and ask a question from one of your published WordPress pages.</li>
                        <li>Confirm the response cites your page URL and matches your chosen Light/Dark/Auto theme.</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">How to remove cleanly</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Remove the single <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800">&lt;script&gt;</code> line from WPCode’s Footer box or your child theme’s <code class="text-xs">footer.php</code>, save, and clear your page cache. Zero leftover WordPress tables, shortcodes, or options remain.
                    </p>
                </div>
            </div>

            <!-- Internal Links & CTA -->
            <div class="mt-10 flex flex-col justify-between gap-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Using another platform too?</h3>
                    <div class="mt-2 flex flex-wrap gap-4 text-sm font-medium text-[var(--color-primary)]">
                        <a href="{{ route('public.chat-widget') }}" class="hover:underline">AI Chat Widget Overview</a>
                        <a href="{{ route('public.platforms.shopify') }}" class="hover:underline">Shopify Guide</a>
                        <a href="{{ route('public.platforms.html') }}" class="hover:underline">HTML Guide</a>
                        <a href="{{ route('public.pricing') }}" class="hover:underline">Pricing</a>
                    </div>
                </div>
                <a href="{{ route('register') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                    Start Free on WordPress
                </a>
            </div>
        </div>
    </section>
@endsection
