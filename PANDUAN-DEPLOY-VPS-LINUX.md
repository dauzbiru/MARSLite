# Panduan Deploy MARSLite di VPS Linux (Berdampingan dengan Python)

Panduan ini menuntun instalasi **MARSLite** di VPS Linux (Ubuntu 22.04/24.04 atau Debian 12) yang sudah dipakai aplikasi Python, tanpa mengganggu service Python yang sedang berjalan.

MARSLite sangat ringan:
- **Backend:** PHP 8.3 + Laravel 13 (tidak butuh Excel/Word COM atau Node.js)
- **Database:** SQLite (1 file lokal, tidak perlu install MySQL)
- **Web Server:** Nginx + PHP-FPM (bisa jalan berdampingan dengan Gunicorn/Uvicorn/FastAPI/Flask)
- **Sinkronisasi:** Terhubung ke server utama `https://hellomars.my.id` lewat `/api/sync/*`

---

## 1. Install PHP 8.3, Composer, dan Nginx

Jalankan di terminal SSH VPS (sebagai `root` atau dengan `sudo`):

### Ubuntu 22.04 / 24.04
```bash
sudo apt update
sudo apt install -y software-properties-common curl unzip git nginx
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-sqlite3 php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
```

### Debian 12 (jika pakai Debian)
```bash
sudo apt update
sudo apt install -y lsb-release ca-certificates apt-transport-https curl unzip git nginx
curl -sSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
sudo dpkg -i /tmp/debsuryorg-archive-keyring.deb
echo "deb [signed-by=/usr/share/keyrings/deb.sury.org-php.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" | sudo tee /etc/apt/sources.list.d/php.list
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-sqlite3 php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
```

### Install Composer
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer --version
php -v
```

### Naikkan batas upload PHP (untuk foto temuan & tanda tangan)
```bash
sudo sed -i 's/upload_max_filesize = .*/upload_max_filesize = 25M/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/post_max_size = .*/post_max_size = 30M/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/memory_limit = .*/memory_limit = 256M/' /etc/php/8.3/fpm/php.ini
sudo systemctl restart php8.3-fpm
```

---

## 2. Clone Repository & Install Dependensi

```bash
sudo mkdir -p /var/www/marslite
sudo chown -R $USER:$USER /var/www/marslite

git clone https://github.com/dauzbiru/MARSLite.git /var/www/marslite
cd /var/www/marslite

composer install --no-dev --optimize-autoloader
```

---

## 3. Konfigurasi `.env` dan Database SQLite

1. Salin template `.env`:
```bash
cd /var/www/marslite
cp .env.example .env
nano .env
```

2. Sesuaikan isinya menjadi seperti berikut:
```env
APP_NAME="MARSLite"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://lite.hellomars.my.id

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=info
LOG_DAILY_DAYS=14

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/marslite/database/database.sqlite

SESSION_DRIVER=file
SESSION_LIFETIME=240
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file

# Koneksi ke Server Utama MARS
MARS_PRIMARY_URL=https://hellomars.my.id
MARS_SYNC_TOKEN=ISI_DENGAN_MARS_SYNC_TOKEN_DARI_MARS_UTAMA
MARS_SYNC_TIMEOUT=60
```

> **Catatan:** Jika belum pakai HTTPS (masih HTTP/IP), set sementara `SESSION_SECURE_COOKIE=false`. Setelah HTTPS aktif, ubah kembali ke `true`.

3. Buat file SQLite, generate `APP_KEY`, jalankan migrasi, dan buat storage link:
```bash
cd /var/www/marslite
touch database/database.sqlite
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. Atur hak akses folder agar `www-data` (PHP-FPM & Nginx) bisa menulis ke SQLite dan `storage/`:
```bash
sudo chown -R www-data:www-data /var/www/marslite/storage /var/www/marslite/bootstrap/cache /var/www/marslite/database
sudo chmod -R 775 /var/www/marslite/storage /var/www/marslite/bootstrap/cache /var/www/marslite/database
```

---

## 4. Tarik Data Master Pertama Kali (Wajib Sebelum Login)

Karena database SQLite baru masih kosong (tabel `users` belum ada isinya), tarik data master (user, gerai, formulir, dan daftar periode yang sudah terisi) dari `https://hellomars.my.id` langsung dari terminal:

