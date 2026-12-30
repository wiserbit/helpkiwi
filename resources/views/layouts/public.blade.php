@php
    $seoBase = rtrim((string) config('app.url'), '/');
    $rawPath = request()->getPathInfo();
    $cleanPath = $rawPath === '/' ? '/' : '/'.trim($rawPath, '/');
    $canonicalUrl = $seoBase.$cleanPath;
    $ogImage = $seoBase.'/'.ltrim((string) config('seo.default_og_image', '/og-image.svg'), '/');
    $brandName = (string) config('seo.brand_name', 'HelpKiwi');
    $defaultTitle = (string) config('seo.default_title', 'Free AI Chatbot & Chat Widget for Websites | HelpKiwi');
    $defaultDescription = (string) config('seo.default_description', 'Add an AI chatbot to your website with one line of code.');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $defaultTitle)</title>
    <meta name="description" content="@yield('meta_description', $defaultDescription)">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $brandName }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', $defaultTitle)">
    <meta property="og:description" content="@yield('meta_description', $defaultDescription)">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', $defaultTitle)">
    <meta name="twitter:description" content="@yield('meta_description', $defaultDescription)">
    <meta name="twitter:image" content="{{ $ogImage }}">
    @stack('structured_data')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <!-- FOUC-free Appearance & Color Theme Init -->
    <script>
        (function () {
            try {
                var html = document.documentElement;
                var mode = localStorage.getItem('theme') || 'system';
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = mode === 'dark' || (mode !== 'light' && prefersDark);
                html.classList.toggle('dark', isDark);
                html.classList.add('theme-success');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/public-site.js'])
    <x-google-analytics />
</head>
<body class="public-site min-h-screen bg-white font-sans text-slate-900 antialiased selection:bg-emerald-100 selection:text-emerald-900 dark:bg-slate-950 dark:text-slate-100 dark:selection:bg-emerald-900/60 dark:selection:text-emerald-100">
    <!-- Top Navbar -->
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('public.home') }}" class="flex items-center gap-2.5 text-lg font-bold tracking-tight text-slate-900 dark:text-slate-100">
                <x-brand-icon class="h-9 w-9 drop-shadow-sm" />
                <span>Help<span class="text-[var(--color-primary)]">Kiwi</span></span>
            </a>

            <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 dark:text-slate-300 md:flex">
                <a href="{{ route('public.home') }}#how-it-works" class="hover:text-slate-900 dark:hover:text-white">How it Works</a>
                <a href="{{ route('public.pricing') }}" class="{{ request()->routeIs('public.pricing') ? 'font-semibold text-[var(--color-primary)]' : 'hover:text-slate-900 dark:hover:text-white' }}">Pricing</a>
                <a href="{{ route('public.docs') }}" class="{{ request()->routeIs('public.docs') ? 'font-semibold text-[var(--color-primary)]' : 'hover:text-slate-900 dark:hover:text-white' }}">Docs</a>
                <a href="{{ route('public.help.index') }}" class="{{ request()->routeIs('public.help.*') ? 'font-semibold text-[var(--color-primary)]' : 'hover:text-slate-900 dark:hover:text-white' }}">Help Center</a>
                <a href="{{ route('public.contact') }}" class="{{ request()->routeIs('public.contact') ? 'font-semibold text-[var(--color-primary)]' : 'hover:text-slate-900 dark:hover:text-white' }}">Contact</a>
            </nav>

            <div class="hidden items-center gap-3 md:flex">
                <!-- Appearance Dropdown (System / Light / Dark) -->
                <div class="relative" data-appearance-menu>
                    <button
                        type="button"
                        data-appearance-toggle
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-label="Appearance settings"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <svg data-appearance-icon="system" class="h-4 w-4 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                        <svg data-appearance-icon="light" class="hidden h-4 w-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="5"></circle>
                            <line x1="12" y1="1" x2="12" y2="3"></line>
                            <line x1="12" y1="21" x2="12" y2="23"></line>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                            <line x1="1" y1="12" x2="3" y2="12"></line>
                            <line x1="21" y1="12" x2="23" y2="12"></line>
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                        </svg>
                        <svg data-appearance-icon="dark" class="hidden h-4 w-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                        <span data-appearance-label>System</span>
                        <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div
                        data-appearance-dropdown
                        role="menu"
                        aria-label="Appearance mode"
                        class="absolute right-0 z-50 mt-2 hidden w-40 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-900"
                    >
                        <button
                            type="button"
                            role="menuitemradio"
                            aria-checked="true"
                            data-appearance-option="system"
                            class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <span class="flex items-center gap-2">
                                <svg class="h-4 w-4 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                    <line x1="8" y1="21" x2="16" y2="21"></line>
                                    <line x1="12" y1="17" x2="12" y2="21"></line>
                                </svg>
                                System
                            </span>
                            <svg data-appearance-check class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            role="menuitemradio"
                            aria-checked="false"
                            data-appearance-option="light"
                            class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <span class="flex items-center gap-2">
                                <svg class="h-4 w-4 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="5"></circle>
                                    <line x1="12" y1="1" x2="12" y2="3"></line>
                                    <line x1="12" y1="21" x2="12" y2="23"></line>
                                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                    <line x1="1" y1="12" x2="3" y2="12"></line>
                                    <line x1="21" y1="12" x2="23" y2="12"></line>
                                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                                </svg>
                                Light
                            </span>
                            <svg data-appearance-check class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            role="menuitemradio"
                            aria-checked="false"
                            data-appearance-option="dark"
                            class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <span class="flex items-center gap-2">
                                <svg class="h-4 w-4 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                </svg>
                                Dark
                            </span>
                            <svg data-appearance-check class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </div>
                </div>

                @auth
                    <a href="{{ route('author.dashboard') }}" class="rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:opacity-90 dark:text-slate-950">
                        Go to Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                        Log in
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:opacity-90 dark:text-slate-950">
                        Start Free
                    </a>
                @endauth
            </div>

            <button
                type="button"
                data-mobile-menu-toggle
                aria-expanded="false"
                aria-label="Toggle navigation menu"
                class="inline-flex items-center justify-center rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200 md:hidden"
            >
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        <div data-mobile-menu class="hidden border-t border-slate-200 bg-white px-4 py-4 dark:border-slate-800 dark:bg-slate-950 md:hidden">
            <div class="flex flex-col space-y-3 text-sm font-medium text-slate-700 dark:text-slate-200">
                <a href="{{ route('public.home') }}#how-it-works" class="hover:text-[var(--color-primary)]">How it Works</a>
                <a href="{{ route('public.pricing') }}" class="hover:text-[var(--color-primary)]">Pricing</a>
                <a href="{{ route('public.docs') }}" class="hover:text-[var(--color-primary)]">Docs</a>
                <a href="{{ route('public.help.index') }}" class="hover:text-[var(--color-primary)]">Help Center</a>
                <a href="{{ route('public.contact') }}" class="hover:text-[var(--color-primary)]">Contact</a>

                <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Appearance</div>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" data-appearance-option="system" aria-checked="true" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-center text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">System</button>
                        <button type="button" data-appearance-option="light" aria-checked="false" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-center text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">Light</button>
                        <button type="button" data-appearance-option="dark" aria-checked="false" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-center text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">Dark</button>
                    </div>
                </div>

                <div class="flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                    @auth
                        <a href="{{ route('author.dashboard') }}" class="w-full rounded-lg bg-[var(--color-primary)] px-4 py-2 text-center font-semibold text-white dark:text-slate-950">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="w-1/2 rounded-lg border border-slate-200 px-4 py-2 text-center dark:border-slate-700">Log in</a>
                        <a href="{{ route('register') }}" class="w-1/2 rounded-lg bg-[var(--color-primary)] px-4 py-2 text-center font-semibold text-white dark:text-slate-950">Start Free</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <a href="{{ route('public.home') }}" class="flex items-center gap-2 text-base font-bold text-slate-900 dark:text-slate-100">
                        <x-brand-icon class="h-7 w-7 drop-shadow-sm" />
                        <span>Help<span class="text-[var(--color-primary)]">Kiwi</span></span>
                    </a>
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
                        {{ config('seo.slogan', 'Smarter support. Happier customers.') }} Lightweight AI chat widgets trained directly on your website.
                    </p>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-slate-100">Product</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('public.home') }}#demo" class="hover:text-[var(--color-primary)]">10-Second Live Demo</a></li>
                        <li><a href="{{ route('public.chat-widget') }}" class="hover:text-[var(--color-primary)]">AI Chat Widget</a></li>
                        <li><a href="{{ route('public.pricing') }}" class="hover:text-[var(--color-primary)]">Pricing</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-[var(--color-primary)]">Start Free</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-slate-100">Platforms</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('public.platforms.wordpress') }}" class="hover:text-[var(--color-primary)]">WordPress</a></li>
                        <li><a href="{{ route('public.platforms.shopify') }}" class="hover:text-[var(--color-primary)]">Shopify</a></li>
                        <li><a href="{{ route('public.platforms.html') }}" class="hover:text-[var(--color-primary)]">HTML &amp; Static Sites</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-slate-100">Resources</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('public.docs') }}" class="hover:text-[var(--color-primary)]">Install Docs &amp; JS API</a></li>
                        <li><a href="{{ route('public.help.index') }}" class="hover:text-[var(--color-primary)]">Help Center</a></li>
                        <li><a href="{{ route('public.contact') }}" class="hover:text-[var(--color-primary)]">Contact Support</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-slate-100">Legal</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('public.privacy') }}" class="hover:text-[var(--color-primary)]">Privacy Policy</a></li>
                        <li><a href="{{ route('public.terms') }}" class="hover:text-[var(--color-primary)]">Terms of Service</a></li>
                        <li><a href="{{ route('public.sitemap') }}" class="hover:text-[var(--color-primary)]">Sitemap</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 border-t border-slate-200 pt-6 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                &copy; {{ date('Y') }} HelpKiwi. All rights reserved.
            </div>
        </div>
    </footer>

    @if (!empty($embedLiveWidget) && !empty($liveSiteKey))
        <script src="/widget.js" data-site="{{ $liveSiteKey }}" async></script>
    @endif
</body>
</html>
