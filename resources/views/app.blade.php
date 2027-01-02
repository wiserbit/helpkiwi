<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        @env(['local', 'testing'])
            <meta name="xsrf-cookie" content="{{ \App\Http\Middleware\LocalCsrfToken::COOKIE }}">
        @endenv

        <title inertia>{{ config('app.name', 'HelpKiwi') }}</title>
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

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

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        @inertia
    </body>
</html>
