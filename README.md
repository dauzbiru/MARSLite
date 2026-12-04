# MARSLite

**MARSLite** adalah aplikasi cadangan (*backup form server*) untuk **MARS** yang hanya memuat modul pengisian lapangan:
- Login petugas (menggunakan akun dari server utama MARS)
- **Monitoring**, **Pra-Monitoring**, dan **Re-Monitoring** (pilih gerai → check-in → assessment per kategori → temuan & foto → TTD & submit)
- **Sync Center** (`/sync` & `php artisan mars:sync`) untuk menarik master data dan mengirim laporan ke server utama MARS tanpa duplikasi (`sync_uuid`).

## Instalasi di Server Cadangan

1. Clone repository ini lalu install dependency:
   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```
2. Atur koneksi database dan server utama di `.env`:
   ```env
   DB_DATABASE=mars_lite
   MARS_PRIMARY_URL=https://domain-mars-utama.com
   MARS_SYNC_TOKEN=token-rahasia-yang-sama-dengan-mars-utama
   ```
   *(Pastikan `MARS_SYNC_TOKEN` di `.env` server utama `MARS` sudah diisi dengan nilai yang sama.)*
3. Jalankan migrasi dan symlink storage:
   ```bash
   php artisan migrate --force
   php artisan storage:link
   ```
4. Tarik master data pertama kali dari server utama:
   ```bash
   php artisan mars:sync --pull
   ```

## Penggunaan Saat Server Utama Mati / Kembali Hidup

1. Petugas login di **MARSLite** menggunakan username & password MARS biasa, lalu mengisi Monitoring / Pra-Monitoring / Re-Monitoring seperti biasa.
2. Setelah server utama **MARS** kembali hidup, buka menu **Sync Center** (`/sync`) dan klik **Kirim ke Server Utama**, atau jalankan via CLI/cron:
   ```bash
   php artisan mars:sync --push
   ```
