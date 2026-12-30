@extends('layouts.public')

@section('title', config('seo.pages.chat_widget.title', 'AI Chat Widget for Websites (Under 15 KB, 1-Line Embed) | HelpKiwi'))
@section('meta_description', config('seo.pages.chat_widget.description', 'Add a fast, Shadow DOM AI chat widget to your website with one script tag. Trained on your pages and FAQs, with source citations, lead capture, and email handoff.'))

@push('structured_data')
@php
    $appUrl = rtrim((string) config('app.url'), '/');
    $offers = [];
    foreach ($plans as $planKey => $plan) {
        $offers[] = [
            '@type' => 'Offer',
            'name' => $plan['name'].' Plan',
            'price' => (string) $plan['price_monthly'],
            'priceCurrency' => 'USD',
            'url' => $appUrl.'/pricing',
            'availability' => 'https://schema.org/InStock',
        ];
    }
    $softwareSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => config('seo.brand_name', 'HelpKiwi').' AI Chat Widget',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'url' => $appUrl.'/chat-widget',
        'description' => config('seo.pages.chat_widget.description'),
        'offers' => $offers,
    ];
@endphp
<script type="application/ld+json">{!! json_encode($softwareSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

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
                    Under 15 KB gzipped · Shadow DOM · 1-Line Embed
                </span>
                <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-5xl">
                    Lightweight <span class="text-[var(--color-primary)]">AI chat widget</span> for any website
                </h1>
                <p class="mt-5 text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                    Embed a fast, no-hallucination AI support widget that answers questions directly from your pages, uploaded documents, and Q&amp;A snippets—with clickable source citations, pre-chat lead capture, and email handoff.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="rounded-xl bg-[var(--color-primary)] px-6 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                        Start Free (100 Replies/mo)
                    </a>
                    <a href="{{ route('public.home') }}#demo" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                        Try the 10-Second Live Demo
                    </a>
                </div>
            </div>

            <!-- 1-Line Embed Box -->
            <div class="mt-12 rounded-2xl border border-slate-200 bg-slate-900 p-6 text-slate-100 shadow-sm dark:border-slate-800">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">1-Line Chat Widget Script</span>
                    <button
                        type="button"
                        data-copy-target="chat-widget-embed-code"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700"
                    >
                        Copy Snippet
                    </button>
                </div>
                <pre id="chat-widget-embed-code" class="mt-3 overflow-x-auto text-sm font-mono text-emerald-300">{{ $snippet }}</pre>
            </div>
        </div>
    </section>

    <!-- What the Widget Ships With -->
    <section class="border-t border-slate-100 py-16 dark:border-slate-800">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">
                Built for speed, accuracy, and clean design
            </h2>
            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Shadow DOM CSS Isolation</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Your theme styles never leak into the widget, and HelpKiwi never touches your page CSS. Loads asynchronously at under 15 KB gzipped with zero <code class="text-xs">innerHTML</code>.
                    </p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Grounded Answers + Source Citations</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Replies are strictly grounded in your crawled pages, custom URLs, uploaded TXT/MD/PDF files, and Q&amp;A snippets—with clickable source pills and 👍/👎 ratings.
                    </p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Lead Capture &amp; Email Handoff</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Enable optional or required pre-chat name/email fields, show business hours status, and route unanswered questions to your inbox with a 3-bullet AI summary.
                    </p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Brand Themes &amp; Auto RTL/LTR</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Match your brand accent color, choose Light, Dark, or Auto mode, configure starter questions, and support Hebrew, Arabic, English, and more automatically.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Step-by-step Setup, Verification & Removal -->
    <section class="border-t border-slate-100 bg-slate-50 py-16 dark:border-slate-800 dark:bg-slate-900/60">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Step-by-step setup</h2>
            <ol class="mt-6 space-y-4 text-sm text-slate-700 dark:text-slate-300">
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">1. Create your site &amp; crawl pages:</strong> Sign up free, enter your website URL, and let HelpKiwi crawl your public pages (or add custom URLs, files, and Q&amp;A snippets).
                </li>
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">2. Customize appearance &amp; Allowed Domains:</strong> Set your accent color, greeting, starter questions, and lock your <code class="text-xs">hk_</code> site key to your domain in Security settings.
                </li>
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">3. Paste the 1-line script before <code class="text-xs">&lt;/body&gt;</code>:</strong> Copy your embed snippet from the Embed page and paste it into your site template or tag manager.
                </li>
            </ol>

            <div class="mt-10 grid gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Verify your installation</h3>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
                        <li>Open your site in a private/incognito window and confirm the floating launcher appears in your chosen corner.</li>
                        <li>Ask a question covered by one of your crawled pages and confirm the answer includes a clickable source citation.</li>
                        <li>Check your HelpKiwi Conversations inbox to confirm the thread logged cleanly.</li>
                    </ul>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Clean removal anytime</h3>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Delete the single <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800">&lt;script src=".../widget.js"&gt;</code> line from your template. HelpKiwi leaves behind zero database tables, zero leftover CSS files, and zero site modifications.
                    </p>
                </div>
            </div>

            <!-- Platform Guides & CTA -->
            <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Platform-specific install guides</h3>
                <div class="mt-4 flex flex-wrap gap-3 text-sm">
                    <a href="{{ route('public.platforms.wordpress') }}" class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-700 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:text-slate-200">WordPress Install Guide →</a>
                    <a href="{{ route('public.platforms.shopify') }}" class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-700 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:text-slate-200">Shopify Install Guide →</a>
                    <a href="{{ route('public.platforms.html') }}" class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-700 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:text-slate-200">HTML &amp; Static Site Guide →</a>
                    <a href="{{ route('public.pricing') }}" class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-700 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:text-slate-200">View Pricing →</a>
                    <a href="{{ route('public.docs') }}" class="rounded-lg border border-slate-200 px-4 py-2 font-medium text-slate-700 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:text-slate-200">Full Docs &amp; JS API →</a>
                </div>
            </div>
        </div>
    </section>
@endsection
