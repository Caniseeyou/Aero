@extends('layouts.app')

@section('title', 'Aero')
@section('page_title', 'Riwayat Broadcast')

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

<div
    x-data="{
         showDetailModal: false,
         showDeleteModal: false,
         actionError: '',
         detailId: null,
         detail: { name: '', status: '', status_label: '', device: '', message: '', delay_seconds: 0, created_at: '', attachments: [], logs: [] },
         deleteData: { id: '', name: '' },
         liveBroadcasts: @js($broadcastStates ?? []),
         pollTimer: null,
         isPolling: false,
         init() {
             this.schedulePoll(1200);
             document.addEventListener('visibilitychange', () => {
                 if (!document.hidden && this.shouldPoll()) {
                     this.pollLiveBroadcasts();
                 }
             });
         },
         shouldPoll() {
             return Object.values(this.liveBroadcasts).some(b => b.status === 'pending' || b.status === 'sending');
         },
         schedulePoll(delayMs = 2000) {
             if (this.pollTimer) clearTimeout(this.pollTimer);
             if (!this.shouldPoll()) return;
             this.pollTimer = setTimeout(() => this.pollLiveBroadcasts(), delayMs);
         },
         openDetail(id) {
             this.detailId = id;
             const item = this.liveBroadcasts[id];
             if (item) {
                 this.detail = { ...item };
             }
             this.showDetailModal = true;
             if (item && (item.status === 'pending' || item.status === 'sending')) {
                 this.pollLiveBroadcasts();
             }
         },
         async sendDraftNow(id, formEl) {
             this.actionError = '';
             try {
                 const tokenInput = formEl.querySelector('input[name=_token]');
                 const res = await fetch(formEl.action, {
                     method: 'POST',
                     headers: {
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': tokenInput ? tokenInput.value : '',
                         'X-Requested-With': 'XMLHttpRequest'
                     }
                 });
                 if (res.status === 422) {
                     const errData = await res.json().catch(() => ({}));
                     this.actionError = errData.message || 'Gagal mengirim campaign.';
                     return false;
                 }
                 if (!res.ok) {
                     formEl.submit();
                     return true;
                 }
                 const data = await res.json();
                 if (data.broadcast) {
                     this.liveBroadcasts[id] = data.broadcast;
                     if (this.showDetailModal && Number(this.detailId) === Number(id)) {
                         this.detail = { ...data.broadcast };
                     }
                 }
                 this.schedulePoll(600);
                 return true;
             } catch (e) {
                 formEl.submit();
                 return true;
             }
         },
         statusText(status) {
             if (status === 'completed') return 'Selesai';
             if (status === 'sending') return 'Mengirim';
             if (status === 'pending') return 'Antrean';
             if (status === 'draft') return 'Draft';
             if (status === 'failed') return 'Gagal';
             return status ? status.charAt(0).toUpperCase() + status.slice(1) : '-';
         },
         statusBadgeClass(status, isMobile = false) {
             const pad = isMobile ? 'text-[11px] px-2 py-0.5' : 'text-xs px-2.5 py-1';
             if (status === 'sending') {
                 return `shrink-0 bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 ${pad} rounded-full font-semibold inline-flex items-center gap-1.5`;
             }
             if (status === 'completed') {
                 return `shrink-0 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 ${pad} rounded-full font-semibold inline-block`;
             }
             if (status === 'pending') {
                 return `shrink-0 bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 ${pad} rounded-full font-semibold inline-block`;
             }
             if (status === 'draft') {
                 return `shrink-0 bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 ${pad} rounded-full font-semibold inline-block`;
             }
             return `shrink-0 bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 ${pad} rounded-full font-semibold inline-block`;
         },
         async pollLiveBroadcasts() {
             if (this.isPolling || document.hidden || !this.shouldPoll()) {
                 this.schedulePoll(2000);
                 return;
             }
             this.isPolling = true;
             try {
                 const ids = Object.keys(this.liveBroadcasts)
                     .filter(id => ['pending', 'sending'].includes(this.liveBroadcasts[id]?.status))
                     .join(',');
                 if (!ids) {
                     return;
                 }
                 const url = @js(route('broadcasts.liveStatus')) + '?ids=' + encodeURIComponent(ids);
                 const res = await fetch(url, {
                     headers: { 'Accept': 'application/json' }
                 });
                 if (res.ok) {
                     const data = await res.json();
                     if (data.ok && data.broadcasts) {
                         for (const [id, item] of Object.entries(data.broadcasts)) {
                             this.liveBroadcasts[id] = item;
                             if (this.showDetailModal && Number(this.detailId) === Number(id)) {
                                 this.detail = { ...item };
                             }
                         }
                     }
                 }
             } catch (e) {
                 // retry on next interval
             } finally {
                 this.isPolling = false;
                 this.schedulePoll(2000);
             }
         }
     }"
    @keydown.escape.window="showDetailModal = false; showDeleteModal = false">

    <div x-show="actionError" x-transition.opacity.duration.200ms style="display: none;"
        class="mb-4 sm:mb-5 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 px-4 py-3 rounded-xl text-sm flex items-center justify-between gap-3">
        <span x-text="actionError"></span>
        <button type="button" @click="actionError = ''" class="text-xs font-semibold hover:underline shrink-0">Tutup</button>
    </div>

    <div class="space-y-4 sm:space-y-5">
        <div class="flex items-center justify-end">
            <a href="{{ route('broadcasts.create') }}"
                class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2.5 rounded-xl transition active:scale-[0.98] flex items-center justify-center gap-2 shadow-sm">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Campaign Baru</span>
            </a>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-none p-4 sm:p-6 space-y-4">

            <form method="GET" action="{{ route('broadcasts.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="relative flex-1 max-w-md">
                    <svg class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama campaign..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <select name="status" onchange="this.form.submit()"
                        class="pl-4 pr-10 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-gray-600 dark:text-gray-200 focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Status</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                        <option value="sending" {{ request('status') === 'sending' ? 'selected' : '' }}>Mengirim</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Antrean</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal</option>
                    </select>

                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition active:scale-95 focus:outline-none">
                        Cari
                    </button>

                    @if(request()->filled('search') || request()->filled('status'))
                    <a href="{{ route('broadcasts.index') }}" class="px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-500 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95">
                        Reset
                    </a>
                    @endif
                </div>
            </form>

            <div class="md:hidden space-y-3">
                @forelse($broadcasts as $broadcast)
                @php
                $percent = $broadcast->total_recipients > 0
                ? round(($broadcast->sent_count / $broadcast->total_recipients) * 100)
                : 0;
                $statusTextId = match($broadcast->status) {
                    'completed' => 'Selesai',
                    'sending' => 'Mengirim',
                    'pending' => 'Antrean',
                    'draft' => 'Draft',
                    'failed' => 'Gagal',
                    default => ucfirst($broadcast->status),
                };
                @endphp
                <div class="rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-950/60 p-3.5 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100 truncate">{{ $broadcast->name }}</h4>
                            <p class="text-[11px] text-gray-400 mt-0.5 truncate">
                                {{ $broadcast->device->name ?? 'Perangkat Dihapus' }}
                            </p>
                        </div>
                        <span :class="statusBadgeClass(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status), true)"
                            class="{{ match($broadcast->status) {
                            'sending' => 'shrink-0 bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[11px] px-2 py-0.5 rounded-full font-semibold inline-flex items-center gap-1.5',
                            'completed' => 'shrink-0 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] px-2 py-0.5 rounded-full font-semibold inline-block',
                            'pending' => 'shrink-0 bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 text-[11px] px-2 py-0.5 rounded-full font-semibold inline-block',
                            'draft' => 'shrink-0 bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 text-[11px] px-2 py-0.5 rounded-full font-semibold inline-block',
                            default => 'shrink-0 bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-[11px] px-2 py-0.5 rounded-full font-semibold inline-block',
                        } }}">
                            <span x-show="(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status)) === 'sending'"
                                @if($broadcast->status !== 'sending') style="display: none;" @endif
                                class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            <span x-text="statusText(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status))">{{ $statusTextId }}</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1">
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
                        @if($broadcast->attachments->count() > 0)
                        <span class="text-[11px] text-gray-400 ml-1">{{ $broadcast->attachments->count() }} lampiran</span>
                        @endif
                    </div>

                    <div>
                        <div class="w-full bg-gray-200 dark:bg-slate-800 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500"
                                :style="'width: ' + (liveBroadcasts[{{ $broadcast->id }}]?.percent ?? {{ $percent }}) + '%'"
                                style="width: {{ $percent }}%;"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            <span x-text="(liveBroadcasts[{{ $broadcast->id }}]?.sent_count ?? {{ $broadcast->sent_count }}) + ' / ' + (liveBroadcasts[{{ $broadcast->id }}]?.total_recipients ?? {{ $broadcast->total_recipients }}) + ' Pesan'">{{ $broadcast->sent_count }} / {{ $broadcast->total_recipients }} Pesan</span>
                            <span x-text="(liveBroadcasts[{{ $broadcast->id }}]?.percent ?? {{ $percent }}) + '%'">{{ $percent }}%</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-slate-800">
                        <span class="text-[11px] text-gray-400"
                            x-text="liveBroadcasts[{{ $broadcast->id }}]?.created_human ?? @js($broadcast->created_at ? $broadcast->created_at->diffForHumans() : '-')">
                            {{ $broadcast->created_at ? $broadcast->created_at->diffForHumans() : '-' }}
                        </span>

                        <div class="flex items-center gap-1.5 ml-auto">
                            <button type="button"
                                @click="openDetail({{ $broadcast->id }})"
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                Detail Log
                            </button>

                            @if($broadcast->status === 'draft')
                            <form action="{{ route('broadcasts.send', $broadcast) }}" method="POST"
                                x-data="{ submitting: false }"
                                x-show="(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status)) === 'draft'"
                                @submit.prevent="if (!submitting) { submitting = true; sendDraftNow({{ $broadcast->id }}, $el).then(ok => { if (!ok) submitting = false; }); }"
                                class="inline-flex m-0">
                                @csrf
                                <button type="submit" :disabled="submitting"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 disabled:opacity-60 transition active:scale-95 focus:outline-none">
                                    <span x-text="submitting ? 'Mengirim...' : 'Kirim'">Kirim</span>
                                </button>
                            </form>
                            @endif

                            @if(in_array($broadcast->status, ['completed', 'failed']))
                            <a href="{{ route('broadcasts.duplicate', $broadcast) }}"
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                Ulangi
                            </a>
                            @else
                            <template x-if="['completed', 'failed'].includes(liveBroadcasts[{{ $broadcast->id }}]?.status)">
                                <a href="{{ route('broadcasts.duplicate', $broadcast) }}"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                    Ulangi
                                </a>
                            </template>
                            @endif

                            <button type="button"
                                @click="deleteData = { id: {{ $broadcast->id }}, name: @js($broadcast->name) }; showDeleteModal = true"
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
                @empty
                <p class="py-8 text-center text-gray-400 text-xs sm:text-sm">
                    Belum ada riwayat pengiriman broadcast.
                </p>
                @endforelse
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-gray-300 uppercase font-semibold text-xs border-b border-gray-100 dark:border-slate-800">
                        <tr class="whitespace-nowrap">
                            <th class="py-3.5 px-4">Nama Campaign</th>
                            <th class="py-3.5 px-4">Perangkat</th>
                            <th class="py-3.5 px-4">Target Penerima</th>
                            <th class="py-3.5 px-4">Progress Pengiriman</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Waktu</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse($broadcasts as $broadcast)
                        @php
                        $percent = $broadcast->total_recipients > 0
                        ? round(($broadcast->sent_count / $broadcast->total_recipients) * 100)
                        : 0;
                        $statusTextId = match($broadcast->status) {
                            'completed' => 'Selesai',
                            'sending' => 'Mengirim',
                            'pending' => 'Antrean',
                            'draft' => 'Draft',
                            'failed' => 'Gagal',
                            default => ucfirst($broadcast->status),
                        };
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-800/40 transition">
                            <td class="py-4 px-4 font-semibold text-gray-800 dark:text-gray-100 whitespace-nowrap">
                                <div>{{ $broadcast->name }}</div>
                                @if($broadcast->attachments->count() > 0)
                                <span class="text-[11px] font-normal text-gray-400">{{ $broadcast->attachments->count() }} lampiran</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-xs whitespace-nowrap">
                                <span class="font-medium text-gray-700 dark:text-gray-200 block">{{ $broadcast->device->name ?? 'Perangkat Dihapus' }}</span>
                                <span class="text-gray-400">{{ $broadcast->device->phone_number ? '+' . $broadcast->device->phone_number : '-' }}</span>
                            </td>
                            <td class="py-4 px-4">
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
                            <td class="py-4 px-4 min-w-[180px]">
                                <div class="w-full bg-gray-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                                    <div class="bg-emerald-500 h-2 rounded-full transition-all duration-500"
                                        :style="'width: ' + (liveBroadcasts[{{ $broadcast->id }}]?.percent ?? {{ $percent }}) + '%'"
                                        style="width: {{ $percent }}%;"></div>
                                </div>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 block font-medium whitespace-nowrap"
                                    x-text="(liveBroadcasts[{{ $broadcast->id }}]?.sent_count ?? {{ $broadcast->sent_count }}) + ' / ' + (liveBroadcasts[{{ $broadcast->id }}]?.total_recipients ?? {{ $broadcast->total_recipients }}) + ' Pesan (' + (liveBroadcasts[{{ $broadcast->id }}]?.percent ?? {{ $percent }}) + '%)'">
                                    {{ $broadcast->sent_count }} / {{ $broadcast->total_recipients }} Pesan ({{ $percent }}%)
                                </span>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span :class="statusBadgeClass(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status), false)"
                                    class="{{ match($broadcast->status) {
                                    'sending' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs px-2.5 py-1 rounded-full font-semibold inline-flex items-center gap-1.5',
                                    'completed' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs px-2.5 py-1 rounded-full font-semibold inline-block',
                                    'pending' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 text-xs px-2.5 py-1 rounded-full font-semibold inline-block',
                                    'draft' => 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-700 text-xs px-2.5 py-1 rounded-full font-semibold inline-block',
                                    default => 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-xs px-2.5 py-1 rounded-full font-semibold inline-block',
                                } }}">
                                    <span x-show="(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status)) === 'sending'"
                                        @if($broadcast->status !== 'sending') style="display: none;" @endif
                                        class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span x-text="statusText(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status))">{{ $statusTextId }}</span>
                                </span>
                            </td>
                            <td class="py-4 px-4 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap"
                                x-text="liveBroadcasts[{{ $broadcast->id }}]?.created_human ?? @js($broadcast->created_at ? $broadcast->created_at->diffForHumans() : '-')">
                                {{ $broadcast->created_at ? $broadcast->created_at->diffForHumans() : '-' }}
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                        @click="openDetail({{ $broadcast->id }})"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                        Detail Log
                                    </button>

                                    @if($broadcast->status === 'draft')
                                    <form action="{{ route('broadcasts.send', $broadcast) }}" method="POST"
                                        x-data="{ submitting: false }"
                                        x-show="(liveBroadcasts[{{ $broadcast->id }}]?.status ?? @js($broadcast->status)) === 'draft'"
                                        @submit.prevent="if (!submitting) { submitting = true; sendDraftNow({{ $broadcast->id }}, $el).then(ok => { if (!ok) submitting = false; }); }"
                                        class="inline-flex m-0">
                                        @csrf
                                        <button type="submit" :disabled="submitting"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 disabled:opacity-60 transition active:scale-95 focus:outline-none">
                                            <span x-text="submitting ? 'Mengirim...' : 'Kirim'">Kirim</span>
                                        </button>
                                    </form>
                                    @endif

                                    @if(in_array($broadcast->status, ['completed', 'failed']))
                                    <a href="{{ route('broadcasts.duplicate', $broadcast) }}"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                        Ulangi
                                    </a>
                                    @else
                                    <template x-if="['completed', 'failed'].includes(liveBroadcasts[{{ $broadcast->id }}]?.status)">
                                        <a href="{{ route('broadcasts.duplicate', $broadcast) }}"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition active:scale-95 focus:outline-none">
                                            Ulangi
                                        </a>
                                    </template>
                                    @endif

                                    <button type="button"
                                        @click="deleteData = { id: {{ $broadcast->id }}, name: @js($broadcast->name) }; showDeleteModal = true"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition active:scale-95 focus:outline-none">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-400 text-sm">
                                Belum ada riwayat pengiriman broadcast.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="showDetailModal"
            x-transition:enter="ease-out duration-300"
            x-transition:leave="ease-in duration-200"
            style="display: none;"
            class="fixed inset-0 !mt-0 overflow-y-auto z-50 flex items-center justify-center p-4">
            <div x-show="showDetailModal"
                @click="showDetailModal = false"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 transform transition-all">
                <div class="absolute inset-0 bg-black/85 backdrop-blur-sm"></div>
            </div>

            <div x-show="showDetailModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 my-auto bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 rounded-2xl w-full max-w-2xl p-6 shadow-2xl space-y-4 max-h-[85vh] flex flex-col transform transition-all">
                <div class="border-b border-gray-100 dark:border-slate-800 pb-3 space-y-1">
                    <h4 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="detail.name"></h4>
                    <div class="text-xs text-gray-500 dark:text-gray-400 space-y-0.5">
                        <p x-text="detail.device"></p>
                        <p x-text="detail.created_at"></p>
                        <p>Status: <strong class="text-emerald-600 dark:text-emerald-400" x-text="statusText(detail.status)"></strong></p>
                    </div>
                </div>

                <div class="overflow-y-auto space-y-4 pr-1">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-1">Isi Pesan</p>
                        <div class="bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-700 dark:text-gray-200 whitespace-pre-line break-words [overflow-wrap:anywhere]" x-text="detail.message"></div>
                    </div>

                    <template x-if="detail.attachments && detail.attachments.length > 0">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-1.5">Lampiran File</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <template x-for="(att, idx) in detail.attachments" :key="idx">
                                    <a :href="att.url" target="_blank"
                                        class="flex items-center justify-between gap-2 p-2.5 rounded-xl border border-gray-200 dark:border-slate-800 bg-gray-50 dark:bg-slate-950 hover:border-emerald-500 transition text-xs">
                                        <span class="truncate font-medium text-gray-700 dark:text-gray-200" x-text="att.name"></span>
                                        <span class="text-[11px] text-emerald-600 dark:text-emerald-400 shrink-0" x-text="att.size"></span>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase mb-1.5">Log Pengiriman</p>
                        <div class="border border-gray-100 dark:border-slate-800 rounded-xl overflow-x-auto">
                            <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                                <thead class="bg-gray-50 dark:bg-slate-950 text-gray-500 dark:text-gray-400 uppercase">
                                    <tr>
                                        <th class="py-2 px-3">Penerima</th>
                                        <th class="py-2 px-3">Nomor</th>
                                        <th class="py-2 px-3">Status</th>
                                        <th class="py-2 px-3">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                                    <template x-for="(log, idx) in detail.logs" :key="idx">
                                        <tr>
                                            <td class="py-2 px-3 font-medium" x-text="log.name"></td>
                                            <td class="py-2 px-3 font-mono" x-text="'+' + log.phone"></td>
                                            <td class="py-2 px-3">
                                                <span :class="log.status === 'sent' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                                    class="font-semibold" x-text="log.status === 'sent' ? 'Terkirim' : 'Gagal'"></span>
                                                <p x-show="log.error" class="text-[10px] text-rose-500" x-text="log.error"></p>
                                            </td>
                                            <td class="py-2 px-3 text-gray-400" x-text="log.sent_at"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!detail.logs || detail.logs.length === 0">
                                        <td colspan="4" class="py-6 text-center text-gray-400">
                                            Belum ada log pengiriman tercatat.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t border-gray-100 dark:border-slate-800">
                    <button type="button" @click="showDetailModal = false"
                        class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition active:scale-95 focus:outline-none">
                        Tutup
                    </button>
                </div>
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
                        <h4 class="text-sm font-bold text-gray-800 dark:text-gray-100">Hapus Riwayat Campaign?</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                            Campaign <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="deleteData.name"></span> beserta lampirannya akan dihapus permanen.
                        </p>
                    </div>
                </div>

                <form :action="'/broadcasts/' + deleteData.id" method="POST"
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
</div>
@endsection