@extends('layouts.app')

@section('title', 'Aero')
@section('page_title', 'Buat Broadcast')

@section('content')
<div class="space-y-6">

    @php
        $hasOldInput = session()->hasOldInput();
        $selectedGroupIds = array_map('strval', $hasOldInput ? old('group_ids', []) : $duplicateGroupIds);
        $selectedContactIds = array_map('strval', $hasOldInput ? old('contact_ids', []) : $duplicateContactIds);
        $selectedKeepAttachmentIds = $hasOldInput
            ? old('keep_attachment_ids', [])
            : ($duplicate ? $duplicate->attachments->pluck('id')->all() : []);

        $allGroupIds = $groups->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
        $contactItems = $contacts->map(function ($contact) {
            $localPhone = str_starts_with($contact->phone_number, '62')
                ? '0' . substr($contact->phone_number, 2)
                : $contact->phone_number;

            return [
                'id' => (string) $contact->id,
                'search' => strtolower(($contact->name ?: 'tanpa nama') . ' ' . $contact->phone_number . ' +' . $contact->phone_number . ' ' . $localPhone),
            ];
        })->values()->all();
    @endphp

    <!-- GRID LAYOUT (FORM + PREVIEW) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6"
        x-data="{
      searchContact: '',
      selectedGroupIds: @js($selectedGroupIds),
      selectedContactIds: @js($selectedContactIds),
      allGroupIds: @js($allGroupIds),
      contactItems: @js($contactItems),
      allGroupsSelected() {
          return this.allGroupIds.length > 0 && this.allGroupIds.every(id => this.selectedGroupIds.includes(id));
      },
      toggleAllGroups() {
          if (this.allGroupsSelected()) {
              this.selectedGroupIds = [];
          } else {
              this.selectedGroupIds = [...this.allGroupIds];
          }
      },
      filteredContactIds() {
          const q = this.searchContact.trim().toLowerCase();
          if (!q) return this.contactItems.map(c => c.id);
          return this.contactItems.filter(c => c.search.includes(q)).map(c => c.id);
      },
      allVisibleContactsSelected() {
          const ids = this.filteredContactIds();
          return ids.length > 0 && ids.every(id => this.selectedContactIds.includes(id));
      },
      toggleAllContacts() {
          const ids = this.filteredContactIds();
          if (ids.length === 0) return;
          if (this.allVisibleContactsSelected()) {
              this.selectedContactIds = this.selectedContactIds.filter(id => !ids.includes(id));
          } else {
              this.selectedContactIds = Array.from(new Set([...this.selectedContactIds, ...ids]));
          }
      },
      currentTime: '',
      updateTime() {
          const now = new Date();
          this.currentTime = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
      },
      init() {
          this.updateTime();
          setInterval(() => this.updateTime(), 10000);
      },
      delaySeconds: '{{ old('delay_seconds', $duplicate?->delay_seconds ?? 60) }}',
      message: @js(old('message', $duplicate?->message ?? '')),
      attachments: [],
      lightboxOpen: false,
      lightboxIndex: 0,
      getMedia() {
          return this.attachments.filter(a => a.isImage || a.isVideo);
      },
      openLightbox(index) {
          if (this.getMedia().length === 0) return;
          this.lightboxIndex = index;
          this.lightboxOpen = true;
      },
      nextMedia() {
          const total = this.getMedia().length;
          if (total <= 1) return;
          this.lightboxIndex = (this.lightboxIndex + 1) % total;
      },
      prevMedia() {
          const total = this.getMedia().length;
          if (total <= 1) return;
          this.lightboxIndex = (this.lightboxIndex - 1 + total) % total;
      },

      handleFiles(event) {
          const selected = Array.from(event.target.files);
          selected.forEach(file => {
              const ext = file.name.includes('.') ? file.name.split('.').pop().toUpperCase() : 'FILE';
              const isImage = file.type.startsWith('image/');
              const isVideo = file.type.startsWith('video/');
              const sizeKB = file.size / 1024;
              const sizeLabel = sizeKB >= 1024 ? (sizeKB / 1024).toFixed(1) + ' MB' : Math.round(sizeKB) + ' KB';

              this.attachments.push({
                  file: file,
                  name: file.name,
                  ext: ext.substring(0, 5),
                  sizeLabel: sizeLabel,
                  isImage: isImage,
                  isVideo: isVideo,
                  previewUrl: (isImage || isVideo) ? URL.createObjectURL(file) : null,
              });
          });
          this.syncFileInput();
      },
      removeFile(index) {
          const item = this.attachments[index];
          if (item && item.previewUrl) {
              URL.revokeObjectURL(item.previewUrl);
          }
          this.attachments.splice(index, 1);
          this.syncFileInput();
      },
      clearAllFiles() {
          this.attachments.forEach(item => {
              if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
          });
          this.attachments = [];
          this.syncFileInput();
      },
      syncFileInput() {
          const dt = new DataTransfer();
          this.attachments.forEach(item => dt.items.add(item.file));
          this.$refs.fileInput.files = dt.files;
      }
  }">

        <!-- KOLOM KIRI: FORMULIR INPUT (2 KOLOM) -->
        <form action="{{ route('broadcasts.store') }}" method="POST" enctype="multipart/form-data"
            x-data="{ submitting: false, submitAction: '' }"
            @submit="setTimeout(() => submitting = true, 0)"
            class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-4 sm:p-6">
            @csrf
            <div class="space-y-5">

                <!-- Pesan Error Validasi -->
                @if ($errors->any())
                <div class="bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 px-4 py-3 rounded-xl text-sm space-y-1">
                    <p class="font-semibold">Terjadi kesalahan pada input Anda:</p>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Nama Campaign -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Campaign</label>
                    <input type="text" value="{{ old('name', $duplicate ? $duplicate->name . ' (Ulang)' : '') }}" name="name" required placeholder="Contoh: Promo Diskon Akhir Bulan" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <!-- Pilih Perangkat -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Perangkat Pengirim</label>
                    <select name="device_id" required class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-gray-700 dark:text-gray-100 focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Pilih Nomor</option>
                        @foreach($devices as $device)
                        @php
                            $deviceStatusLabel = match($device->status) {
                                'connected' => 'Terhubung',
                                'scan_required' => 'Perlu Scan',
                                default => 'Terputus',
                            };
                        @endphp
                        <option value="{{ $device->id }}" {{ old('device_id', $duplicate?->device_id) == $device->id ? 'selected' : '' }}>
                            {{ $device->name }} ({{ $device->phone_number ? '+' . $device->phone_number : 'Belum ada nomor' }} - {{ $deviceStatusLabel }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Pilih Target Penerima (Bisa Banyak Grup & Banyak Kontak) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Multi-Pilih Grup -->
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Target Grup</label>
                            @if($groups->count() > 1)
                            <button type="button" @click="toggleAllGroups()"
                                class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 transition focus:outline-none">
                                <span x-text="allGroupsSelected() ? 'Batal Pilih' : 'Pilih Semua'">Pilih Semua</span>
                            </button>
                            @endif
                        </div>
                        <div class="border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 rounded-xl p-3 max-h-48 overflow-y-auto space-y-2">
                            @forelse($groups as $group)
                            <label class="flex items-center justify-between gap-2 text-xs text-gray-700 dark:text-gray-200 cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-900 p-1.5 rounded-lg">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="group_ids[]" value="{{ $group->id }}"
                                        x-model="selectedGroupIds"
                                        {{ in_array((string) $group->id, $selectedGroupIds, true) ? 'checked' : '' }}
                                        class="rounded border-gray-300 dark:border-slate-700 text-emerald-600 focus:ring-0 focus:ring-offset-0 focus:outline-none">
                                    <span class="font-medium">{{ $group->name }}</span>
                                </span>
                                <span class="text-[11px] text-gray-400">{{ $group->contacts_count }} kontak</span>
                            </label>
                            @empty
                            <p class="text-xs text-gray-400 text-center py-2">Belum ada grup.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- Multi-Pilih Kontak Individu + Search -->
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Target Kontak</label>
                            @if($contacts->count() > 1)
                            <button type="button" x-show="filteredContactIds().length > 1" @click="toggleAllContacts()"
                                class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 transition focus:outline-none">
                                <span x-text="allVisibleContactsSelected() ? 'Batal Pilih' : 'Pilih Semua'">Pilih Semua</span>
                            </button>
                            @endif
                        </div>
                        <div class="border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 rounded-xl p-3 space-y-2">
                            <input type="text" x-model="searchContact" placeholder="Cari nama atau nomor..."
                                class="w-full px-3 py-1.5 rounded-lg border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-900 text-xs text-gray-800 dark:text-gray-100 focus:border-emerald-500 focus:ring-emerald-500">
                            <div class="max-h-36 overflow-y-auto space-y-1.5">
                                @forelse($contacts as $contact)
                                @php
                                    $localPhone = str_starts_with($contact->phone_number, '62')
                                        ? '0' . substr($contact->phone_number, 2)
                                        : $contact->phone_number;
                                    $searchableContact = strtolower(($contact->name ?: 'tanpa nama') . ' ' . $contact->phone_number . ' +' . $contact->phone_number . ' ' . $localPhone);
                                @endphp
                                <label x-show="!searchContact.trim() || {{ json_encode($searchableContact) }}.includes(searchContact.trim().toLowerCase())"
                                    class="flex items-center justify-between gap-2 text-xs text-gray-700 dark:text-gray-200 cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-900 p-1.5 rounded-lg">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <input type="checkbox" name="contact_ids[]" value="{{ $contact->id }}"
                                            x-model="selectedContactIds"
                                            {{ in_array((string) $contact->id, $selectedContactIds, true) ? 'checked' : '' }}
                                            class="rounded border-gray-300 dark:border-slate-700 text-emerald-600 focus:ring-0 focus:ring-offset-0 focus:outline-none shrink-0">
                                        @if($contact->name)
                                        <span class="truncate font-medium">{{ $contact->name }}</span>
                                        @else
                                        <span class="truncate italic text-gray-400">Tanpa Nama</span>
                                        @endif
                                    </span>
                                    <span class="text-[10px] font-mono text-gray-400 shrink-0">+{{ $contact->phone_number }}</span>
                                </label>
                                @empty
                                <p class="text-xs text-gray-400 text-center py-2">Belum ada kontak.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Isi Pesan WhatsApp -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Isi Pesan</label>
                        <span class="text-xs text-gray-400">Variabel: <code class="bg-gray-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-emerald-600 dark:text-emerald-400 font-mono">{nama}</code></span>
                    </div>
                    <textarea name="message" required x-model="message" rows="6" placeholder="Ketik pesan..." class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-gray-800 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                </div>

                <!-- Upload Multi-File Apapun -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Lampiran File (Opsional)</label>
                        <span x-show="attachments.length > 0" style="display: none;" class="text-xs text-gray-400">
                            <span x-text="attachments.length"></span> file dipilih
                        </span>
                    </div>

                    @if($duplicate && $duplicate->attachments->isNotEmpty())
                    <div class="mb-3 border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/40 dark:bg-emerald-950/20 rounded-xl p-3 space-y-2">
                        <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">Lampiran dari Campaign Sebelumnya (centang untuk ikut dikirim):</p>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                            @foreach($duplicate->attachments as $oldAtt)
                            <label class="flex items-center justify-between gap-2 text-xs text-gray-700 dark:text-gray-200 bg-white dark:bg-slate-900 px-3 py-2 rounded-lg border border-gray-200 dark:border-slate-800 cursor-pointer">
                                <span class="flex items-center gap-2 min-w-0">
                                    <input type="checkbox" name="keep_attachment_ids[]" value="{{ $oldAtt->id }}"
                                           {{ in_array($oldAtt->id, $selectedKeepAttachmentIds) ? 'checked' : '' }}
                                           class="rounded border-gray-300 dark:border-slate-700 text-emerald-600 focus:ring-0 focus:ring-offset-0 focus:outline-none shrink-0">
                                    <span class="truncate font-medium">{{ $oldAtt->file_name }}</span>
                                </span>
                                <a href="{{ asset('storage/' . $oldAtt->file_path) }}" target="_blank" class="text-[11px] text-emerald-600 dark:text-emerald-400 shrink-0">
                                    Lihat
                                </a>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Input Multi-File Tersembunyi (Semua Format) -->
                    <input type="file" name="attachments[]" x-ref="fileInput" @change="handleFiles($event)" multiple class="hidden">

                    <!-- Area Klik Tambah File -->
                    <div @click="$refs.fileInput.click()"
                        class="border-2 border-dashed border-gray-200 dark:border-slate-700 hover:border-emerald-500 dark:hover:border-emerald-500 dark:bg-slate-950/50 rounded-xl p-4 text-center cursor-pointer transition">
                        <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                        <p class="text-xs text-gray-600 dark:text-gray-300" x-text="attachments.length > 0 ? 'Klik untuk menambah file lain' : 'Klik untuk memilih file'"></p>
                        <p class="text-[10px] text-gray-400 mt-1">Mendukung semua jenis file: Gambar, Video, Audio, Dokumen, ZIP, dll (Maks. 10 file, 20MB/file)</p>
                    </div>

                    <!-- Daftar Preview File yang Dipilih -->
                    <div x-show="attachments.length > 0" style="display: none;" class="mt-3 space-y-2 max-h-52 overflow-y-auto pr-1">
                        <template x-for="(item, index) in attachments" :key="index">
                            <div class="border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-950 rounded-xl p-2.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <!-- Thumbnail Gambar -->
                                    <template x-if="item.isImage && item.previewUrl">
                                        <img :src="item.previewUrl" alt="Preview" class="w-11 h-11 rounded-lg object-cover border border-gray-200 dark:border-slate-700 shrink-0">
                                    </template>
                                    <!-- Badge Video / Dokumen / File Lain -->
                                    <template x-if="!item.isImage">
                                        <div class="w-11 h-11 rounded-lg bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-[10px] shrink-0" x-text="item.ext"></div>
                                    </template>

                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate" x-text="item.name"></p>
                                        <p class="text-[10px] text-gray-400" x-text="item.sizeLabel"></p>
                                    </div>
                                </div>

                                <button type="button" @click="removeFile(index)" class="text-xs text-rose-500 hover:text-rose-600 font-semibold px-2 py-1 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/50 transition shrink-0">
                                    Hapus
                                </button>
                            </div>
                        </template>

                        <div class="flex justify-end">
                            <button type="button" @click="clearAllFiles()" class="text-[11px] text-gray-400 hover:text-rose-500 transition">
                                Hapus semua lampiran
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Jeda Pengiriman (Anti-Ban) -->
                <div :class="Number(delaySeconds) >= 60
                        ? 'bg-emerald-50/50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-900/50'
                        : (Number(delaySeconds) >= 20
                            ? 'bg-amber-50/50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-900/50'
                            : 'bg-rose-50/50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-900/50')"
                    class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors duration-200">
                    <div>
                        <h5 class="text-xs font-bold text-gray-800 dark:text-gray-200">Jeda Antar Pesan</h5>
                        <p class="text-[11px] font-medium transition-colors duration-200"
                            :class="Number(delaySeconds) >= 60
                               ? 'text-emerald-700 dark:text-emerald-400'
                               : (Number(delaySeconds) >= 20
                                   ? 'text-amber-700 dark:text-amber-400'
                                   : 'text-rose-700 dark:text-rose-400')"
                            x-text="Number(delaySeconds) >= 60
                               ? 'Aman dari deteksi spam oleh sistem WhatsApp.'
                               : (Number(delaySeconds) >= 20
                                   ? 'Kecepatan sedang, gunakan untuk kontak terbatas.'
                                   : 'Berisiko tinggi terdeteksi spam oleh sistem WhatsApp.')">
                        </p>
                    </div>

                    <select name="delay_seconds" x-model="delaySeconds"
                        :class="Number(delaySeconds) >= 60
                                ? 'border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 focus:border-emerald-500 focus:ring-emerald-500'
                                : (Number(delaySeconds) >= 20
                                    ? 'border-amber-300 dark:border-amber-700 text-amber-700 dark:text-amber-300 focus:border-amber-500 focus:ring-amber-500'
                                    : 'border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 focus:border-rose-500 focus:ring-rose-500')"
                        class="pl-3 pr-9 py-1.5 rounded-lg border text-xs font-semibold bg-white dark:bg-slate-900 transition-colors duration-200">
                        <!-- Zona Hijau (1 Menit - 10 Menit) -->
                        <option value="600" class="text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-900">10 Menit</option>
                        <option value="480" class="text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-900">8 Menit</option>
                        <option value="300" class="text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-900">5 Menit</option>
                        <option value="180" class="text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-900">3 Menit</option>
                        <option value="60" class="text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-900">1 Menit</option>

                        <!-- Zona Kuning (20 Detik - 30 Detik) -->
                        <option value="30" class="text-amber-700 dark:text-amber-300 bg-white dark:bg-slate-900">30 Detik</option>
                        <option value="25" class="text-amber-700 dark:text-amber-300 bg-white dark:bg-slate-900">25 Detik</option>
                        <option value="20" class="text-amber-700 dark:text-amber-300 bg-white dark:bg-slate-900">20 Detik</option>

                        <!-- Zona Merah (1 Detik - 15 Detik) -->
                        <option value="15" class="text-rose-700 dark:text-rose-300 bg-white dark:bg-slate-900">15 Detik</option>
                        <option value="10" class="text-rose-700 dark:text-rose-300 bg-white dark:bg-slate-900">10 Detik</option>
                        <option value="5" class="text-rose-700 dark:text-rose-300 bg-white dark:bg-slate-900">5 Detik</option>
                        <option value="3" class="text-rose-700 dark:text-rose-300 bg-white dark:bg-slate-900">3 Detik</option>
                        <option value="1" class="text-rose-700 dark:text-rose-300 bg-white dark:bg-slate-900">1 Detik</option>
                    </select>
                </div>

                <!-- Button Submit -->
                <div class="pt-2 flex justify-end gap-3">
                    <button type="submit" name="action" value="draft" @click="submitAction = 'draft'" :disabled="submitting"
                        class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-sm font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 disabled:opacity-60 transition active:scale-95">
                        <span x-text="submitting && submitAction === 'draft' ? 'Menyimpan...' : 'Simpan Draft'"></span>
                    </button>
                    <button type="submit" name="action" value="send" @click="submitAction = 'send'" :disabled="submitting"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold shadow-sm transition active:scale-95 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <span x-text="submitting && submitAction === 'send' ? 'Mengirim...' : 'Kirim'"></span>
                    </button>
                </div>
            </div>
        </form>

        <!-- Pratinjau -->
        <div class="space-y-4 lg:sticky lg:top-24 self-start">
            <h4 class="text-sm font-bold text-gray-700 dark:text-gray-300">Pratinjau</h4>

            <!-- Mockup HP / Balon Chat -->
            <div class="bg-slate-900 rounded-3xl p-3 sm:p-4 shadow-xl border-4 border-slate-800">
                <!-- Header HP Mockup -->
                <div class="bg-emerald-800 text-white px-4 py-3 rounded-t-2xl flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-xs">
                        WA
                    </div>
                    <div>
                        <h5 class="text-xs font-bold leading-tight">Pratinjau Penerima</h5>
                        <span class="text-[10px] text-emerald-200">Online</span>
                    </div>
                </div>

                <!-- Area Body Chat (Tinggi Tetap + Bisa di-Scroll) -->
                <div class="bg-[#0b141a] p-3 sm:p-4 rounded-b-2xl h-[360px] lg:h-[520px] overflow-y-auto">
                    <div class="min-h-full flex flex-col justify-end space-y-2">

                        <!-- 1. Album Media Foto & Video (Grid 2 Kolom seperti WA) -->
                        <template x-if="getMedia().length > 0">
                            <div class="bg-[#005c4b] text-white p-1.5 rounded-2xl rounded-tr-none text-xs self-end shadow-md space-y-1"
                                :class="getMedia().length === 1 ? 'max-w-[85%]' : 'w-[75%] max-w-[240px]'">
                                <div class="grid gap-1"
                                    :class="getMedia().length === 1 ? 'grid-cols-1' : 'grid-cols-2'">
                                    <template x-for="(media, idx) in getMedia().slice(0, 4)" :key="'media-' + idx">
                                        <div @click="openLightbox(idx)"
                                            class="relative overflow-hidden rounded-lg cursor-pointer group bg-black">

                                            <!-- Jika Foto -->
                                            <template x-if="media.isImage">
                                                <img :src="media.previewUrl" alt="Preview WA"
                                                    :class="getMedia().length === 1 ? 'w-full h-auto max-h-64 object-contain bg-black/20' : 'w-full aspect-square object-cover'"
                                                    class="transition duration-200 group-hover:brightness-90">
                                            </template>

                                            <!-- Jika Video (Tampil Thumbnail + Ikon Play) -->
                                            <template x-if="media.isVideo">
                                                <div class="relative w-full h-full">
                                                    <video :src="media.previewUrl" muted playsinline preload="metadata"
                                                        :class="getMedia().length === 1 ? 'w-full h-auto max-h-64 object-contain bg-black' : 'w-full aspect-square object-cover bg-black'"
                                                        class="transition duration-200 group-hover:brightness-75"></video>

                                                    <!-- Ikon Play di Tengah -->
                                                    <div x-show="!(idx === 3 && getMedia().length > 4)"
                                                        class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                                        <div class="w-10 h-10 rounded-full bg-black/60 border border-white/30 flex items-center justify-center text-white shadow-lg">
                                                            <svg class="w-5 h-5 translate-x-0.5" fill="currentColor" viewBox="0 0 24 24">
                                                                <path d="M8 5v14l11-7z" />
                                                            </svg>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            <!-- Overlay +N jika total foto & video lebih dari 4 -->
                                            <div x-show="idx === 3 && getMedia().length > 4"
                                                class="absolute inset-0 bg-black/60 flex items-center justify-center text-white font-bold text-base"
                                                x-text="'+' + (getMedia().length - 4)">
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex items-center justify-end gap-1 text-[9px] text-emerald-200 px-1">
                                    <span x-text="currentTime"></span>
                                    <svg class="w-3 h-3 text-sky-400" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M18 7l-1.41-1.41-6.34 6.34 1.41 1.41L18 7zm4.24-1.41L11.66 16.17l-3.54-3.54-1.41 1.41 4.95 4.95L23.66 7l-1.42-1.41zM.41 14.05l4.95 4.95 1.41-1.41-4.95-4.95L.41 14.05z" />
                                    </svg>
                                </div>
                            </div>
                        </template>

                        <!-- 2. Dokumen / File Lainnya -->
                        <template x-for="(item, index) in attachments.filter(a => !a.isImage && !a.isVideo)" :key="'doc-' + index">
                            <div class="bg-[#005c4b] text-white p-2 rounded-2xl rounded-tr-none text-xs max-w-[85%] self-end shadow-md space-y-1">
                                <div class="bg-black/20 rounded-lg p-2 flex items-center gap-2.5">
                                    <span class="bg-white/20 text-white px-2 py-1 rounded font-bold text-[10px] shrink-0" x-text="item.ext"></span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-medium truncate" x-text="item.name"></p>
                                        <p class="text-[9px] text-emerald-200" x-text="item.sizeLabel"></p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-1 text-[9px] text-emerald-200">
                                    <span x-text="currentTime"></span>
                                    <svg class="w-3 h-3 text-sky-400" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M18 7l-1.41-1.41-6.34 6.34 1.41 1.41L18 7zm4.24-1.41L11.66 16.17l-3.54-3.54-1.41 1.41 4.95 4.95L23.66 7l-1.42-1.41zM.41 14.05l4.95 4.95 1.41-1.41-4.95-4.95L.41 14.05z" />
                                    </svg>
                                </div>
                            </div>
                        </template>

                        <!-- 3. Balon Chat Teks WhatsApp -->
                        <div class="bg-[#005c4b] text-white p-2.5 rounded-2xl rounded-tr-none text-xs space-y-1.5 max-w-[85%] self-end shadow-md">
                            <p class="leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere] px-0.5"
                                x-text="message.replaceAll('{nama}', 'Budi Santoso') || 'Ketik pesan di formulir samping...'"></p>
                            <div class="flex items-center justify-end gap-1 text-[9px] text-emerald-200">
                                <span x-text="currentTime"></span>
                                <svg class="w-3 h-3 text-sky-400" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M18 7l-1.41-1.41-6.34 6.34 1.41 1.41L18 7zm4.24-1.41L11.66 16.17l-3.54-3.54-1.41 1.41 4.95 4.95L23.66 7l-1.42-1.41zM.41 14.05l4.95 4.95 1.41-1.41-4.95-4.95L.41 14.05z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- POP-UP LIGHTBOX PREVIEW FOTO & VIDEO PENUH -->
        <div x-show="lightboxOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @keydown.escape.window="lightboxOpen = false"
            @keydown.arrow-right.window="lightboxOpen && nextMedia()"
            @keydown.arrow-left.window="lightboxOpen && prevMedia()"
            @click.self="lightboxOpen = false"
            style="display: none;"
            class="fixed inset-0 z-50 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4">

            <!-- Tombol Tutup (X) -->
            <button type="button" @click="lightboxOpen = false"
                class="absolute top-4 right-4 text-white/80 hover:text-white bg-white/10 hover:bg-white/20 p-2 rounded-full transition"
                title="Tutup (Esc)">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Tombol Sebelumnya -->
            <button type="button" x-show="getMedia().length > 1" @click="prevMedia()"
                class="absolute left-3 sm:left-6 text-white/80 hover:text-white bg-white/10 hover:bg-white/20 p-2.5 rounded-full transition"
                title="Media Sebelumnya">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <!-- Konten Foto / Video Penuh -->
            <div class="max-w-4xl w-full flex flex-col items-center gap-3 pointer-events-none">
                <template x-if="lightboxOpen && getMedia()[lightboxIndex] && getMedia()[lightboxIndex].isImage">
                    <img :src="getMedia()[lightboxIndex].previewUrl"
                        :alt="getMedia()[lightboxIndex].name"
                        class="max-h-[80vh] max-w-full rounded-xl object-contain shadow-2xl pointer-events-auto">
                </template>

                <template x-if="lightboxOpen && getMedia()[lightboxIndex] && getMedia()[lightboxIndex].isVideo">
                    <video :src="getMedia()[lightboxIndex].previewUrl"
                        controls autoplay
                        class="max-h-[80vh] max-w-full rounded-xl bg-black shadow-2xl pointer-events-auto"></video>
                </template>

                <template x-if="lightboxOpen && getMedia()[lightboxIndex]">
                    <div class="bg-slate-900/80 text-white px-4 py-1.5 rounded-full text-xs flex items-center gap-3 pointer-events-auto">
                        <span class="truncate max-w-[220px] sm:max-w-md font-medium" x-text="getMedia()[lightboxIndex].name"></span>
                        <span class="text-slate-400" x-text="getMedia()[lightboxIndex].sizeLabel"></span>
                        <span x-show="getMedia().length > 1" class="text-emerald-400 font-semibold"
                            x-text="(lightboxIndex + 1) + ' / ' + getMedia().length"></span>
                    </div>
                </template>
            </div>

            <!-- Tombol Berikutnya -->
            <button type="button" x-show="getMedia().length > 1" @click="nextMedia()"
                class="absolute right-3 sm:right-6 text-white/80 hover:text-white bg-white/10 hover:bg-white/20 p-2.5 rounded-full transition"
                title="Media Berikutnya">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>
    </div>
</div>
@endsection