@extends('layouts.public')

@section('title', 'Terms of Service — HelpKiwi')
@section('meta_description', 'Terms of Service for using HelpKiwi website support widgets and owner dashboard.')

@section('content')
    <section class="py-16 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Terms of Service</h1>
            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Last updated: December 2026</p>

            <div class="mt-8 space-y-6 text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">1. Service Overview</h2>
                    <p class="mt-2">HelpKiwi provides a hosted website crawling, knowledge-base distillation, and embeddable AI chat widget service. By creating an account or embedding our script, you agree to these terms.</p>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">2. Authorized Websites Only</h2>
                    <p class="mt-2">You may only crawl and attach HelpKiwi to websites that you own or have explicit permission to manage. Attempting to crawl private networks, internal hosts, or unauthorized third-party sites is strictly prohibited.</p>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">3. Plans, Quotas &amp; Billing</h2>
                    <p class="mt-2">Monthly AI reply and page limits follow your active plan (Free, Starter, or Pro). Subscriptions renew monthly and may be canceled anytime from your Owner Dashboard.</p>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">4. AI Output Disclaimer</h2>
                    <p class="mt-2">Although HelpKiwi uses strict no-hallucination guardrails grounded in your website content, you remain responsible for reviewing your crawled pages, Q&amp;A snippets, and customer communications.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
