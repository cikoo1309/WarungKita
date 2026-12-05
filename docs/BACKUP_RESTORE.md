# DapurKita — Backup dan Restore

Backup wajib disimpan terpisah dari database utama dan memiliki akses terbatas. Jangan menyebut backup berhasil sebelum file dibuat dan proses restore diuji.

## Prinsip

- Backup harus konsisten. Hentikan penulisan sementara atau gunakan mekanisme backup database yang aman.
- Simpan minimal satu salinan di lokasi berbeda dari server aplikasi.
- Enkripsi backup jika berisi data pelanggan atau kredensial.
- Batasi akses ke folder backup.
- Uji restore secara berkala ke database sementara, bukan ke database produksi.
- Jangan commit file backup ke repository.

## SQLite (pengembangan)

Database lokal: `database/database.sqlite`.

Buat folder backup dan file konsisten menggunakan `VACUUM INTO`:

```bash
mkdir -p backups
php artisan down --retry=30
php -r '$db = new PDO("sqlite:database/database.sqlite"); $target = "backups/dapur-".date("Ymd-His").".sqlite"; $db->exec("VACUUM INTO ".$db->quote($target)); echo $target, PHP_EOL;'
php artisan up
```

Verifikasi integritas:

```bash
php -r '$db = new PDO("sqlite:backups/dapur-YYYYmmdd-His.sqlite"); echo $db->query("PRAGMA integrity_check")->fetchColumn(), PHP_EOL;'
```

Hasil yang diharapkan: `ok`.

Verifikasi lokal 2026-12-05: `VACUUM INTO` menghasilkan file backup SQLite, `PRAGMA integrity_check` pada backup dan salinan restore sama-sama `ok`. Ini hanya membuktikan prosedur SQLite lokal, bukan backup MySQL produksi.

Restore ke database sementara, bukan langsung ke database aktif:

```bash
cp backups/dapur-YYYYmmdd-His.sqlite /tmp/dapur-restore.sqlite
php -r '$db = new PDO("sqlite:/tmp/dapur-restore.sqlite"); echo $db->query("PRAGMA integrity_check")->fetchColumn(), PHP_EOL;'
```

Setelah yakin, hentikan aplikasi, simpan database lama sebagai arsip, lalu ganti file database. Jalankan `php artisan migrate:status` dan smoke test login/dashboard. Jangan menimpa database aktif tanpa backup tambahan.

## MySQL (produksi, belum diuji di lingkungan ini)

Contoh backup logis:

```bash
mysqldump \
  --single-transaction \
  --quick \
  --routines \
  --triggers \
  --default-character-set=utf8mb4 \
  -h "$DB_HOST" -u "$DB_USERNAME" -p "$DB_DATABASE" \
  | gzip > "backups/dapurkita-$(date +%Y%m%d-%H%M%S).sql.gz"
```

Restore harus diuji ke database sementara:

```bash
createdb_test() { mysql -h "$DB_HOST" -u "$DB_USERNAME" -p -e "CREATE DATABASE dapurkita_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"; }
createdb_test
gunzip -c backups/dapurkita-YYYYmmdd-HHMMSS.sql.gz | mysql -h "$DB_HOST" -u "$DB_USERNAME" -p dapurkita_restore_test
php artisan migrate:status
```

Sesuaikan host, user, dan nama database dengan lingkungan target. Jangan menjalankan restore ke database produksi aktif.

## Retensi dan pengujian

- Simpan backup harian minimal 7–14 hari, lalu sesuaikan kebutuhan warung.
- Simpan salinan mingguan lebih lama jika diperlukan.
- Catat tanggal backup, ukuran file, lokasi, dan hasil verifikasi.
- Lakukan restore test minimal sebelum rilis besar dan secara berkala.
- Jika restore gagal, jangan menghapus backup lama.
