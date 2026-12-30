@extends('layouts.public', ['embedLiveWidget' => true])

@section('title', $article['title'] . ' — HelpKiwi Help Center')
@section('meta_description', $article['summary'])

@section('content')
    <article class="py-16 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <a href="{{ route('public.help.index') }}" class="text-sm font-medium text-[var(--color-primary)] hover:underline">
                ← Back to Help Center
            </a>

            <div class="mt-6 flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                <span class="rounded-full bg-[var(--color-primary-soft)] px-2.5 py-0.5 font-semibold text-[var(--color-primary-text)]">{{ $article['category'] }}</span>
                <span>{{ $article['read_time'] }}</span>
                <span>•</span>
                <span>Updated {{ $article['updated_at'] }}</span>
            </div>

            <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-4xl">
                {{ $article['title'] }}
            </h1>
            <p class="mt-3 text-base text-slate-600 dark:text-slate-400">{{ $article['summary'] }}</p>

            <div class="mt-10 space-y-5 border-t border-slate-200 pt-8 text-sm leading-relaxed text-slate-700 dark:border-slate-800 dark:text-slate-300 [&_a]:text-[var(--color-primary)] [&_a]:underline [&_code]:rounded [&_code]:bg-slate-100 dark:[&_code]:bg-slate-800 [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:font-mono [&_code]:text-xs [&_h3]:mt-6 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-slate-900 dark:[&_h3]:text-slate-100 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:pl-5 [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-slate-900 [&_pre]:p-4 [&_pre]:text-emerald-300 [&_pre_code]:bg-transparent [&_pre_code]:p-0 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-5">
                {!! $article['body_html'] !!}
            </div>

            @if (!empty($related))
                <div class="mt-16 border-t border-slate-200 pt-10 dark:border-slate-800">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Related Articles</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        @foreach ($related as $item)
                            <a href="{{ route('public.help.show', $item['slug']) }}" class="rounded-xl border border-slate-200 bg-white p-4 hover:border-[var(--color-primary)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="text-[11px] font-semibold text-[var(--color-primary)]">{{ $item['category'] }}</div>
                                <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $item['title'] }}</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </article>
@endsection
