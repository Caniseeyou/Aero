<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="author" content="ell">
        <meta name="copyright" content="Copyright (c) 2026 ell">
        <meta name="theme-color" content="#059669">

        <title>{{ config('app.name', 'Aero') }}</title>

        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: 'Plus Jakarta Sans', sans-serif;
            }
        </style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/Aero.svg') }}">

        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js')
                        .then((reg) => console.log('PWA Service Worker terdaftar!'))
                        .catch((err) => console.log('PWA Service Worker gagal:', err));
                });
            }
        </script>
    </head>
    <body class="text-gray-900 dark:text-gray-100 antialiased bg-gray-50 dark:bg-slate-950 transition-colors duration-200">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8">
            <div class="mb-10">
                <a href="/" class="block w-16 h-16 rounded-full overflow-hidden shadow-lg border-2 border-emerald-500/20 dark:border-emerald-400/40 hover:scale-105 transition duration-200">
                    <x-application-logo class="w-full h-full object-cover" />
                </a>
            </div>

            <div class="w-full max-w-md bg-white dark:bg-slate-900 shadow-lg dark:shadow-2xl dark:shadow-black/50 border border-gray-100 dark:border-slate-800 rounded-2xl px-6 py-8 transition-colors duration-200">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-gray-400 dark:text-slate-500 text-center">
                &copy; {{ date('Y') }} Aero &middot; Developed by ell
            </p>
        </div>
    </body>
</html>
