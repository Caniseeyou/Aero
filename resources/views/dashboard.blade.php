@extends('layouts.app')

@section('title', 'Aero')
@section('page_title', 'Dashboard')

@section('content')
<div class="space-y-4 sm:space-y-6">

    <!-- KARTU STATISTIK INTERAKTIF (BISA DIKLIK) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
        <!-- Stat 1: Total Pesan Terkirim -->
        <a href="{{ route('broadcasts.index', ['status' => 'completed']) }}"
           class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-gray-100 dark:border-slate-800 hover:border-emerald-500/50 dark:hover:border-emerald-500/50 shadow-sm hover:shadow transition flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider truncate">Pesan Terkirim</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($totalMessagesSent) }}</h3>
            </div>
            <div class="w-9 h-9 sm:w-12 sm:h-12 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </a>

        <!-- Stat 2: Perangkat Aktif -->
        <a href="{{ route('devices.index') }}"
           class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-gray-100 dark:border-slate-800 hover:border-emerald-500/50 dark:hover:border-emerald-500/50 shadow-sm hover:shadow transition flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider truncate">Perangkat Aktif</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">
                    {{ $activeDevices }} <span class="text-xs sm:text-sm font-medium text-gray-400">/ {{ $totalDevices }}</span>
                </h3>
            </div>
            <div class="w-9 h-9 sm:w-12 sm:h-12 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
            </div>
        </a>

        <!-- Stat 3: Total Kontak -->
        <a href="{{ route('contacts.index') }}"
           class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-gray-100 dark:border-slate-800 hover:border-emerald-500/50 dark:hover:border-emerald-500/50 shadow-sm hover:shadow transition flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider truncate">Kontak</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($totalContacts) }}</h3>
            </div>
            <div class="w-9 h-9 sm:w-12 sm:h-12 bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </div>
        </a>

        <!-- Stat 4: Total Broadcast -->
        <a href="{{ route('broadcasts.index') }}"
           class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-gray-100 dark:border-slate-800 hover:border-emerald-500/50 dark:hover:border-emerald-500/50 shadow-sm hover:shadow transition flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider truncate">Broadcast</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($totalBroadcasts) }}</h3>
            </div>
            <div class="w-9 h-9 sm:w-12 sm:h-12 bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
        </a>
    </div>

    <!-- GRID KONTEN BAWAH: AKTIVITAS BROADCAST & STATUS PERANGKAT -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 items-start">

        <!-- KIRI: TABEL RECENT BROADCAST DINAMIS (2 KOLOM) -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-4 sm:p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <h3 class="text-base sm:text-lg font-bold text-gray-800 dark:text-gray-100">Aktivitas Broadcast Terakhir</h3>
                <a href="{{ route('broadcasts.index') }}" class="text-xs sm:text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 whitespace-nowrap">
                    Lihat Semua
                </a>
            </div>

            <!-- TAMPILAN KARTU KHUSUS ANDROID / MOBILE -->
            <div class="md:hidden space-y-2.5">
                @forelse($recentBroadcasts as $broadcast)
                @php
                    $percent = $broadcast->total_recipients > 0
                        ? round(($broadcast->sent_count / $broadcast->total_recipients) * 100)
                        : 0;
                @endphp
                <div class="rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-950/60 p-3.5 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100 truncate">{{ $broadcast->name }}</p>
                            <p class="text-[11px] text-gray-400">{{ $broadcast->created_at ? $broadcast->created_at->diffForHumans() : '-' }}</p>
                        </div>
                        @if($broadcast->status === 'completed')
                        <span class="shrink-0 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] px-2 py-0.5 rounded-full font-medium">Completed</span>
                        @elseif($broadcast->status === 'sending')
                        <span class="shrink-0 bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[11px] px-2 py-0.5 rounded-full font-medium">Sending</span>
                        @elseif($broadcast->status === 'pending')
                        <span class="shrink-0 bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 text-[11px] px-2 py-0.5 rounded-full font-medium">Pending</span>
                        @elseif($broadcast->status === 'draft')
                        <span class="shrink-0 bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 text-[11px] px-2 py-0.5 rounded-full font-medium">Draft</span>
                        @else
                        <span class="shrink-0 bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-[11px] px-2 py-0.5 rounded-full font-medium">{{ ucfirst($broadcast->status) }}</span>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-1">
                        @foreach($broadcast->groups as $grp)
                        <span class="inline-block whitespace-nowrap bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 text-[11px] px-2 py-0.5 rounded-full font-medium border border-purple-100 dark:border-purple-800">{{ $grp->name }}</span>
                        @endforeach
                        @if($broadcast->contacts->isNotEmpty())
                        <span class="inline-block whitespace-nowrap bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 text-[11px] px-2 py-0.5 rounded-full font-medium border border-blue-100 dark:border-blue-800">
                            {{ $broadcast->contacts->count() === 1 ? $broadcast->contacts->first()->display_name : $broadcast->contacts->count() . ' Kontak' }}
                        </span>
                        @endif
                        @if($broadcast->groups->isEmpty() && $broadcast->contacts->isEmpty())
                        <span class="inline-block whitespace-nowrap bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 text-[11px] px-2 py-0.5 rounded-full font-medium border border-purple-100 dark:border-purple-800">{{ $broadcast->group->name ?? '-' }}</span>
                        @endif
                    </div>

                    <div>
                        <div class="w-full bg-gray-200 dark:bg-slate-800 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $percent }}%;"></div>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 block">{{ $broadcast->sent_count }} / {{ $broadcast->total_recipients }} Pesan</span>
                    </div>
                </div>
                @empty
                <p class="py-8 text-center text-gray-400 text-xs sm:text-sm">
                    Belum ada aktivitas broadcast.
                </p>
                @endforelse
            </div>

            <!-- TABEL DESKTOP -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-gray-300 uppercase font-semibold text-xs border-b border-gray-100 dark:border-slate-800">
                        <tr class="whitespace-nowrap">
                            <th class="py-3 px-4">Nama Campaign</th>
                            <th class="py-3 px-4">Target Penerima</th>
                            <th class="py-3 px-4">Progress</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse($recentBroadcasts as $broadcast)
                        @php
                            $percent = $broadcast->total_recipients > 0
                                ? round(($broadcast->sent_count / $broadcast->total_recipients) * 100)
                                : 0;
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-4 font-semibold text-gray-800 dark:text-gray-100 whitespace-nowrap">
                                {{ $broadcast->name }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($broadcast->groups as $grp)
                                    <span class="inline-block whitespace-nowrap bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 text-xs px-2.5 py-0.5 rounded-full font-medium border border-purple-100 dark:border-purple-800">
                                        {{ $grp->name }}
                                    </span>
                                    @endforeach

                                    @if($broadcast->contacts->isNotEmpty())
                                    <span class="inline-block whitespace-nowrap bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 text-xs px-2.5 py-0.5 rounded-full font-medium border border-blue-100 dark:border-blue-800">
                                        {{ $broadcast->contacts->count() === 1 ? $broadcast->contacts->first()->display_name : $broadcast->contacts->count() . ' Kontak' }}
                                    </span>
                                    @endif

                                    @if($broadcast->groups->isEmpty() && $broadcast->contacts->isEmpty())
                                    <span class="inline-block whitespace-nowrap bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 text-xs px-2.5 py-0.5 rounded-full font-medium border border-purple-100 dark:border-purple-800">
                                        {{ $broadcast->group->name ?? '-' }}
                                    </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 min-w-[150px]">
                                <div class="w-full bg-gray-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                                    <div class="bg-emerald-500 h-2 rounded-full transition-all duration-500" style="width: {{ $percent }}%;"></div>
                                </div>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 block whitespace-nowrap">
                                    {{ $broadcast->sent_count }} / {{ $broadcast->total_recipients }} Pesan
                                </span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($broadcast->status === 'completed')
                                <span class="bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs px-2.5 py-1 rounded-full font-medium inline-block">Completed</span>
                                @elseif($broadcast->status === 'sending')
                                <span class="bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs px-2.5 py-1 rounded-full font-medium inline-block">Sending</span>
                                @elseif($broadcast->status === 'pending')
                                <span class="bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 text-xs px-2.5 py-1 rounded-full font-medium inline-block">Pending</span>
                                @elseif($broadcast->status === 'draft')
                                <span class="bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 text-xs px-2.5 py-1 rounded-full font-medium inline-block">Draft</span>
                                @else
                                <span class="bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-xs px-2.5 py-1 rounded-full font-medium inline-block">{{ ucfirst($broadcast->status) }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                {{ $broadcast->created_at ? $broadcast->created_at->diffForHumans() : '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-400 text-sm">
                                Belum ada aktivitas broadcast.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KANAN: AKSI CEPAT & STATUS PERANGKAT (1 KOLOM) -->
        <div class="space-y-4">
            <!-- Aksi Cepat -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-5 space-y-3">
                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Aksi Cepat</h3>
                <div class="grid grid-cols-1 gap-2.5">
                    <a href="{{ route('broadcasts.create') }}"
                       class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition active:scale-[0.98] flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        Buat Broadcast Baru
                    </a>
                    <a href="{{ route('contacts.index') }}"
                       class="w-full bg-gray-50 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 text-xs font-semibold px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 transition active:scale-[0.98] flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Kelola Kontak & Grup
                    </a>
                </div>
            </div>

            <!-- Ringkasan Perangkat -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Status Perangkat</h3>
                    <a href="{{ route('devices.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-500">Kelola</a>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-slate-800">
                    @forelse($recentDevices as $device)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate">{{ $device->name }}</p>
                            <p class="text-[11px] text-gray-400 font-mono truncate">{{ $device->phone_number ? '+' . $device->phone_number : 'Belum ada nomor' }}</p>
                        </div>
                        @if($device->status === 'connected')
                        <span class="shrink-0 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 px-2 py-0.5 rounded-full">Terhubung</span>
                        @elseif($device->status === 'scan_required')
                        <span class="shrink-0 text-[11px] font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 px-2 py-0.5 rounded-full">Perlu Scan</span>
                        @else
                        <span class="shrink-0 text-[11px] font-semibold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 px-2 py-0.5 rounded-full">Terputus</span>
                        @endif
                    </div>
                    @empty
                    <p class="text-xs text-gray-400 py-3 text-center">Belum ada perangkat terdaftar.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

</div>
@endsection