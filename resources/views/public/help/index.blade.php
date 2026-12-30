@extends('layouts.public', ['embedLiveWidget' => true])

@section('title', 'Help Center — HelpKiwi')
@section('meta_description', 'Guides and answers for setting up HelpKiwi, crawling your site, configuring allowed domains, 1-Click Teach, and billing.')

@section('content')
    <section class="bg-gradient-to-b from-slate-100/80 to-white py-16 dark:from-slate-900 dark:to-slate-950 sm:py-20">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-primary)]">Help Center</span>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-100">How can we help?</h1>
                <p class="mt-3 text-base text-slate-600 dark:text-slate-400">
                    Search setup guides, security docs, and tips for getting the best answers from your widget.
                </p>

                <form method="GET" action="{{ route('public.help.index') }}" class="mx-auto mt-8 flex max-w-xl gap-2">
                    @if ($activeCategory)
                        <input type="hidden" name="category" value="{{ $activeCategory }}">
                    @endif
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Search articles (e.g. allowed domains, crawl, teach, billing)..."
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500"
                    >
                    <button type="submit" class="rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white hover:opacity-90 dark:text-slate-950">
                        Search
                    </button>
                </form>

                <!-- Category Pills -->
                <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                    <a
                        href="{{ route('public.help.index', $search ? ['q' => $search] : []) }}"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold {{ $activeCategory === '' ? 'bg-[var(--color-primary)] text-white dark:text-slate-950' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' }}"
                    >
                        All Topics
                    </a>
                    @foreach ($categories as $cat)
                        <a
                            href="{{ route('public.help.index', array_filter(['category' => $cat, 'q' => $search])) }}"
                            class="rounded-full px-3.5 py-1.5 text-xs font-semibold {{ strcasecmp($activeCategory, $cat) === 0 ? 'bg-[var(--color-primary)] text-white dark:text-slate-950' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' }}"
                        >
                            {{ $cat }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Articles Grid -->
            <div class="mt-12 grid gap-6 md:grid-cols-2">
                @forelse ($articles as $article)
                    <a
                        href="{{ route('public.help.show', $article['slug']) }}"
                        class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-[var(--color-primary)] hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="rounded-full bg-[var(--color-primary-soft)] px-2.5 py-0.5 font-semibold text-[var(--color-primary-text)]">{{ $article['category'] }}</span>
                                <span class="text-slate-400">{{ $article['read_time'] }}</span>
                            </div>
                            <h2 class="mt-4 text-lg font-semibold text-slate-900 group-hover:text-[var(--color-primary)] dark:text-slate-100">
                                {{ $article['title'] }}
                            </h2>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                                {{ $article['summary'] }}
                            </p>
                        </div>
                        <span class="mt-5 text-xs font-semibold text-[var(--color-primary)]">Read article →</span>
                    </a>
                @empty
                    <div class="col-span-full rounded-2xl border border-slate-200 bg-white p-10 text-center dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-sm text-slate-600 dark:text-slate-400">No help articles matched your search. Try another keyword or clear the filter.</p>
                        <a href="{{ route('public.help.index') }}" class="mt-4 inline-block text-sm font-semibold text-[var(--color-primary)] hover:underline">
                            View all articles
                        </a>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
