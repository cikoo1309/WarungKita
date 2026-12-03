# DapurKita

Aplikasi web mobile-first untuk mengelola warung makanan keluarga: data master produk, inventaris bahan, pengguna, akses admin/kasir, pengaturan warung, dan jejak aktivitas.

## Status

Phase 1 — Foundation sudah tersedia:

- Login/logout berbasis session Laravel, rate limit login, dan penolakan akun nonaktif.
- Role `admin` dan `cashier` dengan middleware serta policy di sisi server.
- Pengelolaan pengguna tanpa penghapusan akun: tambah, edit identitas/role, aktif/nonaktif.
- Proteksi admin terakhir dan larangan menonaktifkan akun sendiri.
- Pengaturan identitas warung, timezone tampilan, mata uang, dan feature flag read-only.
- Profil untuk mengganti password sendiri.
- Riwayat aktivitas append-only.
- Layout mobile-first dengan Tailwind CSS v4 dan font Outfit.

Phase 2 — Master data sudah tersedia:

- Kategori produk: tambah, edit, urutkan, aktif/nonaktif.
- Produk: foto opsional, SKU unik, harga jual, ketersediaan jual, dan arsip tanpa menghapus riwayat.
- Mode pelacakan stok: stok produk jadi, bahan manual, atau tanpa pelacakan.
- Produk stok jadi otomatis memiliki stock item bertipe produk dan satuan dasar.
- Pemasok: kontak, alamat, catatan, dan status aktif/nonaktif.
- Semua aksi master data tercatat di activity log dan hanya dapat diakses admin.

Phase 3 — Inventaris inti sudah tersedia:

- Master bahan dengan satuan dasar, stok minimum, dan status aktif.
- Saldo awal sekali per item serta ledger `stock_movements` append-only.
- Penyesuaian stok masuk/keluar dengan alasan dan catatan wajib untuk alasan lainnya.
- Konsumsi bahan dengan konversi satuan dan validasi stok tidak negatif.
- Satuan tambahan dengan faktor konversi ke satuan dasar.
- Rekonsiliasi saldo tersimpan dengan ledger tanpa mengubah data otomatis.
- Pengelolaan inventaris hanya untuk admin; kasir dapat melihat ketersediaan stok.

Pembelian, produksi, kasir, dan laporan belum termasuk Phase 3.

## Kebutuhan

- PHP 8.4
- Composer
- Node.js dan NPM
- SQLite

## Setup Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link
npm install
npm run build
```

`php artisan storage:link` diperlukan agar foto produk dapat ditampilkan. Jangan menimpa `.env` yang sudah berisi konfigurasi nyata.

Jalankan aplikasi:

```bash
composer run dev
```

Atau secara terpisah:

```bash
php artisan serve
npm run dev
```

## Membuat Admin Pertama

Tidak ada password default dan tidak ada pendaftaran publik.

```bash
php artisan app:admin:create
```

Command akan meminta nama, email, password, dan konfirmasi password. Password minimal 8 karakter.

## Pengujian

```bash
php artisan test --compact
```

Test menggunakan SQLite in-memory dan tidak membutuhkan database lokal.

Formatter PHP:

```bash
vendor/bin/pint --format agent
```

## Konfigurasi

Konfigurasi aplikasi ada di `config/dapurkita.php` dan dapat dioverride melalui `.env`:

- `DAPURKITA_BUSINESS_NAME`
- `DAPURKITA_BUSINESS_TIMEZONE`
- `DAPURKITA_CURRENCY`
- `DAPURKITA_FEATURE_CASH_SESSIONS`
- `DAPURKITA_FEATURE_SUPPLIER_PAYMENTS`
- `DAPURKITA_FEATURE_DISCOUNTS`
- `DAPURKITA_FEATURE_SALE_REFUNDS`
- `DAPURKITA_FEATURE_MULTI_CASH_DRAWER`

Feature flag hanya dapat diubah lewat konfigurasi, bukan dari UI pengaturan.

## Dokumentasi Phase 0

- `docs/INSPECTION_REPORT.md`
- `docs/DECISIONS.md`
- `docs/OPEN_QUESTIONS.md`
- `docs/ERD.md`
- `docs/DATA_DICTIONARY.md`
- `docs/MIGRATION_PLAN.md`
- `docs/IMPLEMENTATION_PLAN.md`
- `docs/RISK_REVIEW.md`

## Catatan Keamanan

- Semua route bisnis memakai `auth` dan `active`.
- Route pengguna, pengaturan, aktivitas, kategori, produk, pemasok, dan aksi inventaris memakai `role:admin`. Kasir hanya dapat membaca daftar dan detail stok.
- Semua perubahan stok wajib melalui `InventoryService` dalam transaksi dan mencatat `stock_movements`.
- Password disimpan sebagai hash dan tidak pernah ditampilkan kembali.
- Metadata activity log tidak boleh memuat password, token, atau secret.
- Pengujian dan database aplikasi memakai SQLite.
