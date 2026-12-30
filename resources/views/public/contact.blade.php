@extends('layouts.public')

@section('title', 'Contact Support — HelpKiwi')
@section('meta_description', 'Get in touch with the HelpKiwi team for support, billing questions, or feedback.')

@section('content')
    <section class="py-16 sm:py-24">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-10">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">Contact</span>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Talk to the HelpKiwi team</h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    Have a question about installing the widget, upgrading your plan, or custom crawling needs? We reply to all messages within one business day.
                </p>

                {{-- Anti-scraper click-to-reveal email --}}
                <div class="mt-8 rounded-xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-950">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Support Email</div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        To protect our inbox from automated spam scrapers, click below to reveal our support address.
                    </p>

                    <div class="mt-4">
                        <button
                            type="button"
                            data-reveal-email
                            data-u="{{ $obfuscatedUser }}"
                            data-d="{{ $obfuscatedDomain }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:opacity-90 dark:text-slate-950"
                        >
                            Reveal Support Email
                        </button>

                        <div data-revealed-email class="hidden pt-1 text-sm text-slate-800 dark:text-slate-200"></div>
                    </div>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('public.docs') }}" class="rounded-xl border border-slate-200 p-4 hover:border-[var(--color-primary)] dark:border-slate-800">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Install Documentation</div>
                        <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Copy-paste snippets &amp; JS API reference</div>
                    </a>
                    <a href="{{ route('public.help.index') }}" class="rounded-xl border border-slate-200 p-4 hover:border-[var(--color-primary)] dark:border-slate-800">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Help Center</div>
                        <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Setup, crawling, security &amp; billing guides</div>
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
