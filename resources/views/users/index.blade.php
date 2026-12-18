@extends('layouts.app')

@section('title', 'Aero')
@section('page_title', 'Kelola User')

@section('content')
@if(session('success'))
<div x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 3500)"
    x-show="show"
    x-transition.opacity.duration.300ms
    class="mb-4 sm:mb-5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 px-4 py-3 rounded-xl flex items-center gap-2 text-sm shadow-sm">
    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
    </svg>
    <span>{{ session('success') }}</span>
</div>
@endif

@if ($errors->any())
<div class="mb-4 sm:mb-5 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 px-4 py-3 rounded-xl text-sm space-y-1">
    <p class="font-semibold">Terjadi kesalahan:</p>
    <ul class="list-disc list-inside text-xs space-y-0.5">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="space-y-4 sm:space-y-5"
    x-data="{
        showAddModal: false,
        showDeleteModal: false,
        showResetPasswordModal: false,
        showPromoteModal: false,
        deleteData: { action: '', name: '', devices_count: 0, broadcasts_count: 0 },
        resetData: { action: '', name: '', email: '', password: '', password_confirmation: '' },
        promoteData: { action: '', name: '', email: '', role: 'user' }
    }"
    @keydown.escape.window="showAddModal = false; showDeleteModal = false; showResetPasswordModal = false; showPromoteModal = false">

    <div class="flex items-center justify-end">
        <button type="button" @click="showAddModal = true"
            class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2.5 rounded-xl transition active:scale-[0.98] flex items-center justify-center gap-2 shadow-sm focus:outline-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Akun</span>
        </button>
    </div>

    <div class="grid grid-cols-2 {{ $globalStats ? 'lg:grid-cols-4' : 'md:grid-cols-3' }} gap-3 sm:gap-5">
        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Total Akun</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1.5 tabular-nums">{{ $totalUsers }}</h3>
            </div>
            <svg class="w-4 h-4 text-gray-400 dark:text-slate-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Akun Aktif</p>
                <h3 class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5 tabular-nums">{{ $activeUsers }}</h3>
            </div>
            <svg class="w-4 h-4 text-emerald-500/70 dark:text-emerald-500/50 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <div class="{{ $globalStats ? '' : 'col-span-2 md:col-span-1' }} bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Akun Nonaktif</p>
                <h3 class="text-xl sm:text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1.5 tabular-nums">{{ $inactiveUsers }}</h3>
            </div>
            <svg class="w-4 h-4 text-rose-500/70 dark:text-rose-500/50 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
            </svg>
        </div>

        @if($globalStats)
        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Perangkat Global</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1.5 tabular-nums">
                    {{ $globalStats['connected_devices'] }} <span class="text-xs sm:text-sm font-medium text-gray-400">/ {{ $globalStats['total_devices'] }}</span>
                </h3>
            </div>
            <svg class="w-4 h-4 text-gray-400 dark:text-slate-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
        </div>
        @endif
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none p-4 sm:p-6 space-y-4 sm:space-y-5">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="relative flex-1 max-w-md">
                <svg class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email akun..."
                    class="w-full pl-10 pr-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select name="role" onchange="this.form.submit()"
                    class="pl-4 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-gray-600 dark:text-gray-200 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Role</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="user" {{ request('role') === 'user' ? 'selected' : '' }}>User</option>
                </select>

                <select name="status" onchange="this.form.submit()"
                    class="pl-4 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-gray-600 dark:text-gray-200 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition active:scale-95 focus:outline-none">
                    Cari
                </button>

                @if(request()->filled('search') || request()->filled('role') || request()->filled('status'))
                <a href="{{ route('users.index') }}" class="px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-500 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95">
                    Reset
                </a>
                @endif
            </div>
        </form>

        <div class="md:hidden space-y-2.5">
            @forelse($users as $managedUser)
            @php
                $canManageTarget = !$managedUser->isDev()
                    && (int) Auth::id() !== (int) $managedUser->id
                    && (Auth::user()->isDev() || $managedUser->role === 'user');
            @endphp
            <div class="rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-950/60 p-3.5 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <p class="text-sm font-bold text-gray-800 dark:text-gray-100 truncate">{{ $managedUser->name }}</p>
                            @if((int) Auth::id() === (int) $managedUser->id)
                            <span class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">(Anda)</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-400 truncate">{{ $managedUser->email }}</p>
                    </div>
                    <span class="shrink-0 text-[11px] font-semibold px-2 py-0.5 rounded-full border {{ $managedUser->isDev() ? 'bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800' : ($managedUser->isAdmin() ? 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-slate-700') }}">
                        {{ $managedUser->roleLabel() }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                    <span>
                        <span class="{{ $managedUser->devices_count > 0 ? 'font-semibold text-gray-700 dark:text-gray-200' : '' }}">{{ $managedUser->devices_count }}</span> perangkat ·
                        <span class="{{ $managedUser->contacts_count > 0 ? 'font-semibold text-gray-700 dark:text-gray-200' : '' }}">{{ $managedUser->contacts_count }}</span> kontak ·
                        <span class="{{ $managedUser->broadcasts_count > 0 ? 'font-semibold text-gray-700 dark:text-gray-200' : '' }}">{{ $managedUser->broadcasts_count }}</span> campaign
                    </span>
                    @if($managedUser->is_active)
                    <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Aktif</span>
                    @else
                    <span class="text-rose-600 dark:text-rose-400 font-semibold">Nonaktif</span>
                    @endif
                </div>

                @if($canManageTarget)
                <div class="flex flex-wrap items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                    @if(Auth::user()->isDev() && !$managedUser->isDev())
                    <button type="button"
                        @click="promoteData = { action: @js(route('users.updateRole', $managedUser)), name: @js($managedUser->name), email: @js($managedUser->email), role: @js($managedUser->role) }; showPromoteModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                        Promote
                    </button>
                    @endif

                    <form action="{{ route('users.toggleStatus', $managedUser) }}" method="POST" class="inline-flex m-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $managedUser->is_active ? 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/60' : 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60' }} transition active:scale-95 focus:outline-none">
                            {{ $managedUser->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>

                    <button type="button"
                        @click="resetData = { action: @js(route('users.resetPassword', $managedUser)), name: @js($managedUser->name), email: @js($managedUser->email), password: '', password_confirmation: '' }; showResetPasswordModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                        Reset Sandi
                    </button>

                    <button type="button"
                        @click="deleteData = { action: @js(route('users.destroy', $managedUser)), name: @js($managedUser->name), devices_count: {{ $managedUser->devices_count }}, broadcasts_count: {{ $managedUser->broadcasts_count }} }; showDeleteModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                        Hapus
                    </button>
                </div>
                @endif
            </div>
            @empty
            <p class="py-8 text-center text-gray-400 text-xs sm:text-sm">Belum ada pengguna yang sesuai.</p>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-gray-300 uppercase font-semibold text-xs border-b border-gray-100 dark:border-slate-800">
                    <tr class="whitespace-nowrap">
                        <th class="py-3.5 px-4">Akun</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Data Terkelola</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    @forelse($users as $managedUser)
                    @php
                        $canManageTarget = !$managedUser->isDev()
                            && (int) Auth::id() !== (int) $managedUser->id
                            && (Auth::user()->isDev() || $managedUser->role === 'user');
                    @endphp
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($managedUser->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-1.5">
                                        <span>{{ $managedUser->name }}</span>
                                        @if((int) Auth::id() === (int) $managedUser->id)
                                        <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">(Anda)</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-400">{{ $managedUser->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full border {{ $managedUser->isDev() ? 'bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800' : ($managedUser->isAdmin() ? 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-slate-700') }}">
                                {{ $managedUser->roleLabel() }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap tabular-nums">
                            <span class="{{ $managedUser->devices_count > 0 ? 'font-semibold text-gray-700 dark:text-gray-200' : '' }}">{{ $managedUser->devices_count }}</span> perangkat ·
                            <span class="{{ $managedUser->contacts_count > 0 ? 'font-semibold text-gray-700 dark:text-gray-200' : '' }}">{{ $managedUser->contacts_count }}</span> kontak ·
                            <span class="{{ $managedUser->broadcasts_count > 0 ? 'font-semibold text-gray-700 dark:text-gray-200' : '' }}">{{ $managedUser->broadcasts_count }}</span> campaign
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($managedUser->is_active)
                            <span class="text-xs text-emerald-600 dark:text-emerald-400 font-medium inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                            </span>
                            @else
                            <span class="text-xs text-rose-600 dark:text-rose-400 font-medium inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Nonaktif
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                @if($canManageTarget)
                                @if(Auth::user()->isDev() && !$managedUser->isDev())
                                <button type="button"
                                    @click="promoteData = { action: @js(route('users.updateRole', $managedUser)), name: @js($managedUser->name), email: @js($managedUser->email), role: @js($managedUser->role) }; showPromoteModal = true"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                    Promote
                                </button>
                                @endif

                                <form action="{{ route('users.toggleStatus', $managedUser) }}" method="POST" class="inline-flex m-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $managedUser->is_active ? 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/60' : 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60' }} transition active:scale-95 focus:outline-none">
                                        {{ $managedUser->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <button type="button"
                                    @click="resetData = { action: @js(route('users.resetPassword', $managedUser)), name: @js($managedUser->name), email: @js($managedUser->email), password: '', password_confirmation: '' }; showResetPasswordModal = true"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                    Reset Sandi
                                </button>

                                <button type="button"
                                    @click="deleteData = { action: @js(route('users.destroy', $managedUser)), name: @js($managedUser->name), devices_count: {{ $managedUser->devices_count }}, broadcasts_count: {{ $managedUser->broadcasts_count }} }; showDeleteModal = true"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                                    Hapus
                                </button>
                                @else
                                <span class="text-xs text-gray-400">Terlindungi</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center text-gray-400 text-sm">Belum ada pengguna yang sesuai.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="showAddModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showAddModal"
            @click="showAddModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showAddModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl transform transition-all">
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-4">Tambah Akun Baru</h4>
            <form action="{{ route('users.store') }}" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required placeholder="Contoh: Galih"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Alamat Email</label>
                    <input type="email" name="email" required placeholder="galih@email.com"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                @if(Auth::user()->isDev())
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Role Akun</label>
                    <select name="role"
                        class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                @endif
                <div x-data="{ show: false }">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kata Sandi</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" name="password" required autocomplete="new-password"
                            class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <button type="button" @click="show = !show" aria-label="Tampilkan kata sandi"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-emerald-600 focus:outline-none">
                            <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="show" class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.02 10.02 0 013.122-.387c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m-1.503 1.205L3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div x-data="{ show: false }">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Konfirmasi Kata Sandi</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password"
                            class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <button type="button" @click="show = !show" aria-label="Tampilkan konfirmasi kata sandi"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-emerald-600 focus:outline-none">
                            <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="show" class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.02 10.02 0 013.122-.387c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m-1.503 1.205L3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAddModal = false"
                        class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showDeleteModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showDeleteModal"
            @click="showDeleteModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showDeleteModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-sm p-6 shadow-2xl space-y-4 transform transition-all">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100">Hapus Akun?</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                        Akun <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="deleteData.name"></span>
                        beserta seluruh perangkat, kontak, grup, dan riwayat broadcast miliknya akan dihapus permanen.
                    </p>
                </div>
            </div>

            <form :action="deleteData.action" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="flex justify-end gap-2 pt-1">
                @csrf
                @method('DELETE')
                <button type="button" @click="showDeleteModal = false"
                    class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                    Batal
                </button>
                <button type="submit" :disabled="submitting"
                    class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                    <span x-text="submitting ? 'Menghapus...' : 'Hapus'"></span>
                </button>
            </form>
        </div>
    </div>

    <div x-show="showResetPasswordModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showResetPasswordModal"
            @click="showResetPasswordModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showResetPasswordModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl space-y-4 transform transition-all">
            <div>
                <h4 class="text-base font-bold text-gray-800 dark:text-gray-100">Reset Kata Sandi</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Atur kata sandi baru untuk <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="resetData.name"></span>
                    (<span x-text="resetData.email"></span>). Sesi aktif akun ini akan otomatis keluar.
                </p>
            </div>

            <form :action="resetData.action" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                @method('PATCH')
                <div x-data="{ show: false }">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kata Sandi Baru</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" name="password" x-model="resetData.password" required minlength="8" autocomplete="new-password"
                            class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <button type="button" @click="show = !show" aria-label="Tampilkan kata sandi baru"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-emerald-600 focus:outline-none">
                            <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="show" class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.02 10.02 0 013.122-.387c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m-1.503 1.205L3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div x-data="{ show: false }">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" name="password_confirmation" x-model="resetData.password_confirmation" required minlength="8" autocomplete="new-password"
                            class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <button type="button" @click="show = !show" aria-label="Tampilkan konfirmasi kata sandi baru"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-emerald-600 focus:outline-none">
                            <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="show" class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.02 10.02 0 013.122-.387c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m-1.503 1.205L3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showResetPasswordModal = false"
                        class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Sandi'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if(Auth::user()->isDev())
    <div x-show="showPromoteModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showPromoteModal"
            @click="showPromoteModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showPromoteModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl space-y-4 transform transition-all">
            <div>
                <h4 class="text-base font-bold text-gray-800 dark:text-gray-100">Promosikan Akun</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Ingin dipromosikan menjadi apa akun <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="promoteData.name"></span>
                    (<span x-text="promoteData.email"></span>)?
                </p>
            </div>

            <form :action="promoteData.action" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="space-y-2.5">
                    <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition"
                        :class="promoteData.role === 'user' ? 'border-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/20' : 'border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-800/50'">
                        <input type="radio" name="role" value="user" x-model="promoteData.role"
                            class="mt-0.5 text-emerald-600 border-gray-300 dark:border-slate-700 focus:ring-0 focus:ring-offset-0">
                        <div>
                            <span class="block text-xs font-bold text-gray-800 dark:text-gray-100">User</span>
                            <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Akses standar untuk mengelola perangkat, kontak, dan broadcast milik sendiri.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition"
                        :class="promoteData.role === 'admin' ? 'border-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/20' : 'border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-800/50'">
                        <input type="radio" name="role" value="admin" x-model="promoteData.role"
                            class="mt-0.5 text-emerald-600 border-gray-300 dark:border-slate-700 focus:ring-0 focus:ring-offset-0">
                        <div>
                            <span class="block text-xs font-bold text-gray-800 dark:text-gray-100">Admin</span>
                            <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Dapat mengakses Kelola User untuk mengelola akun User biasa.</span>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showPromoteModal = false"
                        class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Role'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
