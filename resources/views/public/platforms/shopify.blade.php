@extends('layouts.public')

@section('title', config('seo.pages.shopify.title', 'Add an AI Chatbot to Shopify Stores in 60 Seconds | HelpKiwi'))
@section('meta_description', config('seo.pages.shopify.description', 'Add a lightweight AI chat widget to your Shopify theme.liquid in one minute. Answer product, shipping, and return questions directly from your store pages.'))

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
                    Shopify Install Guide · theme.liquid Embed · Under 15 KB gzipped
                </span>
                <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-5xl">
                    Add an <span class="text-[var(--color-primary)]">AI chatbot to Shopify</span> in one minute
                </h1>
                <p class="mt-5 text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                    Answer shopper questions about shipping, returns, sizing, and product specs directly from your store pages. HelpKiwi installs with one lightweight <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm font-mono dark:bg-slate-800">&lt;script&gt;</code> tag in <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm font-mono dark:bg-slate-800">layout/theme.liquid</code>—no heavy storefront scripts slowing down your product pages.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="rounded-xl bg-[var(--color-primary)] px-6 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                        Start Free for Your Shopify Store
                    </a>
                    <a href="{{ route('public.home') }}#demo" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                        Preview Your Store URL
                    </a>
                </div>
            </div>

            <!-- Embed Snippet -->
            <div class="mt-12 rounded-2xl border border-slate-200 bg-slate-900 p-6 text-slate-100 shadow-sm dark:border-slate-800">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Shopify theme.liquid Embed Snippet</span>
                    <button
                        type="button"
                        data-copy-target="shopify-embed-code"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700"
                    >
                        Copy Snippet
                    </button>
                </div>
                <pre id="shopify-embed-code" class="mt-3 overflow-x-auto text-sm font-mono text-emerald-300">{{ $snippet }}</pre>
            </div>
        </div>
    </section>

    <!-- Step-by-Step Instructions -->
    <section class="border-t border-slate-100 py-16 dark:border-slate-800">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">
                Step-by-step Shopify installation
            </h2>
            <ol class="mt-6 space-y-4 text-sm text-slate-700 dark:text-slate-300">
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">1. Crawl your store &amp; policy pages:</strong> Sign up for HelpKiwi, paste your Shopify store URL, and add your shipping, return, and FAQ pages (plus any custom Q&amp;A snippets for common shopper questions).
                </li>
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">2. Back up your theme:</strong> In Shopify Admin, go to <strong>Online Store → Themes</strong>, click the <strong>···</strong> menu on your live theme, and select <strong>Duplicate</strong> before editing code.
                </li>
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">3. Paste into <code class="text-xs">layout/theme.liquid</code>:</strong> Click <strong>Edit code</strong>, open <strong>layout/theme.liquid</strong>, scroll to the bottom, and paste your HelpKiwi script tag just above <code class="text-xs">&lt;/body&gt;</code>.
                </li>
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">4. Save &amp; lock Allowed Domains:</strong> Click <strong>Save</strong> in Shopify, and add your custom storefront domain (and <code class="text-xs">*.myshopify.com</code> preview domain if needed) under HelpKiwi <strong>Security → Allowed Domains</strong>.
                </li>
            </ol>

            <!-- Storefront Tips -->
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Best practices for Shopify stores</h3>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700 dark:text-slate-300">
                    <li>Because HelpKiwi reads the visitor’s current URL and page title on every message, shoppers asking questions on a product page get context-aware replies.</li>
                    <li>Enable <strong>Email Handoff</strong> so order-specific questions (like tracking numbers or custom requests) land in your support inbox with a 3-bullet AI summary.</li>
                    <li>Use <strong>1-Click Teach</strong> whenever shoppers ask recurring sizing or promo questions that aren’t yet on your storefront.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Verification & Removal -->
    <section class="border-t border-slate-100 bg-slate-50 py-16 dark:border-slate-800 dark:bg-slate-900/60">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Verify on your storefront</h2>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
                        <li>Visit your homepage, a collection page, and a product page on both desktop and mobile.</li>
                        <li>Confirm the chat launcher sits cleanly in your chosen corner without overlapping your cart drawer or announcement bar.</li>
                        <li>Test a shipping or return policy question and verify the clickable source link points to your policy page.</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Clean removal anytime</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Open <strong>Online Store → Themes → Edit code → layout/theme.liquid</strong>, delete the single HelpKiwi <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800">&lt;script&gt;</code> line, and click <strong>Save</strong>. No leftover Liquid snippets or assets remain in your theme.
                    </p>
                </div>
            </div>

            <!-- Internal Links & CTA -->
            <div class="mt-10 flex flex-col justify-between gap-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Explore more guides</h3>
                    <div class="mt-2 flex flex-wrap gap-4 text-sm font-medium text-[var(--color-primary)]">
                        <a href="{{ route('public.chat-widget') }}" class="hover:underline">AI Chat Widget Overview</a>
                        <a href="{{ route('public.platforms.wordpress') }}" class="hover:underline">WordPress Guide</a>
                        <a href="{{ route('public.platforms.html') }}" class="hover:underline">HTML Guide</a>
                        <a href="{{ route('public.pricing') }}" class="hover:underline">Pricing</a>
                    </div>
                </div>
                <a href="{{ route('register') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                    Start Free on Shopify
                </a>
            </div>
        </div>
    </section>
@endsection
