@extends('layouts.public')

@section('title', config('seo.pages.home.title', 'Free AI Chatbot & Chat Widget for Websites | HelpKiwi'))
@section('meta_description', config('seo.pages.home.description', 'Add an AI chatbot to your website with one line of code. Answer questions from your pages and FAQs, capture leads, and send unanswered questions to your team by email.'))

@php
    $appUrl = rtrim((string) config('app.url'), '/');
    $brandName = (string) config('seo.brand_name', 'HelpKiwi');
    $slogan = (string) config('seo.slogan', 'Smarter support. Happier customers.');
    $ogImage = $appUrl.'/'.ltrim((string) config('seo.default_og_image', '/og-image.svg'), '/');

    $faqs = [
        [
            'q' => 'Will the HelpKiwi chat widget slow down my website or break my CSS?',
            'a' => 'No. widget.js is under 15 KB gzipped, loads asynchronously, and renders inside an isolated Shadow DOM so your page styles and layout stay completely untouched.',
        ],
        [
            'q' => 'What happens if a visitor asks something that is not on my website?',
            'a' => 'HelpKiwi refuses to guess. It politely lets the visitor know it does not have that detail, offers an inline email handoff form that sends your team a 3-bullet AI summary, and flags the question in your dashboard for 1-Click Teach.',
        ],
        [
            'q' => 'What content can I train my AI chatbot on?',
            'a' => 'You can crawl your public website pages (with URL path and CSS selector exclusions), add custom URLs, upload TXT, Markdown, or PDF files, and create custom Q&A snippets at any time.',
        ],
        [
            'q' => 'Can someone copy my script tag and steal my AI replies?',
            'a' => 'No. Every API request verifies the browser Origin header against your Allowed Domains whitelist, applies per-IP rate limiting, and lets you regenerate your hk_ site key anytime.',
        ],
        [
            'q' => 'Does HelpKiwi work with WordPress, Shopify, and custom HTML sites?',
            'a' => 'Yes. Anywhere you can paste a single HTML script tag—including WordPress, Shopify, Wix, Squarespace, static HTML, and SPAs—HelpKiwi works out of the box without heavy plugins.',
        ],
    ];

    $organizationSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $brandName,
        'slogan' => $slogan,
        'url' => $appUrl.'/',
        'logo' => $appUrl.'/favicon.svg',
        'image' => $ogImage,
    ];

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $brandName,
        'url' => $appUrl.'/',
        'description' => config('seo.pages.home.description'),
    ];

    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn (array $faq): array => [
            '@type' => 'Question',
            'name' => $faq['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['a'],
            ],
        ], $faqs),
    ];
@endphp

