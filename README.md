# Aero

Aplikasi web broadcast WhatsApp berbasis Laravel dan WAHA (WhatsApp HTTP API) dengan isolasi data multi-user, kontrol akses berbasis role, dan dukungan PWA untuk desktop maupun perangkat mobile.

## Fitur Utama

- **Manajemen Perangkat**: Tambah dan kelola perangkat WhatsApp, pindai QR Code langsung dengan auto-refresh dan auto-close saat terhubung, serta dukungan single-session maupun multi-session (`GOWS`).
- **Kontak & Grup**: Pengelompokan kontak per grup, impor CSV massal (dengan atau tanpa kolom nama), normalisasi nomor otomatis ke format `628...`, deteksi duplikat, dan verifikasi nomor WhatsApp aktif.
- **Broadcast Terjadwal**: Multi-target grup dan kontak sekaligus, personalisasi pesan, dukungan hingga 10 lampiran (gambar dan dokumen), pengaturan jeda antar pesan (`1-3600` detik), Draft/Duplikat campaign, serta progress dan log pengiriman secara langsung.
- **Keamanan & Multi-User (RBAC)**: Isolasi data per akun (`user_id`), middleware status akun aktif, serta pengelolaan akun berjenjang (`User`, `Admin`, `Developer`) termasuk fitur reset kata sandi.
- **Desktop & Mobile PWA**: Antarmuka responsif berbasis Tailwind CSS dan Alpine.js yang dapat dipasang langsung sebagai Progressive Web App.

## Kebutuhan Sistem

- PHP `^8.3`
- Composer
- Node.js & npm
- Docker Desktop / Docker Engine (untuk container WAHA)

## Menjalankan di Lingkungan Lokal

1. Instal dependensi dan siapkan database:
   ```bash
   composer run setup
   ```
2. Jalankan layanan WhatsApp gateway (WAHA):
   ```bash
   docker compose -f docker-compose.waha.yml up -d
   ```
3. Jalankan server aplikasi, queue worker, dan Vite:
   ```bash
   composer run dev
   ```

## Pengujian

```bash
php artisan test
```

## Hak Cipta

Copyright (c) 2026 ell (`ifisayy@gmail.com`). Seluruh hak cipta dilindungi undang-undang.
