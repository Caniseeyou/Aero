@extends('layouts.app')

@section('title', 'Aero')
@section('page_title', 'Daftar Kontak')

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

@if(session('info'))
<div x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 3500)"
    x-show="show"
    x-transition.opacity.duration.300ms
    class="mb-4 sm:mb-5 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-sky-700 dark:text-sky-300 px-4 py-3 rounded-xl flex items-center gap-2 text-sm shadow-sm">
    <svg class="w-5 h-5 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
    <span>{{ session('info') }}</span>
</div>
@endif

<div class="space-y-4 sm:space-y-5"
    x-data="{
         showAddModal: false,
         showEditModal: false,
         showImportModal: false,
         showGroupModal: false,
         showDeleteModal: false,
         editData: { id: '', name: '', phone_number: '', institution: '', gender: '', group_id: '', is_valid_wa: true },
         deleteData: { action: '', title: '', prefix: '', name: '', suffix: '' }
     }"
    @keydown.escape.window="if (showDeleteModal) { showDeleteModal = false } else { showAddModal = false; showEditModal = false; showImportModal = false; showGroupModal = false }">

    @if ($errors->any())
    <div class="bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 px-4 py-3 rounded-xl text-sm space-y-1">
        <p class="font-semibold">Terjadi kesalahan:</p>
        <ul class="list-disc list-inside text-xs space-y-0.5">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5">
        <button type="button" @click="showGroupModal = true"
            class="bg-white dark:bg-slate-900 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-700 dark:text-gray-200 text-sm font-semibold px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm transition active:scale-[0.98] flex items-center justify-center gap-2 focus:outline-none">
            <svg class="w-4 h-4 text-gray-500 dark:text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
            <span>Kelola Grup</span>
        </button>

        <button type="button" @click="showImportModal = true"
            class="bg-white dark:bg-slate-900 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-700 dark:text-gray-200 text-sm font-semibold px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm transition active:scale-[0.98] flex items-center justify-center gap-2 focus:outline-none">
            <svg class="w-4 h-4 text-gray-500 dark:text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            <span>Import CSV</span>
        </button>

        <button type="button" @click="showAddModal = true"
            class="col-span-2 sm:col-span-1 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2.5 rounded-xl transition active:scale-[0.98] flex items-center justify-center gap-2 shadow-sm focus:outline-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Kontak</span>
        </button>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-5">
        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Total Kontak</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1.5 tabular-nums">{{ $totalContacts }}</h3>
            </div>
            <svg class="w-4 h-4 text-gray-400 dark:text-slate-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Total Grup</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1.5 tabular-nums">{{ $totalGroups }}</h3>
            </div>
            <svg class="w-4 h-4 text-gray-400 dark:text-slate-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
        </div>

        <div class="col-span-2 md:col-span-1 bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Nomor Valid</p>
                <h3 class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5 tabular-nums">{{ $validWaCount }}</h3>
            </div>
            <svg class="w-4 h-4 text-emerald-500/70 dark:text-emerald-500/50 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none p-4 sm:p-6 space-y-4 sm:space-y-5">
        <form method="GET" action="{{ route('contacts.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="relative flex-1 max-w-md">
                <svg class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, nomor WA, atau instansi..."
                    class="w-full pl-10 pr-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select name="group_id" onchange="this.form.submit()"
                    class="pl-4 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-gray-600 dark:text-gray-200 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Grup</option>
                    <option value="none" {{ request('group_id') === 'none' ? 'selected' : '' }}>Tanpa Grup</option>
                    @foreach($groups as $group)
                    <option value="{{ $group->id }}" {{ (string) request('group_id') === (string) $group->id ? 'selected' : '' }}>
                        {{ $group->name }} ({{ $group->contacts_count }})
                    </option>
                    @endforeach
                </select>

                <select name="gender" onchange="this.form.submit()"
                    class="pl-4 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-gray-600 dark:text-gray-200 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Gender</option>
                    <option value="Laki-laki" {{ request('gender') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="Perempuan" {{ request('gender') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    <option value="none" {{ request('gender') === 'none' ? 'selected' : '' }}>Belum Diisi</option>
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition active:scale-95 focus:outline-none">
                    Cari
                </button>

                @if(request()->filled('search') || request()->filled('group_id') || request()->filled('gender'))
                <a href="{{ route('contacts.index') }}" class="px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-500 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95">
                    Reset
                </a>
                @endif
            </div>
        </form>

        <div class="md:hidden space-y-2.5">
            @forelse($contacts as $contact)
            <div class="rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-950/60 p-3.5 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0">
                            {{ $contact->initials }}
                        </div>
                        <div class="min-w-0">
                            @if($contact->name)
                            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100 truncate">{{ $contact->name }}</p>
                            @else
                            <p class="text-sm italic text-gray-400 truncate">Tanpa Nama</p>
                            @endif
                            <p class="text-xs font-mono text-gray-500 dark:text-gray-400">+{{ $contact->phone_number }}</p>
                        </div>
                    </div>

                    @if($contact->is_valid_wa)
                    <span class="shrink-0 text-[11px] text-emerald-600 dark:text-emerald-400 font-medium inline-flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Valid
                    </span>
                    @else
                    <span class="shrink-0 text-[11px] text-rose-600 dark:text-rose-400 font-medium inline-flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Tidak Valid
                    </span>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                        @if($contact->group)
                        <span class="inline-block whitespace-nowrap bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 text-[11px] px-2.5 py-0.5 rounded-full font-medium border border-purple-100 dark:border-purple-800">
                            {{ $contact->group->name }}
                        </span>
                        @else
                        <span class="text-[11px] text-gray-400">Tanpa Grup</span>
                        @endif

                        @if($contact->institution)
                        <span class="inline-block whitespace-nowrap bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] px-2 py-0.5 rounded-full font-medium max-w-[140px] truncate">
                            {{ $contact->institution }}
                        </span>
                        @endif

                        @if($contact->gender)
                        <span class="inline-block whitespace-nowrap {{ $contact->gender === 'Laki-laki' ? 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border-sky-100 dark:border-sky-800' : 'bg-pink-50 dark:bg-pink-950/50 text-pink-700 dark:text-pink-300 border-pink-100 dark:border-pink-800' }} text-[11px] px-2 py-0.5 rounded-full font-medium border">
                            {{ $contact->gender }}
                        </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <form action="{{ route('contacts.verifyWa', $contact) }}" method="POST"
                            x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                            class="inline-flex m-0">
                            @csrf
                            <button type="submit" :disabled="submitting"
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 disabled:opacity-60 transition active:scale-95 focus:outline-none">
                                Status
                            </button>
                        </form>

                        <button type="button"
                            @click="editData = { id: {{ $contact->id }}, name: @js($contact->name ?? ''), phone_number: @js($contact->phone_number), institution: @js($contact->institution ?? ''), gender: @js($contact->gender ?? ''), group_id: '{{ $contact->group_id ?? '' }}', is_valid_wa: {{ $contact->is_valid_wa ? 'true' : 'false' }} }; showEditModal = true"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                            Edit
                        </button>

                        <button type="button"
                            @click="deleteData = { action: @js(route('contacts.destroy', $contact)), title: 'Hapus Kontak?', prefix: 'Kontak', name: @js($contact->display_name), suffix: 'akan dihapus permanen dari daftar kontak.' }; showDeleteModal = true"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
            @empty
            <p class="py-8 text-center text-gray-400 text-xs sm:text-sm">
                Belum ada data kontak yang sesuai.
            </p>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-gray-300 uppercase font-semibold text-xs border-b border-gray-100 dark:border-slate-800">
                    <tr class="whitespace-nowrap">
                        <th class="py-3 px-4">Nama Kontak</th>
                        <th class="py-3 px-4">Nomor WhatsApp</th>
                        <th class="py-3 px-4">Instansi</th>
                        <th class="py-3 px-4">Gender</th>
                        <th class="py-3 px-4">Grup Target</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    @forelse($contacts as $contact)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-4 font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-3 whitespace-nowrap">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0">
                                {{ $contact->initials }}
                            </div>
                            @if($contact->name)
                            <span>{{ $contact->name }}</span>
                            @else
                            <span class="italic font-normal text-gray-400">Tanpa Nama</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono whitespace-nowrap">+{{ $contact->phone_number }}</td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($contact->institution)
                            <span class="text-gray-700 dark:text-gray-200">{{ $contact->institution }}</span>
                            @else
                            <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($contact->gender)
                            <span class="inline-block whitespace-nowrap {{ $contact->gender === 'Laki-laki' ? 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border-sky-100 dark:border-sky-800' : 'bg-pink-50 dark:bg-pink-950/50 text-pink-700 dark:text-pink-300 border-pink-100 dark:border-pink-800' }} text-xs px-2.5 py-0.5 rounded-full font-medium border">
                                {{ $contact->gender }}
                            </span>
                            @else
                            <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($contact->group)
                            <span class="inline-block whitespace-nowrap bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 text-xs px-3 py-1 rounded-full font-medium border border-purple-100 dark:border-purple-800">
                                {{ $contact->group->name }}
                            </span>
                            @else
                            <span class="text-xs text-gray-400">Tanpa Grup</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($contact->is_valid_wa)
                            <span class="text-xs text-emerald-600 dark:text-emerald-400 font-medium inline-flex whitespace-nowrap items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Valid
                            </span>
                            @else
                            <span class="text-xs text-rose-600 dark:text-rose-400 font-medium inline-flex whitespace-nowrap items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Tidak Valid
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                <form action="{{ route('contacts.verifyWa', $contact) }}" method="POST"
                                    x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                                    class="inline-flex m-0">
                                    @csrf
                                    <button type="submit" :disabled="submitting"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 disabled:opacity-60 transition active:scale-95 focus:outline-none">
                                        Status
                                    </button>
                                </form>

                                <button type="button"
                                    @click="editData = { id: {{ $contact->id }}, name: @js($contact->name ?? ''), phone_number: @js($contact->phone_number), institution: @js($contact->institution ?? ''), gender: @js($contact->gender ?? ''), group_id: '{{ $contact->group_id ?? '' }}', is_valid_wa: {{ $contact->is_valid_wa ? 'true' : 'false' }} }; showEditModal = true"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                    Edit
                                </button>

                                <button type="button"
                                    @click="deleteData = { action: @js(route('contacts.destroy', $contact)), title: 'Hapus Kontak?', prefix: 'Kontak', name: @js($contact->display_name), suffix: 'akan dihapus permanen dari daftar kontak.' }; showDeleteModal = true"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-gray-400 text-sm">
                            Belum ada data kontak yang sesuai.
                        </td>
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
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-4">Tambah Kontak Baru</h4>
            <form action="{{ route('contacts.store') }}" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Kontak (Opsional)</label>
                    <input type="text" name="name" placeholder="Contoh: Galih"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor WhatsApp</label>
                    <input type="text" name="phone_number" required placeholder="Contoh: 081234567890"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Instansi (Opsional)</label>
                        <input type="text" name="institution" placeholder="Contoh: PT Galih Abadi"
                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Gender (Opsional)</label>
                        <select name="gender"
                            class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih Gender</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Grup (Opsional)</label>
                    <select name="group_id"
                        class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Tanpa Grup</option>
                        @foreach($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                        @endforeach
                    </select>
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

    <div x-show="showEditModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showEditModal"
            @click="showEditModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showEditModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl transform transition-all">
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-4">Edit Kontak</h4>
            <form :action="'/contacts/' + editData.id" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Kontak</label>
                    <input type="text" name="name" x-model="editData.name" placeholder="Bisa dikosongkan"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor WhatsApp</label>
                    <input type="text" name="phone_number" x-model="editData.phone_number" required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Instansi</label>
                        <input type="text" name="institution" x-model="editData.institution" placeholder="Contoh: PT Galih Abadi"
                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Gender</label>
                        <select name="gender" x-model="editData.gender"
                            class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih Gender</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Grup</label>
                    <select name="group_id" x-model="editData.group_id"
                        class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Tanpa Grup</option>
                        @foreach($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                    <input type="checkbox" name="is_valid_wa" value="1" x-model="editData.is_valid_wa"
                        class="rounded border-gray-300 dark:border-slate-700 text-emerald-600 focus:ring-0 focus:ring-offset-0 focus:outline-none">
                    Nomor Valid WhatsApp
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showEditModal = false"
                        class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showImportModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showImportModal"
            @click="showImportModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showImportModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl transform transition-all">
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1">Import Kontak</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                Format CSV: <code class="bg-gray-100 dark:bg-slate-800 px-1 py-0.5 rounded">Nama,Nomor,Instansi,Gender</code> atau <code class="bg-gray-100 dark:bg-slate-800 px-1 py-0.5 rounded">Nomor</code> saja (Nama, Instansi, Gender opsional; Gender: <code class="bg-gray-100 dark:bg-slate-800 px-1 py-0.5 rounded">L/P</code> atau <code class="bg-gray-100 dark:bg-slate-800 px-1 py-0.5 rounded">Laki-laki/Perempuan</code>).
            </p>
            <form action="{{ route('contacts.import') }}" method="POST" enctype="multipart/form-data"
                x-data="{ submitting: false, csvFileName: '' }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pilih File CSV</label>
                    <div class="relative flex items-center gap-3 w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 p-1.5 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500 transition">
                        <input type="file" name="file" accept=".csv,.txt" required
                            @change="csvFileName = $event.target.files[0]?.name || ''"
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400 text-xs font-semibold shrink-0 pointer-events-none">
                            Pilih File
                        </span>
                        <span class="text-xs truncate pr-2 pointer-events-none"
                            :class="csvFileName ? 'text-gray-700 dark:text-gray-200 font-medium' : 'text-gray-400'"
                            x-text="csvFileName || 'Belum ada file dipilih'"></span>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Masukkan ke Grup (Opsional)</label>
                    <select name="group_id"
                        class="w-full pl-3 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Tanpa Grup</option>
                        @foreach($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showImportModal = false"
                        class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                        <span x-text="submitting ? 'Mengimpor...' : 'Import Sekarang'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showGroupModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showGroupModal"
            @click="showGroupModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showGroupModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl space-y-4 transform transition-all">
            <div class="flex items-center justify-between">
                <h4 class="text-base font-bold text-gray-800 dark:text-gray-100">Kelola Grup Kontak</h4>
                <button type="button" @click="showGroupModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition active:scale-95 focus:outline-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('groups.store') }}" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="flex gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Nama grup baru..."
                    class="flex-1 px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                <button type="submit" :disabled="submitting"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none shrink-0">
                    <span x-text="submitting ? 'Menambah...' : 'Tambah'"></span>
                </button>
            </form>

            <div class="max-h-56 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-800 border border-gray-100 dark:border-slate-800 rounded-xl">
                @forelse($groups as $group)
                <div class="flex items-center justify-between px-3 py-2.5 text-sm">
                    <div>
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $group->name }}</span>
                        <span class="text-xs text-gray-400 ml-1">({{ $group->contacts_count }} kontak)</span>
                    </div>
                    <button type="button"
                        @click="deleteData = { action: @js(route('groups.destroy', $group)), title: 'Hapus Grup Kontak?', prefix: 'Grup', name: @js($group->name), suffix: 'akan dihapus. Kontak di dalamnya tidak ikut terhapus.' }; showDeleteModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                        Hapus
                    </button>
                </div>
                @empty
                <p class="text-xs text-gray-400 text-center py-4">Belum ada grup.</p>
                @endforelse
            </div>

            @if($groups->isNotEmpty())
            <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-slate-800">
                <span class="text-xs text-gray-400">Total {{ $groups->count() }} grup</span>
                <button type="button"
                    @click="deleteData = { action: @js(route('groups.destroyAll')), title: 'Hapus Semua Grup?', prefix: 'Total', name: '{{ $groups->count() }} grup kontak', suffix: 'akan dihapus permanen. Kontak di dalamnya tidak ikut terhapus.' }; showDeleteModal = true"
                    class="px-3.5 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-xs font-semibold transition active:scale-95 focus:outline-none">
                    Hapus Semua Grup
                </button>
            </div>
            @endif
        </div>
    </div>

    <div x-show="showDeleteModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-[60] flex items-center justify-center p-4">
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
                    <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100" x-text="deleteData.title"></h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                        <span x-text="deleteData.prefix"></span>
                        <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="deleteData.name"></span>
                        <span x-text="deleteData.suffix"></span>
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

</div>
@endsection