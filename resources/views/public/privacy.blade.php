@extends('layouts.public')

@section('title', 'Privacy Policy — HelpKiwi')
@section('meta_description', 'How HelpKiwi handles website content, visitor chat sessions, and lead handoff emails.')

@section('content')
    <section class="py-16 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Privacy Policy</h1>
            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Last updated: December 2026</p>

            <div class="mt-8 space-y-6 text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">1. Data We Collect</h2>
                    <p class="mt-2">For account owners, we store your name, email address, site configurations, crawled public webpage Markdown, and custom Q&amp;A snippets. For widget visitors, we store anonymous session IDs, chat messages, and any email address voluntarily submitted through the handoff form.</p>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">2. How Data Is Used</h2>
                    <p class="mt-2">Your crawled content and snippets are used solely to generate AI support replies for your own widget. We never sell visitor conversations or email addresses to third parties.</p>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">3. Security &amp; Retention</h2>
                    <p class="mt-2">All widget traffic is verified against your Allowed Domains whitelist and rate-limited per IP. You can delete individual crawled pages, snippets, or an entire site and all associated conversations at any time from your dashboard.</p>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">4. Contact</h2>
                    <p class="mt-2">Questions about privacy or data deletion? Visit our <a href="{{ route('public.contact') }}" class="text-[var(--color-primary)] underline">Contact page</a> to reach our team.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
