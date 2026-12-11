<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aero')</title>

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>

    <!-- PWA Meta & Manifest -->
    <meta name="theme-color" content="#059669">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Aero.svg') }}">

    <!-- Registrasi Service Worker PWA -->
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

<body x-data="{ sidebarOpen: window.innerWidth >= 1024 }" class="bg-gray-50 dark:bg-slate-950 text-gray-800 dark:text-gray-100 min-h-screen overflow-x-clip">

    <!-- Sidebar -->
    <div x-show="sidebarOpen"
        @click="sidebarOpen = false"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/60 z-40 lg:hidden"
        style="display: none;">
    </div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-50 w-64 p-4 bg-slate-900 text-white flex flex-col justify-between gap-3 transition-transform duration-300 ease-in-out lg:z-40">
        <div class="flex flex-col flex-1 min-h-0">
            <!-- Logo / Brand -->
            <div class="flex items-center gap-3 px-3 py-4 border-b border-slate-800 mb-4 shrink-0">
                <img src="{{ asset('images/Aero.svg') }}" alt="Aero Logo" class="w-10 h-10 object-contain">
                <div class="whitespace-nowrap">
                    <h1 class="font-bold text-lg leading-tight">Aero</h1>
                    <span class="text-xs text-slate-400">Broadcast System</span>
                </div>
            </div>

            <!-- Menu Navigation -->
            <nav class="space-y-1 flex-1 overflow-y-auto overflow-x-hidden min-h-0 pr-1">
                <!-- Dashboard -->
                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white hover:translate-x-1' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <!-- Perangkat -->
                <a href="{{ route('devices.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('devices.index') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white hover:translate-x-1' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span>Perangkat</span>
                </a>

                <!-- Data Kontak & Grup -->
                <a href="{{ route('contacts.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('contacts.index') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white hover:translate-x-1' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Daftar Kontak</span>
                </a>

                <!-- Buat Broadcast -->
                <a href="{{ route('broadcasts.create') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('broadcasts.create') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white hover:translate-x-1' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    <span>Buat Broadcast</span>
                </a>

                <!-- Riwayat Broadcast -->
                <a href="{{ route('broadcasts.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('broadcasts.index') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white hover:translate-x-1' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Riwayat Broadcast</span>
                </a>

                @if(Auth::user()?->isAdminOrDev())
                <!-- Kelola User -->
                <a href="{{ route('users.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ request()->routeIs('users.index') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white hover:translate-x-1' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>Kelola User</span>
                </a>
                @endif
            </nav>
        </div>

        <!-- User Profile Footer + Pop-up Menu -->
        <div class="relative border-t border-slate-800 pt-3 shrink-0"
            x-data="{ profileMenuOpen: false }"
            @click.away="profileMenuOpen = false"
            @keydown.escape.window="profileMenuOpen = false">

            <!-- POP-UP MENU (MUNCUL DI ATAS PROFIL) -->
            <div x-show="profileMenuOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                style="display: none;"
                class="absolute bottom-full left-0 mb-2 w-full bg-slate-800 border border-slate-700/80 rounded-2xl shadow-2xl p-1.5 z-50 text-slate-200">

                <!-- Header Info Akun (Bukan Button) -->
                <div class="flex items-center gap-2.5 px-2.5 py-2">
                    <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <p class="text-xs font-semibold text-white truncate">{{ Auth::user()->name ?? 'Admin User' }}</p>
                            @if(Auth::user()?->isAdminOrDev())
                            <span class="shrink-0 text-[9px] font-bold uppercase px-1.5 py-0.5 rounded {{ Auth::user()->isDev() ? 'bg-purple-500/20 text-purple-300' : 'bg-sky-500/20 text-sky-300' }}">
                                {{ Auth::user()->roleLabel() }}
                            </span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email ?? '' }}</p>
                    </div>
                </div>

                <div class="my-1.5 border-t border-slate-700/35"></div>

                <!-- Menu Profile -->
                <a href="{{ route('profile.edit') }}"
                    class="flex items-center gap-3 px-2.5 py-2 rounded-xl text-xs font-medium text-slate-200 hover:bg-slate-700/60 transition">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Profile</span>
                </a>

                <!-- Menu Perangkat WhatsApp -->
                <a href="{{ route('devices.index') }}"
                    class="flex items-center gap-3 px-2.5 py-2 rounded-xl text-xs font-medium text-slate-200 hover:bg-slate-700/60 transition">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span>Perangkat</span>
                </a>

                <div class="my-1.5 border-t border-slate-700/70"></div>

                <!-- Tombol Log Out -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-3 px-2.5 py-2 rounded-xl text-xs font-medium text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Log out</span>
                    </button>
                </form>
            </div>

            <!-- TOMBOL PEMICU PROFIL DI BAWAH SIDEBAR -->
            <button type="button"
                @click="profileMenuOpen = !profileMenuOpen"
                :class="profileMenuOpen ? 'bg-slate-800' : 'hover:bg-slate-800/70'"
                class="w-full flex items-center justify-between gap-2.5 px-2.5 py-2 rounded-xl transition text-left">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-200 truncate">{{ Auth::user()->name ?? 'Admin User' }}</p>
                        <p class="text-[10px] text-slate-400 truncate">{{ Auth::user()->email ?? '' }}</p>
                    </div>
                </div>
                <svg class="w-4 h-4 text-slate-400 transition-transform duration-150 shrink-0"
                    :class="profileMenuOpen ? 'rotate-180' : ''"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                </svg>
            </button>
        </div>
    </aside>

    <!-- KONTEN UTAMA -->
    <div :class="sidebarOpen ? 'lg:pl-64' : ''"
        class="flex-1 flex flex-col min-h-screen min-w-0 transition-[padding] duration-300 ease-in-out">
        <!-- TOP HEADER -->
        <header class="sticky top-0 z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur-sm border-b border-gray-200 dark:border-slate-800 px-4 sm:px-6 py-3 sm:py-4 flex items-center justify-between">
            <!-- Tombol Toggle Sidebar + Judul Halaman -->
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = !sidebarOpen"
                    type="button"
                    class="p-1.5 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 rounded-lg transition shrink-0"
                    title="Toggle Sidebar">
                    <!-- Ikon Sidebar/Panel persis seperti gambar -->
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2" />
                        <path d="M9 3v18" />
                    </svg>
                </button>

                <!-- Garis Pemisah Vertikal ( | ) -->
                <div class="h-4 w-px bg-gray-300 dark:bg-slate-700 shrink-0"></div>

                <!-- Teks Judul -->
                <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100 truncate">
                    @yield('page_title', 'Dashboard')
                </h2>
            </div>

            <!-- Indikator Status WhatsApp -->
            @if(!empty($hasConnectedDevice))
            <a href="{{ route('devices.index') }}" class="flex items-center gap-2 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 px-3 py-1.5 rounded-full text-xs font-semibold border border-emerald-200 dark:border-emerald-800 shrink-0 whitespace-nowrap hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                WhatsApp Terhubung
            </a>
            @else
            <a href="{{ route('devices.index') }}" class="flex items-center gap-2 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 px-3 py-1.5 rounded-full text-xs font-semibold border border-rose-200 dark:border-rose-800 shrink-0 whitespace-nowrap hover:bg-rose-100 dark:hover:bg-rose-900/50 transition">
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                WhatsApp Terputus
            </a>
            @endif
        </header>

        <!-- KONTEN HALAMAN -->
        <main class="p-4 sm:p-6 lg:p-8 flex-1">
            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

</body>

</html>