@push('structured_data')
<script type="application/ld+json">{!! json_encode($organizationSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <!-- Hero + Side-by-Side Widget Demonstration -->
    <section id="demo" class="relative overflow-hidden bg-gradient-to-b from-slate-100/80 via-white to-white pb-20 pt-14 dark:from-slate-900 dark:via-slate-950 dark:to-slate-950 sm:pt-20 lg:pb-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-center lg:gap-12">
                <!-- Left: Headline + 10-Second Live URL Demo -->
                <div class="text-left lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full border border-slate-900 bg-slate-900 px-3.5 py-1 text-xs font-semibold text-white shadow-sm dark:border-slate-700 dark:bg-slate-800/90 dark:text-slate-100">
                        <span class="h-1.5 w-1.5 rounded-full bg-green-400"></span>
                        {{ $slogan }}
                    </span>

                    <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] tracking-tight text-slate-900 dark:text-slate-100 sm:text-5xl lg:text-6xl">
                        Add an <span class="text-[var(--color-primary)]">AI chatbot</span> to your website
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 dark:text-slate-300 sm:text-lg">
                        Answer visitor questions from your pages, files, and FAQs with clickable source citations, capture leads before chat, and send unanswered questions to your team by email—using one
                        <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm font-mono text-slate-800 dark:bg-slate-800 dark:text-slate-200">&lt;script&gt;</code>
                        tag under 15 KB gzipped.
                    </p>

                    <!-- 10-Second Live URL Demo Box -->
                    <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-4 shadow-xl shadow-slate-200/60 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none sm:p-5">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-left">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">
                                10-Second Live URL Demo
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">Previews up to 5 public pages — no signup required</span>
                        </div>

                        <form data-demo-form class="flex flex-col gap-3 sm:flex-row">
                            <label for="demo-url-input" class="sr-only">Your website URL</label>
                            <input
                                id="demo-url-input"
                                data-demo-url
                                type="text"
                                placeholder="https://yourwebsite.com"
                                required
                                class="w-full flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                            >
                            <button
                                type="submit"
                                data-demo-submit
                                class="kiwi-shine inline-flex shrink-0 items-center justify-center rounded-xl px-6 py-3 text-sm font-semibold text-white transition hover:brightness-105 disabled:opacity-60 dark:text-slate-950"
                            >
                                Build My Widget
                            </button>
                        </form>

                        <!-- Crawling status -->
                        <div data-demo-status class="mt-4 hidden rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <div class="flex items-center gap-2.5">
                                <svg class="h-4 w-4 animate-spin text-[var(--color-primary)]" viewBox="0 0 24 24" fill="none">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span>Crawling your pages and distilling clean Markdown... this usually takes 3–8 seconds.</span>
                            </div>
                        </div>

                        <!-- Error -->
                        <div data-demo-error class="mt-4 hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-left text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/60 dark:text-red-300"></div>

                        <!-- Result -->
                        <div data-demo-result class="mt-4 hidden rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-left dark:border-emerald-900/60 dark:bg-emerald-950/50">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">
                                        Live widget ready for <span data-demo-title></span>!
                                    </div>
                                    <div class="mt-1 text-xs text-emerald-800 dark:text-emerald-300">
                                        Crawled <strong data-demo-pages-count>0</strong> page(s) ·
                                        <strong data-demo-tokens-count>0</strong> tokens distilled.
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    data-demo-open-chat
                                    class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                                >
                                    Open Live Demo Chat
                                </button>
                            </div>
                            <ul data-demo-pages-list class="mt-3 space-y-1 border-t border-emerald-200/70 pt-2.5 dark:border-emerald-900/60"></ul>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-500 dark:text-slate-400">
                        <span>Free plan: 100 AI replies/month</span>
                        <span>•</span>
                        <span>Works with <a href="{{ route('public.platforms.wordpress') }}" class="font-medium text-slate-700 underline decoration-slate-300 hover:text-[var(--color-primary)] dark:text-slate-300">WordPress</a>, <a href="{{ route('public.platforms.shopify') }}" class="font-medium text-slate-700 underline decoration-slate-300 hover:text-[var(--color-primary)] dark:text-slate-300">Shopify</a> &amp; <a href="{{ route('public.platforms.html') }}" class="font-medium text-slate-700 underline decoration-slate-300 hover:text-[var(--color-primary)] dark:text-slate-300">HTML</a></span>
                        <span>•</span>
                        <span>Auto RTL/LTR</span>
                    </div>
                </div>

                <!-- Right: Live Widget Demonstration Card -->
                <div class="relative mx-auto w-full max-w-md lg:col-span-5 lg:ml-auto lg:mr-0">
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_24px_60px_-24px_rgba(15,23,42,0.35)] dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                        <!-- Mini Browser / Host Site Topbar -->
                        <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/90 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/70">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                                <span class="ml-2 rounded-md border border-slate-200 bg-white px-2.5 py-0.5 font-mono text-[11px] text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                                    yourstore.com/pricing
                                </span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                Page-aware
                            </span>
                        </div>

                        <!-- Simulated Embedded HelpKiwi Chat Panel -->
                        <div class="p-5 sm:p-6">
                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg dark:border-slate-800 dark:bg-slate-950">
                                <!-- Widget Header -->
                                <div class="flex items-center justify-between bg-slate-900 px-4 py-3 text-white dark:bg-slate-800">
                                    <div class="flex items-center gap-2.5">
                                        <x-brand-icon class="h-8 w-8 shrink-0 drop-shadow-sm" />
                                        <div>
                                            <div class="text-xs font-bold leading-tight">Acme Store Support</div>
                                            <div class="flex items-center gap-1 text-[10px] text-emerald-300">
                                                <span class="h-1.5 w-1.5 rounded-full bg-green-400"></span>
                                                Instant AI answers · 24/7
                                            </div>
                                        </div>
                                    </div>
                                    <span class="rounded-md bg-white/10 px-2 py-0.5 font-mono text-[10px] text-slate-200">
                                        Shadow DOM
                                    </span>
                                </div>

                                <!-- Chat Messages -->
                                <div class="space-y-3.5 bg-slate-50/70 p-4 text-xs dark:bg-slate-950">
                                    <!-- Visitor Message -->
                                    <div class="flex justify-end">
                                        <div class="max-w-[82%] rounded-2xl rounded-br-sm bg-slate-900 px-3.5 py-2.5 text-white shadow-sm dark:bg-slate-800">
                                            Do you offer 30-day refunds and ship to Europe?
                                        </div>
                                    </div>

                                    <!-- Grounded AI Reply with Citations -->
                                    <div class="flex justify-start">
                                        <div class="max-w-[88%] space-y-2.5 rounded-2xl rounded-bl-sm border border-slate-200 bg-white px-3.5 py-3 text-slate-700 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                                            <p class="leading-relaxed">
                                                Yes! All plans include a <strong>30-day full refund</strong>, and standard shipping to Europe takes <strong>4–7 business days</strong>.
                                            </p>
                                            <div class="flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-2 dark:border-slate-800">
                                                <span class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Sources:</span>
                                                <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                    Refund Policy ↗
                                                </span>
                                                <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                    Shipping FAQ ↗
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Starter Chips -->
                                    <div class="flex flex-wrap gap-1.5 pt-1">
                                        <span class="rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                                            How fast is setup?
                                        </span>
                                        <span class="rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                                            Email the team
                                        </span>
                                    </div>
                                </div>

                                <!-- Widget Footer -->
                                <div class="flex items-center justify-between border-t border-slate-100 bg-white px-4 py-2.5 text-[11px] text-slate-400 dark:border-slate-800 dark:bg-slate-900">
                                    <span>Ask a question...</span>
                                    <span class="font-medium text-slate-500 dark:text-slate-400">Powered by Help<span class="text-[var(--color-primary)]">Kiwi</span> AI</span>
                                </div>
                            </div>

                            <!-- Floating Launcher Preview Pill -->
                            <div class="mt-4 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                                <span>Strictly grounded · No hallucinations</span>
                                <x-brand-icon class="h-10 w-10 drop-shadow-md" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3-Step Guide -->
    <section id="how-it-works" class="border-t border-slate-100 py-20 dark:border-slate-800">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-4xl">
                    Paste URL → Customize → Add 1 <code class="text-[var(--color-primary)]">&lt;script&gt;</code>
                </h2>
                <p class="mt-3 text-base text-slate-600 dark:text-slate-400">
                    No complex flow builders, no vector DB ops, and no bloated third-party iframes.
                </p>
            </div>

            <div class="mt-14 grid gap-8 md:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--color-primary)] text-sm font-bold text-white dark:text-slate-950">1</div>
                    <h3 class="mt-5 text-lg font-semibold text-slate-900 dark:text-slate-100">Paste your website URL</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        We crawl your <code class="text-xs">sitemap.xml</code> and internal pages, respect your URL path and CSS exclusions, and let you add custom URLs, uploaded files, or Q&amp;A snippets.
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--color-primary)] text-sm font-bold text-white dark:text-slate-950">2</div>
                    <h3 class="mt-5 text-lg font-semibold text-slate-900 dark:text-slate-100">Customize your chat widget</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Pick your accent color, light/dark/auto theme, greeting, starter questions, pre-chat lead capture fields, and business hours indicator in the live Widget Designer.
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--color-primary)] text-sm font-bold text-white dark:text-slate-950">3</div>
                    <h3 class="mt-5 text-lg font-semibold text-slate-900 dark:text-slate-100">Add 1 tiny &lt;script&gt; tag</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Paste one asynchronous script tag before <code class="text-xs">&lt;/body&gt;</code>. Shadow DOM keeps your styling untouched and your site fast.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Shipped Feature Grid -->
    <section class="bg-slate-50 py-20 dark:bg-slate-900/60">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-4xl">
                    Built for accuracy, speed, and real business owners
                </h2>
                <p class="mt-3 text-base text-slate-600 dark:text-slate-400">
                    Every feature is shipped and ready to answer visitors honestly, capture leads, and route unanswered questions to your inbox.
                </p>
            </div>

            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @php
                    $features = [
                        ['title' => 'Website Crawling, Exclusions & Uploads', 'desc' => 'Crawl your site automatically, exclude noisy URL paths or CSS selectors, add custom URLs, upload TXT/Markdown/PDF files, and manage Q&A snippets.'],
                        ['title' => 'Clickable Source Citations & No-Hallucination', 'desc' => 'Answers strictly from your knowledge base with clickable source pills pointing back to the exact pages used—never inventing prices or policies.'],
                        ['title' => '1-Click Teach, Ratings & Private Team Notes', 'desc' => 'Visitors rate replies with 👍/👎. Close the full support loop from one inbox: teach missing answers in one click, log private team follow-up notes, and mark threads resolved.'],
                        ['title' => 'Pre-Chat Leads, Email Handoff & Click Tracking', 'desc' => 'Collect visitor name and email before chat, track "Email the team" handoff clicks (even if unsubmitted), and receive a crisp 3-bullet AI summary directly in your inbox.'],
                        ['title' => 'Business Hours & Auto RTL/Multilingual', 'desc' => 'Display your team’s online/offline business hours status and automatically switch between RTL (Hebrew, Arabic, Persian, Urdu) and LTR per message.'],
                        ['title' => '1-Line Shadow DOM Embed & Domain Lock', 'desc' => 'Under 15 KB gzipped with zero CSS conflicts, Origin-header Allowed Domains protection, per-IP rate limiting, and instant hk_ key rotation.'],
                    ];
                @endphp

                @foreach ($features as $feature)
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <h3 class="mt-4 text-base font-semibold text-slate-900 dark:text-slate-100">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $feature['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Interactive Widget Showcase + Platform Links -->
    <section class="py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-2">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">Widget Showcase</span>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        Looks native on every site, desktop and mobile
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-slate-600 dark:text-slate-400">
                        Visitors see your brand color, custom greeting, starter questions, and business hours status. Page-aware context tells the AI which URL the visitor is currently reading so answers stay laser-relevant.
                    </p>
                    <ul class="mt-6 space-y-3 text-sm text-slate-700 dark:text-slate-300">
                        <li class="flex items-center gap-2.5">
                            <span class="h-2 w-2 rounded-full bg-[var(--color-primary)]"></span>
                            Light, Dark, and Auto system theme modes with Shadow DOM isolation
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="h-2 w-2 rounded-full bg-[var(--color-primary)]"></span>
                            Safe Markdown formatting, clickable source citations, and zero innerHTML
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="h-2 w-2 rounded-full bg-[var(--color-primary)]"></span>
                            Pre-chat lead capture + inline email handoff with 3-bullet summary
                        </li>
                    </ul>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                            Create Your Free Widget
                        </a>
                        <a href="{{ route('public.chat-widget') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                            Explore the AI Chat Widget
                        </a>
                    </div>
                </div>

                <!-- Visual Mockup Card -->
                <div class="rounded-3xl border border-slate-200 bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950 p-6 shadow-2xl dark:border-slate-800 sm:p-8">
                    <div class="mx-auto max-w-sm overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-slate-900">
                        <div class="flex items-center justify-between bg-[var(--color-primary)] px-4 py-3 text-white dark:text-slate-950">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20 text-xs font-bold">HK</span>
                                <div>
                                    <div class="text-sm font-semibold">Acme Support</div>
                                    <div class="text-[11px] opacity-90">AI Assistant · Replies instantly</div>
                                </div>
                            </div>
                            <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                        </div>
                        <div class="space-y-3 bg-slate-50 p-4 text-xs dark:bg-slate-950">
                            <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-white p-3 text-slate-700 shadow-sm dark:bg-slate-800 dark:text-slate-200">
                                Hi! How can I help you today?
                            </div>
                            <div class="ml-auto max-w-[85%] rounded-2xl rounded-tr-sm bg-[var(--color-primary)] p-3 text-white dark:text-slate-950">
                                Do you offer a 30-day money-back guarantee?
                            </div>
                            <div class="max-w-[90%] rounded-2xl rounded-tl-sm bg-white p-3 text-slate-700 shadow-sm dark:bg-slate-800 dark:text-slate-200">
                                Yes! All paid plans include a <strong>30-day no-questions-asked refund</strong>. You can cancel anytime from your billing page.
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-700 dark:text-slate-300">Pricing Policy ↗</span>
                                </div>
                            </div>
                        </div>
                        <div class="border-t border-slate-100 bg-white px-4 py-2.5 text-[11px] text-slate-400 dark:border-slate-800 dark:bg-slate-900">
                            Ask a question...
                        </div>
                    </div>
                </div>
            </div>

            <!-- Platform Install Strip -->
            <div class="mt-16 rounded-2xl border border-slate-200 bg-slate-50/70 p-6 dark:border-slate-800 dark:bg-slate-900/60 sm:p-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Install on your platform in 60 seconds</h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Follow our step-by-step embed guides for your stack—no heavy plugins required.</p>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <a href="{{ route('public.platforms.wordpress') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">WordPress Guide</a>
                        <a href="{{ route('public.platforms.shopify') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Shopify Guide</a>
                        <a href="{{ route('public.platforms.html') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">HTML Guide</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Teaser -->
    <section class="border-t border-slate-100 bg-slate-50 py-20 dark:border-slate-800 dark:bg-slate-900/60">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-4xl">Simple, transparent pricing</h2>
                <p class="mt-3 text-base text-slate-600 dark:text-slate-400">Start free in 60 seconds. Upgrade only when your traffic grows.</p>
            </div>

            <div class="mt-12 grid gap-6 lg:grid-cols-3">
                @foreach ($plans as $key => $plan)
                    <div class="flex flex-col justify-between rounded-2xl border {{ $key === 'starter' ? 'border-[var(--color-primary)] ring-2 ring-[var(--color-primary)]/15' : 'border-slate-200 dark:border-slate-800' }} bg-white p-7 shadow-sm dark:bg-slate-900">
                        <div>
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $plan['name'] }}</h3>
                                @if ($key === 'starter')
                                    <span class="rounded-full bg-[var(--color-primary-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--color-primary-text)]">Popular</span>
                                @endif
                            </div>
                            <div class="mt-4 flex items-baseline gap-1">
                                <span class="text-4xl font-bold text-slate-900 dark:text-slate-100">${{ $plan['price_monthly'] }}</span>
                                <span class="text-sm text-slate-500 dark:text-slate-400">/month</span>
                            </div>
                            <ul class="mt-6 space-y-2.5 text-sm text-slate-600 dark:text-slate-300">
                                <li>{{ $plan['max_sites'] }} {{ $plan['max_sites'] === 1 ? 'website' : 'websites' }}</li>
                                <li>Up to {{ number_format($plan['max_pages_per_site']) }} crawled pages/site</li>
                                <li>{{ number_format($plan['max_replies_per_month']) }} AI replies/month</li>
                                <li>{{ $plan['show_badge'] ? 'Includes subtle HelpKiwi badge' : 'No HelpKiwi branding badge' }}</li>
                            </ul>
                        </div>
                        <a
                            href="{{ route('register') }}"
                            class="mt-8 block rounded-xl {{ $key === 'starter' ? 'bg-[var(--color-primary)] text-white hover:opacity-90 dark:text-slate-950' : 'border border-slate-200 bg-white text-slate-900 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700' }} px-4 py-2.5 text-center text-sm font-semibold"
                        >
                            {{ $plan['price_monthly'] === 0 ? 'Start Free' : 'Get ' . $plan['name'] }}
                        </a>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 text-center">
                <a href="{{ route('public.pricing') }}" class="text-sm font-semibold text-[var(--color-primary)] hover:underline">
                    Compare all plan features &amp; FAQ →
                </a>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-center text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Frequently asked questions</h2>
            <div class="mt-10 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-900">
                @foreach ($faqs as $faq)
                    <details class="group p-6">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span>{{ $faq['q'] }}</span>
                            <span class="ml-4 text-slate-400 transition group-open:rotate-45">+</span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endsection
