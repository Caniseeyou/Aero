@extends('layouts.app')

@section('title', 'Aero')
@section('page_title', 'Perangkat')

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

@php
$liveQrMap = $devices->mapWithKeys(function ($d) {
if ($d->status === 'connected') {
return [$d->id => ['status' => 'connected', 'qr_src' => null, 'qr_zoom_src' => null]];
}
$qr = (string) ($d->qr_code ?? '');
$isBase64 = str_starts_with($qr, 'data:image/');
$payload = urlencode($qr !== '' ? $qr : $d->session_id);
return [$d->id => [
'status' => $d->status,
'qr_src' => $isBase64 ? $qr : 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=' . $payload,
'qr_zoom_src' => $isBase64 ? $qr : 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . $payload,
]];
});
@endphp

<div class="space-y-4 sm:space-y-5"
    x-data="{
        showAddModal: false,
        showEditModal: false,
        showConnectModal: false,
        showDisconnectModal: false,
        showDeleteModal: false,
        showQrModal: false,
        editData: { id: '', name: '', phone_number: '' },
        connectData: { id: '', name: '', phone_number: '' },
        disconnectData: { id: '', name: '' },
        deleteData: { id: '', name: '', broadcasts_count: 0 },
        qrData: { id: null, name: '', src: '', session_id: '' },
        liveQr: @js($liveQrMap),
        wahaOffline: false,
        pollTimer: null,
        isPolling: false,
        queuedPoll: false,
        init() {
            this.schedulePoll(4000);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && this.shouldPoll()) {
                    this.pollPendingDevices();
                }
            });
        },
        shouldPoll() {
            if (this.showQrModal && this.qrData.id) return true;
            return Object.values(this.liveQr).some(d => d.status === 'scan_required');
        },
        pollIntervalMs(offline = false) {
            if (offline) return 10000;
            return this.showQrModal ? 1500 : 5000;
        },
        schedulePoll(delayMs = null) {
            if (this.pollTimer) clearTimeout(this.pollTimer);
            if (!this.shouldPoll()) return;
            const wait = delayMs !== null ? delayMs : this.pollIntervalMs(this.wahaOffline);
            this.pollTimer = setTimeout(() => this.pollPendingDevices(), wait);
        },
        async pollPendingDevices() {
            if (this.isPolling) {
                if (this.showQrModal) {
                    this.queuedPoll = true;
                }
                return;
            }
            if (document.hidden || !this.shouldPoll()) {
                this.schedulePoll();
                return;
            }
            this.isPolling = true;
            let offline = false;
            const modalId = this.showQrModal && this.qrData.id ? String(this.qrData.id) : null;
            const ids = modalId
                ? [modalId]
                : Object.keys(this.liveQr).filter(id => this.liveQr[id].status === 'scan_required');

            for (const id of ids) {
                try {
                    const res = await fetch(`/devices/${id}/live-status`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) continue;
                    const data = await res.json();
                    if (data.waha_offline) {
                        offline = true;
                    }
                    if (this.liveQr[id]) {
                        const prevStatus = this.liveQr[id].status;
                        this.liveQr[id].status = data.status;
                        this.liveQr[id].qr_src = data.qr_src;
                        this.liveQr[id].qr_zoom_src = data.qr_zoom_src;

                        if (prevStatus === 'scan_required' && data.status === 'disconnected') {
                            if (this.pollTimer) clearTimeout(this.pollTimer);
                            this.showQrModal = false;
                            this.isPolling = false;
                            setTimeout(() => window.location.reload(), 180);
                            return;
                        }
                    }
                    if (this.showQrModal && Number(this.qrData.id) === Number(id) && data.qr_zoom_src) {
                        this.qrData.src = data.qr_zoom_src;
                    }
                    if (data.status === 'connected') {
                        if (this.pollTimer) clearTimeout(this.pollTimer);
                        this.showQrModal = false;
                        this.isPolling = false;
                        setTimeout(() => window.location.reload(), 180);
                        return;
                    }
                } catch (e) {
                    offline = true;
                }
            }
            this.wahaOffline = offline;
            this.isPolling = false;
            if (this.queuedPoll) {
                this.queuedPoll = false;
                this.pollPendingDevices();
                return;
            }
            this.schedulePoll(this.pollIntervalMs(offline));
        }
    }"
    @keydown.escape.window="showAddModal = false; showEditModal = false; showConnectModal = false; showDisconnectModal = false; showDeleteModal = false; showQrModal = false">

    <!-- PESAN NOTIFIKASI ERROR -->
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

    <!-- HEADER ACTION -->
    <div class="flex items-center justify-end">
        <button type="button" @click="showAddModal = true"
            class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2.5 rounded-xl transition active:scale-[0.98] flex items-center justify-center gap-2 shadow-sm focus:outline-none">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Perangkat</span>
        </button>
    </div>

    <!-- STATS CARD RINGKASAN DINAMIS -->
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-5">
        <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-semibold text-gray-400 uppercase tracking-wider truncate">Perangkat</p>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $totalDevices }}</h3>
            </div>
            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-semibold text-gray-400 uppercase tracking-wider truncate">Perangkat Aktif</p>
                <h3 class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">{{ $connectedCount }}</h3>
            </div>
            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </div>

        <div class="col-span-2 md:col-span-1 bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] sm:text-xs font-semibold text-gray-400 uppercase tracking-wider truncate">Perlu Scan / Putus</p>
                <h3 class="text-xl sm:text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ $pendingCount }}</h3>
            </div>
            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- FILTER & SEARCH BAR -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-4 sm:p-6 space-y-4 sm:space-y-5">
        <form method="GET" action="{{ route('devices.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="relative flex-1 max-w-md">
                <svg class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, nomor, atau session ID..."
                    class="w-full pl-10 pr-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select name="status" onchange="this.form.submit()"
                    class="pl-4 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-gray-600 dark:text-gray-200 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Semua Status</option>
                    <option value="connected" {{ request('status') === 'connected' ? 'selected' : '' }}>Terhubung</option>
                    <option value="scan_required" {{ request('status') === 'scan_required' ? 'selected' : '' }}>Perlu Scan</option>
                    <option value="disconnected" {{ request('status') === 'disconnected' ? 'selected' : '' }}>Terputus</option>
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition active:scale-95 focus:outline-none">
                    Cari
                </button>

                @if(request()->filled('search') || request()->filled('status'))
                <a href="{{ route('devices.index') }}" class="px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-500 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95">
                    Reset
                </a>
                @endif
            </div>
        </form>

        <!-- GRID KARTU PERANGKAT -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @forelse($devices as $device)
            <div class="rounded-2xl border {{ $device->status === 'scan_required' ? 'border-amber-200 dark:border-amber-900/60' : ($device->status === 'disconnected' ? 'border-rose-200 dark:border-rose-900/60' : 'border-gray-100 dark:border-slate-800') }} bg-gray-50/50 dark:bg-slate-950/60 p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <!-- Header Kartu -->
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-gray-100 dark:border-slate-800">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl {{ $device->status === 'connected' ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-400' : ($device->status === 'scan_required' ? 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-400' : 'bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-400') }} flex items-center justify-center font-bold text-xs shrink-0">
                                WA
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100 truncate">{{ $device->name }}</h4>
                                <p class="text-xs font-mono text-gray-500 dark:text-gray-400 truncate">
                                    {{ $device->phone_number ? '+' . $device->phone_number : 'Belum terhubung' }}
                                </p>
                            </div>
                        </div>

                        @if($device->status === 'connected')
                        <span class="shrink-0 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] px-2.5 py-0.5 rounded-full font-semibold inline-flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Terhubung
                        </span>
                        @elseif($device->status === 'scan_required')
                        <span class="shrink-0 bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[11px] px-2.5 py-0.5 rounded-full font-semibold inline-flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Perlu Scan
                        </span>
                        @else
                        <span class="shrink-0 bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-[11px] px-2.5 py-0.5 rounded-full font-semibold">
                            Terputus
                        </span>
                        @endif
                    </div>

                    <!-- Info Session -->
                    <div class="space-y-1.5 text-xs text-gray-500 dark:text-gray-400">
                        <div class="flex items-center justify-between gap-2">
                            <span>Session ID</span>
                            <span class="font-mono font-medium text-gray-700 dark:text-gray-200 truncate max-w-[170px]">{{ $device->session_id }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Terakhir Aktif</span>
                            <span class="font-medium text-gray-700 dark:text-gray-200">{{ $device->last_active_at ? $device->last_active_at->diffForHumans() : 'Belum pernah' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Riwayat Broadcast</span>
                            <span class="font-medium text-gray-700 dark:text-gray-200">{{ $device->broadcasts_count }} campaign</span>
                        </div>
                    </div>

                    @if($device->status !== 'connected')
                    <!-- AREA QR CODE -->
                    <div class="bg-white dark:bg-slate-900 border border-dashed border-gray-200 dark:border-slate-700 rounded-xl p-4 flex flex-col items-center justify-center space-y-2.5">
                        @php
                        $qrMeta = $liveQrMap[$device->id];
                        @endphp
                        <button type="button"
                            @click="qrData = { id: {{ $device->id }}, name: @js($device->name), src: liveQr[{{ $device->id }}]?.qr_zoom_src || @js($qrMeta['qr_zoom_src']), session_id: @js($device->session_id) }; showQrModal = true; $nextTick(() => pollPendingDevices())"
                            title="Klik untuk memperbesar QR Code"
                            class="group relative p-2 bg-white rounded-xl shadow-sm hover:shadow-md transition active:scale-95 focus:outline-none cursor-pointer">
                            <img :src="liveQr[{{ $device->id }}]?.qr_src || @js($qrMeta['qr_src'])"
                                alt="QR Code {{ $device->name }}"
                                class="w-28 h-28 rounded-lg object-contain transition group-hover:opacity-90">
                            <span class="mt-1.5 block text-[10px] font-semibold text-emerald-600">Klik untuk perbesar</span>
                        </button>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 text-center leading-relaxed">
                            @if($device->status === 'disconnected')
                            Sesi terputus. Klik <strong class="text-amber-600 dark:text-amber-400">Scan Ulang</strong> untuk membuat QR baru, atau klik <strong class="text-emerald-600 dark:text-emerald-400">Hubungkan</strong>.
                            @else
                            Scan QR di WhatsApp, atau klik <strong class="text-emerald-600 dark:text-emerald-400">Hubungkan</strong>.
                            @endif
                        </p>
                        @if($device->status === 'scan_required')
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-medium"
                            :class="wahaOffline ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400'">
                            <span class="w-1.5 h-1.5 rounded-full animate-pulse" :class="wahaOffline ? 'bg-amber-500' : 'bg-emerald-500'"></span>
                            <span x-text="wahaOffline ? 'Menunggu layanan WhatsApp aktif...' : 'Auto-refresh QR aktif'"></span>
                        </span>
                        @endif
                    </div>
                    @endif
                </div>

                <!-- TOMBOL AKSI KARTU -->
                <div class="flex flex-wrap items-center justify-end gap-1.5 pt-3 border-t border-gray-100 dark:border-slate-800">
                    @if($device->status === 'connected')
                    <form action="{{ route('devices.checkStatus', $device) }}" method="POST"
                        x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                        class="inline-flex m-0">
                        @csrf
                        <button type="submit" :disabled="submitting"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-sky-600 dark:text-sky-400 bg-sky-50 dark:bg-sky-950/50 hover:bg-sky-100 dark:hover:bg-sky-900/60 disabled:opacity-60 transition active:scale-95 focus:outline-none">
                            Status
                        </button>
                    </form>

                    <button type="button"
                        @click="editData = { id: {{ $device->id }}, name: @js($device->name), phone_number: @js($device->phone_number ?? '') }; showEditModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition active:scale-95 focus:outline-none">
                        Edit
                    </button>

                    <button type="button"
                        @click="disconnectData = { id: {{ $device->id }}, name: @js($device->name) }; showDisconnectModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/60 transition active:scale-95 focus:outline-none">
                        Disconnect
                    </button>
                    @else
                    <form action="{{ route('devices.checkStatus', $device) }}" method="POST"
                        x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                        class="inline-flex m-0">
                        @csrf
                        <button type="submit" :disabled="submitting"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-sky-600 dark:text-sky-400 bg-sky-50 dark:bg-sky-950/50 hover:bg-sky-100 dark:hover:bg-sky-900/60 disabled:opacity-60 transition active:scale-95 focus:outline-none">
                            Status
                        </button>
                    </form>

                    @if($device->status === 'disconnected')
                    <form action="{{ route('devices.refreshQr', $device) }}" method="POST"
                        x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                        class="inline-flex m-0">
                        @csrf
                        <button type="submit" :disabled="submitting"
                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/60 disabled:opacity-60 transition active:scale-95 focus:outline-none">
                            <span x-text="submitting ? 'Memuat...' : 'Scan Ulang'"></span>
                        </button>
                    </form>
                    @endif

                    <button type="button"
                        @click="connectData = { id: {{ $device->id }}, name: @js($device->name), phone_number: @js($device->phone_number ?? '') }; showConnectModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition active:scale-95 focus:outline-none">
                        Hubungkan
                    </button>

                    <button type="button"
                        @click="editData = { id: {{ $device->id }}, name: @js($device->name), phone_number: @js($device->phone_number ?? '') }; showEditModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 transition active:scale-95 focus:outline-none">
                        Edit
                    </button>
                    @endif

                    <button type="button"
                        @click="deleteData = { id: {{ $device->id }}, name: @js($device->name), broadcasts_count: {{ $device->broadcasts_count }} }; showDeleteModal = true"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                        Hapus
                    </button>
                </div>
            </div>
            @empty
            <div class="col-span-full py-10 text-center text-gray-400 text-xs sm:text-sm">
                Belum ada perangkat WhatsApp yang sesuai.
            </div>
            @endforelse
        </div>
    </div>

    <!-- MODAL TAMBAH PERANGKAT -->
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
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-4">Tambah Perangkat Baru</h4>
            <form action="{{ route('devices.store') }}" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Perangkat</label>
                    <input type="text" name="name" required placeholder="Contoh: Costumer Service"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor WhatsApp (Opsional)</label>
                    <input type="text" name="phone_number" placeholder="Contoh: 081234567890"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <p class="text-[11px] text-gray-400 mt-1">Bisa dikosongkan dulu dan diisi saat menghubungkan sesi.</p>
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

    <!-- MODAL EDIT PERANGKAT -->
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
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-4">Edit Perangkat</h4>
            <form :action="'/devices/' + editData.id" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Perangkat</label>
                    <input type="text" name="name" x-model="editData.name" required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor WhatsApp</label>
                    <input type="text" name="phone_number" x-model="editData.phone_number" placeholder="Contoh: 081234567890"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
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

    <!-- MODAL HUBUNGKAN PERANGKAT -->
    <div x-show="showConnectModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showConnectModal"
            @click="showConnectModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showConnectModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-md p-6 shadow-2xl transform transition-all">
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1">Hubungkan Perangkat</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                Masukkan nomor WhatsApp yang sudah di-scan pada perangkat <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="connectData.name"></span> untuk memverifikasi sesi.
            </p>
            <form :action="'/devices/' + connectData.id + '/connect'" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor WhatsApp</label>
                    <input type="text" name="phone_number" x-model="connectData.phone_number" required placeholder="Contoh: 081234567890"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showConnectModal = false"
                        class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                        <span x-text="submitting ? 'Menghubungkan...' : 'Aktifkan Sesi'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KONFIRMASI DISCONNECT (KHAS AERO) -->
    <div x-show="showDisconnectModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showDisconnectModal"
            @click="showDisconnectModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showDisconnectModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-sm p-6 shadow-2xl space-y-4 transform transition-all">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728m-2.829-2.829a5 5 0 000-7.07m-4.243 4.243a1 1 0 11-1.414-1.414 1 1 0 011.414 1.414z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100">Putuskan Sesi Perangkat?</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                        Sesi WhatsApp pada <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="disconnectData.name"></span> akan diputuskan hingga dihubungkan kembali.
                    </p>
                </div>
            </div>

            <form :action="'/devices/' + disconnectData.id + '/disconnect'" method="POST"
                x-data="{ submitting: false }" @submit="setTimeout(() => submitting = true, 0)"
                class="flex justify-end gap-2 pt-1">
                @csrf
                <button type="button" @click="showDisconnectModal = false"
                    class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                    Batal
                </button>
                <button type="submit" :disabled="submitting"
                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 disabled:opacity-60 text-white text-xs font-semibold transition active:scale-95 focus:outline-none">
                    <span x-text="submitting ? 'Memutuskan...' : 'Disconnect'"></span>
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS PERANGKAT (KHAS AERO) -->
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
                    <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100">Hapus Perangkat?</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                        Perangkat <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="deleteData.name"></span>
                        <span x-show="deleteData.broadcasts_count > 0">
                            beserta <span class="font-semibold text-rose-500" x-text="deleteData.broadcasts_count"></span> riwayat broadcast terkait
                        </span>
                        akan dihapus permanen.
                    </p>
                </div>
            </div>

            <form :action="'/devices/' + deleteData.id" method="POST"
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

    <!-- MODAL ZOOM QR CODE (KHAS AERO) -->
    <div x-show="showQrModal"
        x-transition:enter="ease-out duration-300"
        x-transition:leave="ease-in duration-200"
        style="display: none;"
        class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
        <div x-show="showQrModal"
            @click="showQrModal = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 transform transition-all">
            <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
        </div>

        <div x-show="showQrModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-sm p-6 shadow-2xl space-y-4 transform transition-all text-center">
            <div class="text-left min-w-0">
                <h4 class="text-base font-bold text-gray-800 dark:text-gray-100 truncate" x-text="qrData.name"></h4>
                <p class="text-[11px] font-mono text-gray-400 truncate" x-text="qrData.session_id"></p>
            </div>

            <div class="p-4 bg-white rounded-2xl border border-gray-100 inline-flex items-center justify-center shadow-sm">
                <img :src="qrData.src" :alt="'QR Code ' + qrData.name" class="w-60 h-60 sm:w-64 sm:h-64 rounded-lg object-contain">
            </div>

            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                Buka WhatsApp di HP Anda, pilih <strong class="text-gray-700 dark:text-gray-200">Perangkat Tertaut</strong>, lalu arahkan kamera ke QR Code ini.
            </p>

            <p class="text-[11px] font-medium"
                :class="wahaOffline ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400'"
                x-text="wahaOffline ? 'Menunggu layanan WhatsApp aktif...' : 'QR diperbarui otomatis'"></p>

            <div class="flex justify-end pt-1">
                <button type="button" @click="showQrModal = false"
                    class="w-full px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection