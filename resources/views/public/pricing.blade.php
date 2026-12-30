@extends('layouts.public')

@section('title', config('seo.pages.pricing.title', 'Pricing — Free, Starter & Pro Plans | HelpKiwi'))
@section('meta_description', config('seo.pages.pricing.description', 'Simple monthly pricing for HelpKiwi. Free ($0), Starter ($9/mo), and Pro ($29/mo) plans with predictable AI reply limits.'))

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
        'name' => config('seo.brand_name', 'HelpKiwi'),
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'url' => $appUrl.'/pricing',
        'description' => config('seo.pages.pricing.description'),
        'offers' => $offers,
    ];
@endphp
<script type="application/ld+json">{!! json_encode($softwareSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <section class="bg-gradient-to-b from-slate-100/80 to-white py-16 dark:from-slate-900 dark:to-slate-950 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">Pricing</span>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-5xl">
                    Flat, predictable pricing for growing sites
                </h1>
                <p class="mt-4 text-base text-slate-600 dark:text-slate-400">
                    Start free with 100 AI replies/month. No per-seat fees, no surprise token bills.
                </p>
            </div>

            <!-- Plan Cards -->
            <div class="mt-14 grid gap-8 lg:grid-cols-3">
                @foreach ($plans as $key => $plan)
                    <div class="flex flex-col justify-between rounded-2xl border {{ $key === 'starter' ? 'border-[var(--color-primary)] ring-2 ring-[var(--color-primary)]/15' : 'border-slate-200 dark:border-slate-800' }} bg-white p-8 shadow-sm dark:bg-slate-900">
                        <div>
                            <div class="flex items-center justify-between">
                                <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ $plan['name'] }}</h2>
                                @if ($key === 'starter')
                                    <span class="rounded-full bg-[var(--color-primary-soft)] px-3 py-0.5 text-xs font-semibold text-[var(--color-primary-text)]">Most Popular</span>
                                @endif
                            </div>
                            <div class="mt-4 flex items-baseline gap-1">
                                <span class="text-5xl font-bold tracking-tight text-slate-900 dark:text-slate-100">${{ $plan['price_monthly'] }}</span>
                                <span class="text-sm text-slate-500 dark:text-slate-400">/month</span>
                            </div>

                            <ul class="mt-8 space-y-3 text-sm text-slate-700 dark:text-slate-300">
                                <li class="flex items-center gap-2.5">
                                    <span class="font-bold text-[var(--color-primary)]">✓</span>
                                    {{ $plan['max_sites'] }} {{ $plan['max_sites'] === 1 ? 'website' : 'websites' }}
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="font-bold text-[var(--color-primary)]">✓</span>
                                    Up to {{ number_format($plan['max_pages_per_site']) }} crawled pages per site
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="font-bold text-[var(--color-primary)]">✓</span>
                                    {{ number_format($plan['max_replies_per_month']) }} AI replies / month
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="font-bold text-[var(--color-primary)]">✓</span>
                                    Unlimited Custom Q&amp;A Snippets &amp; 1-Click Teach
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="font-bold text-[var(--color-primary)]">✓</span>
                                    {{ $plan['show_badge'] ? 'Subtle "Powered by HelpKiwi" badge' : 'Remove HelpKiwi branding badge' }}
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="font-bold text-[var(--color-primary)]">✓</span>
                                    {{ $plan['auto_recrawl'] ? 'Automatic weekly re-crawling' : 'On-demand manual re-crawling' }}
                                </li>
                            </ul>
                        </div>

                        <a
                            href="{{ auth()->check() ? route('author.plans.index') : route('register') }}"
                            class="mt-8 block rounded-xl {{ $key === 'starter' ? 'bg-[var(--color-primary)] text-white hover:opacity-90 dark:text-slate-950' : 'border border-slate-300 bg-white text-slate-900 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700' }} px-4 py-3 text-center text-sm font-semibold"
                        >
                            {{ $plan['price_monthly'] === 0 ? 'Start Free' : 'Choose ' . $plan['name'] }}
                        </a>
                    </div>
                @endforeach
            </div>

            <!-- Comparison Table -->
            <div class="mt-20">
                <h2 class="text-center text-2xl font-bold text-slate-900 dark:text-slate-100">Full Feature Comparison</h2>
                <div class="mt-8 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                            <tr>
                                <th class="px-6 py-4">Feature</th>
                                <th class="px-6 py-4">Free ($0)</th>
                                <th class="px-6 py-4 text-[var(--color-primary)]">Starter ($9/mo)</th>
                                <th class="px-6 py-4">Pro ($29/mo)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                            <tr>
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">Websites</td>
                                <td class="px-6 py-3.5">1</td>
                                <td class="px-6 py-3.5 font-semibold text-[var(--color-primary)]">1</td>
                                <td class="px-6 py-3.5">5</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">Crawled pages per site</td>
                                <td class="px-6 py-3.5">15</td>
                                <td class="px-6 py-3.5 font-semibold text-[var(--color-primary)]">50</td>
                                <td class="px-6 py-3.5">200</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">Monthly AI replies</td>
                                <td class="px-6 py-3.5">100</td>
                                <td class="px-6 py-3.5 font-semibold text-[var(--color-primary)]">2,000</td>
                                <td class="px-6 py-3.5">10,000</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">No-Hallucination &amp; 1-Click Teach</td>
                                <td class="px-6 py-3.5">Included</td>
                                <td class="px-6 py-3.5">Included</td>
                                <td class="px-6 py-3.5">Included</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">Email Handoff + 3-Bullet AI Summary</td>
                                <td class="px-6 py-3.5">Included</td>
                                <td class="px-6 py-3.5">Included</td>
                                <td class="px-6 py-3.5">Included</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">Remove "Powered by HelpKiwi" badge</td>
                                <td class="px-6 py-3.5 text-slate-400">—</td>
                                <td class="px-6 py-3.5 font-semibold text-emerald-700 dark:text-emerald-400">Yes</td>
                                <td class="px-6 py-3.5 font-semibold text-emerald-700 dark:text-emerald-400">Yes</td>
                            </tr>
                            <tr>
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">Weekly automatic re-crawl</td>
                                <td class="px-6 py-3.5 text-slate-400">—</td>
                                <td class="px-6 py-3.5 text-slate-400">—</td>
                                <td class="px-6 py-3.5 font-semibold text-emerald-700 dark:text-emerald-400">Yes</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pricing FAQ -->
            <div class="mx-auto mt-20 max-w-3xl">
                <h2 class="text-center text-2xl font-bold text-slate-900 dark:text-slate-100">Billing FAQ</h2>
                <div class="mt-8 space-y-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">What happens if I exceed my monthly AI replies?</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">We never charge surprise overages or break your site. Your widget smoothly switches to email handoff mode until your quota resets or you upgrade.</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Can I cancel or downgrade anytime?</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Yes. You can switch plans or cancel at any time directly from your Owner Dashboard under Plans &amp; Billing.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