```bash
cd /var/www/marslite
sudo -u www-data php -r "
require 'vendor/autoload.php';
\$app = require 'bootstrap/app.php';
\$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
print_r(app(App\Services\Sync\PrimarySyncClient::class)->pullMaster());
"
```

Jika berhasil, akan muncul ringkasan jumlah data (`users`, `gerais`, `categories`, `items`, `criteria`, `existing_monitoring_periods`, dll.).

---

## 5. Konfigurasi Nginx (Aman Berdampingan dengan Python)

Buat file server block baru khusus `lite.hellomars.my.id` (tidak mengubah config Nginx aplikasi Python yang sudah ada):

```bash
sudo nano /etc/nginx/sites-available/marslite
```

Isi dengan:
```nginx
server {
    listen 80;
    server_name lite.hellomars.my.id;

    root /var/www/marslite/public;
    index index.php;

    client_max_body_size 30M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan config dan reload Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/marslite /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

> **Catatan:** Jika VPS kamu memakai **Caddy** atau reverse proxy lain di port 80/443 untuk Python, ganti `listen 80;` di atas menjadi `listen 127.0.0.1:8085;` lalu proxy `lite.hellomars.my.id` ke `http://127.0.0.1:8085`.

---

## 6. Aktifkan Domain & HTTPS (`https://lite.hellomars.my.id`)

Pilih salah satu sesuai cara kamu menghubungkan domain di Cloudflare:

### Opsi A — DNS A Record langsung ke IP VPS + SSL Certbot (Disarankan untuk VPS Publik)
1. Di dashboard Cloudflare DNS, ubah record `lite.hellomars.my.id` menjadi **A Record** mengarah ke **IP publik VPS Python** kamu.
2. Pasang SSL gratis dengan Certbot:
```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d lite.hellomars.my.id
```
3. Pastikan SSL mode di Cloudflare (jika proxy oranye aktif) diset ke **Full (Strict)**.

### Opsi B — Pakai Cloudflare Tunnel (Jika VPS tidak membuka port 80/443)
1. Install `cloudflared` di VPS:
```bash
curl -L --output cloudflared.deb https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb
sudo dpkg -i cloudflared.deb
```
2. Login dan buat/pakai tunnel untuk `lite.hellomars.my.id` mengarah ke `http://127.0.0.1:80` (dengan header `Host: lite.hellomars.my.id`), lalu jalankan sebagai service `systemd`.

---

## 7. Pengaturan Awal di Browser

1. Buka `https://lite.hellomars.my.id/login` dan login memakai akun **Admin** (sama dengan akun MARS utama).
2. Buka menu **Pengaturan → API Key** (`/settings`), lalu isi:
   - **TomTom API Key** (untuk peta & alamat saat check-in)
   - **ProxyCheck API Key** (untuk deteksi VPN/proxy)
3. Buka menu **Riwayat & Sync** (`/sync`) → klik **Cek Koneksi** untuk memastikan komunikasi ke `https://hellomars.my.id` hijau (`OK`).

---

## 8. Cara Update MARSLite di Masa Depan

Setiap kali ada pembaruan kode di GitHub:
```bash
cd /var/www/marslite
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache database
```

---

## 9. Troubleshooting Cepat

| Gejala | Penyebab | Solusi |
|---|---|---|
| `attempt to write a readonly database` | Permission folder `database/` belum milik `www-data` | Jalankan `sudo chown -R www-data:www-data /var/www/marslite/database && sudo chmod -R 775 /var/www/marslite/database` |
| Login terus kembali ke halaman login | `SESSION_SECURE_COOKIE=true` padahal masih akses via HTTP | Set `SESSION_SECURE_COOKIE=false` di `.env` lalu `php artisan config:cache` |
| Upload foto gagal `413 Request Entity Too Large` | Limit Nginx terlalu kecil | Pastikan `client_max_body_size 30M;` ada di config Nginx lalu `sudo systemctl reload nginx` |
| Gagal Pull Master / `401 Unauthorized` | `MARS_SYNC_TOKEN` tidak cocok atau server utama sedang offline | Pastikan `https://hellomars.my.id` aktif dan `MARS_SYNC_TOKEN` sama persis dengan `.env` MARS utama |
