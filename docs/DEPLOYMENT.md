# DapurKita — Panduan Deployment

Dokumen ini adalah panduan operasional. Deployment produksi belum dieksekusi dalam pengembangan lokal, dan MySQL belum diverifikasi sesuai Q-009. Jangan mengklaim produksi sudah siap sebelum checklist di bawah dijalankan pada lingkungan target.

## Prasyarat

- PHP 8.3/8.4 dengan ekstensi `bcmath`, `pdo`, `mbstring`, `openssl`, `fileinfo`, dan `tokenizer`.
- Composer 2.
- Node.js dan NPM untuk build aset.
- Database produksi MySQL/MariaDB sesuai D-027.
- Web server dengan document root ke folder `public/`.
- HTTPS dengan sertifikat valid.

## Konfigurasi produksi

Salin `.env.example` menjadi `.env` di server, lalu sesuaikan. Jangan commit `.env` atau kredensial.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://warung.example.com
APP_TIMEZONE=UTC

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dapurkita
DB_USERNAME=dapurkita
DB_PASSWORD=isi-di-secret-store

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_ENCRYPT=true

CACHE_STORE=database
LOG_CHANNEL=stack
LOG_LEVEL=warning
```

Catatan:

- `APP_TIMEZONE` tetap `UTC` untuk penyimpanan. Zona waktu bisnis diatur melalui `DAPURKITA_BUSINESS_TIMEZONE=Asia/Jakarta`.
- `SESSION_ENCRYPT=true` akan membuat sesi lama tidak berlaku. Aktifkan saat maintenance window.
- Gunakan secret store platform atau file `.env` dengan permission terbatas. Jangan menyimpan password production di repository.
- Feature flag tetap eksplisit. `DAPURKITA_FEATURE_CASH_SESSIONS` default `false`; aktifkan hanya setelah kebijakan kas disetujui.

## Langkah deploy

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan app:admin:create
```

Saat merilis versi baru:

```bash
php artisan down --retry=60
# deploy kode dan dependensi
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

Jangan menjalankan `migrate:fresh`, menghapus database, atau rollback migration destruktif tanpa backup dan persetujuan eksplisit.

## Permission

Pastikan proses web dapat menulis ke:

- `storage/`
- `storage/framework/cache`
- `storage/framework/sessions`
- `storage/framework/views`
- `storage/logs`
- `bootstrap/cache`

Jangan memberi permission tulis pada seluruh repository.

## Web server dan HTTPS

- Arahkan document root ke `public/`, bukan root project.
- Tolak akses ke `.env`, `.git`, `storage/logs`, dan file sensitif lain.
- Paksa HTTPS dan redirect HTTP ke HTTPS.
- Tambahkan HSTS di web server setelah HTTPS stabil. Aplikasi juga mengirim HSTS untuk request HTTPS.
- Gunakan PHP-FPM dan nonaktifkan `display_errors` di produksi.
- Route health check tersedia di `/up`.

Contoh ringkas Nginx:

```nginx
server {
    listen 443 ssl http2;
    server_name warung.example.com;
    root /var/www/dapurkita/public;
    index index.php;

    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## Verifikasi MySQL

MySQL belum diuji pada lingkungan pengembangan ini. Saat instance staging tersedia:

1. Backup database staging.
2. Jalankan `php artisan migrate --force` pada database kosong.
3. Jalankan seluruh test yang kompatibel dengan MySQL atau ulangi skenario kritis secara manual.
4. Verifikasi foreign key, unique constraint, transaksi, dan row lock pada checkout, pembelian, produksi, dan sesi kas.
5. Catat hasil dan versi MySQL/MariaDB di laporan rilis.

Jangan memakai SQLite sebagai bukti bahwa perilaku locking MySQL aman.

## PWA dan offline

PWA/offline tidak termasuk MVP saat ini (Q-011). Jangan menyatakan aplikasi mendukung instalasi atau transaksi offline sebelum manifest, service worker, dan pengujian offline benar-benar dibuat.

## Checklist sebelum go-live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] HTTPS aktif dan redirect HTTP berfungsi.
- [ ] Kredensial database dari secret store.
- [ ] `php artisan migrate --force` berhasil di MySQL staging/produksi.
- [ ] Admin pertama dibuat melalui `php artisan app:admin:create`.
- [ ] `npm run build` berhasil dan aset termuat.
- [ ] `php artisan test --compact` lulus pada kode rilis.
- [ ] `composer audit` tidak menemukan advisory kritis.
- [ ] Backup pertama dibuat dan restore diuji.
- [ ] Log dan monitoring dasar aktif.
- [ ] Feature flag sesuai kebijakan warung.
- [ ] Pengguna diberi panduan `docs/USER_GUIDE.md`.
