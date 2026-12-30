@extends('layouts.public')

@section('title', config('seo.pages.html.title', 'Add an AI Chat Widget to Any HTML Website (1-Line Script) | HelpKiwi'))
@section('meta_description', config('seo.pages.html.description', 'Drop one async script tag before </body> to add an AI chatbot to any static HTML site, landing page, or SPA. Under 15 KB gzipped with Shadow DOM isolation.'))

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
                    HTML &amp; Static Sites · 1-Line Async Script · Zero Dependencies
                </span>
                <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-5xl">
                    Add an <span class="text-[var(--color-primary)]">AI chat widget to HTML</span> with one line of code
                </h1>
                <p class="mt-5 text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                    Works on plain HTML, Netlify, Vercel, GitHub Pages, Cloudflare Pages, Astro, Laravel, React, and Vue. Drop one asynchronous <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm font-mono dark:bg-slate-800">&lt;script&gt;</code> tag before <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm font-mono dark:bg-slate-800">&lt;/body&gt;</code>—under 15 KB gzipped, Shadow DOM isolated, and zero <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm font-mono dark:bg-slate-800">innerHTML</code>.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="rounded-xl bg-[var(--color-primary)] px-6 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                        Get Your Free Embed Code
                    </a>
                    <a href="{{ route('public.docs') }}" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                        View Full JS API Docs
                    </a>
                </div>
            </div>

            <!-- Embed Snippet -->
            <div class="mt-12 rounded-2xl border border-slate-200 bg-slate-900 p-6 text-slate-100 shadow-sm dark:border-slate-800">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Minimal HTML Example</span>
                    <button
                        type="button"
                        data-copy-target="html-embed-code"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700"
                    >
                        Copy Snippet
                    </button>
                </div>
                <pre id="html-embed-code" class="mt-3 overflow-x-auto text-sm font-mono text-emerald-300">{{ $snippet }}</pre>
            </div>
        </div>
    </section>

    <!-- Step-by-Step Instructions -->
    <section class="border-t border-slate-100 py-16 dark:border-slate-800">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">
                Step-by-step HTML installation
            </h2>
            <ol class="mt-6 space-y-4 text-sm text-slate-700 dark:text-slate-300">
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">1. Create your site &amp; crawl pages:</strong> Sign up free on HelpKiwi, enter your live URL, and crawl your pages (or upload Markdown/TXT/PDF docs and add Q&amp;A snippets).
                </li>
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">2. Paste before <code class="text-xs">&lt;/body&gt;</code>:</strong> Place the <code class="text-xs">&lt;script src="{{ $appUrl }}/widget.js" data-site="hk_..." async&gt;&lt;/script&gt;</code> tag right before <code class="text-xs">&lt;/body&gt;</code> in your shared layout or <code class="text-xs">index.html</code>.
                </li>
                <li class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <strong class="text-slate-900 dark:text-slate-100">3. Optional JS API control:</strong> Programmatically open, close, or toggle the chat panel from any button on your page using <code class="text-xs">window.HelpKiwi.open()</code>, <code class="text-xs">window.HelpKiwi.close()</code>, or <code class="text-xs">window.HelpKiwi.toggle()</code>.
                </li>
            </ol>

            <!-- SPA & CSP Notes -->
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">SPA &amp; Security notes</h3>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700 dark:text-slate-300">
                    <li>For React, Vue, Next.js, or Svelte SPAs, HelpKiwi reads <code class="text-xs">window.location.href</code> and <code class="text-xs">document.title</code> on every message so client-side navigation stays page-aware automatically.</li>
                    <li>Every widget API call validates the browser <code class="text-xs">Origin</code> header against your Allowed Domains whitelist in HelpKiwi Security settings.</li>
                    <li>All replies render with safe DOM node construction (zero <code class="text-xs">innerHTML</code>) inside a Shadow DOM root.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Verification & Removal -->
    <section class="border-t border-slate-100 bg-slate-50 py-16 dark:border-slate-800 dark:bg-slate-900/60">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Verify your HTML embed</h2>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
                        <li>Deploy your HTML file and open it over HTTPS (local <code class="text-xs">file://</code> URLs do not send a domain Origin header).</li>
                        <li>Open DevTools Network tab to confirm <code class="text-xs">widget.js</code> loads asynchronously with HTTP 200.</li>
                        <li>Send a test question in the widget and verify a grounded answer with clickable source citations.</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Clean removal anytime</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Delete the single <code class="rounded bg-slate-100 px-1 text-xs dark:bg-slate-800">&lt;script&gt;</code> tag from your HTML file and redeploy. No external stylesheets, polyfills, or build-step packages to uninstall.
                    </p>
                </div>
            </div>

            <!-- Internal Links & CTA -->
            <div class="mt-10 flex flex-col justify-between gap-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">More install guides</h3>
                    <div class="mt-2 flex flex-wrap gap-4 text-sm font-medium text-[var(--color-primary)]">
                        <a href="{{ route('public.chat-widget') }}" class="hover:underline">AI Chat Widget Overview</a>
                        <a href="{{ route('public.platforms.wordpress') }}" class="hover:underline">WordPress Guide</a>
                        <a href="{{ route('public.platforms.shopify') }}" class="hover:underline">Shopify Guide</a>
                        <a href="{{ route('public.docs') }}" class="hover:underline">Docs &amp; JS API</a>
                    </div>
                </div>
                <a href="{{ route('register') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950">
                    Start Free Now
                </a>
            </div>
        </div>
    </section>
@endsection
