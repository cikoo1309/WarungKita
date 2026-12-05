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

Phase 4 — Pembelian dan pembayaran pemasok sudah tersedia:

- Draf pembelian multi-item dengan snapshot kuantitas, satuan, konversi, dan biaya.
- Posting pembelian menambah stok tepat satu kali dan memperbarui weighted average cost.
- Pembayaran pemasok terpisah dari penerimaan stok, mendukung sebagian/lunas, dan pembalikan pembayaran.
- Pembatalan pembelian posted melalui reversal stok yang aman dan tercatat di activity log.

Phase 5 — Produksi manual sudah tersedia:

- Batch produksi dengan beberapa bahan, konversi satuan, dan snapshot biaya rata-rata bahan.
- Stok bahan berkurang dan stok produk jadi bertambah dalam satu database transaction.
- Estimasi biaya bahan dan biaya per unit dengan status `known`/`estimated`/`unknown`.
- Pembalik produksi yang mengembalikan bahan dan mengurangi produk jadi secara aman.

Phase 6 — Kasir dan riwayat penjualan sudah tersedia:

- Keranjang tersimpan di perangkat, pencarian/filter produk, dan checkout server-side.
- Pembayaran tunai, transfer bank, QRIS, serta split payment dengan total exact.
- Uang diterima dan kembalian dihitung di server; pembayaran non-tunai dikonfirmasi manual.
- Idempotency key mencegah transaksi ganda saat double tap atau retry.
- Snapshot nama, SKU, harga, mode stok, dan unit cost produk pada setiap item penjualan.
- Stok barang jadi berkurang otomatis; produk bahan manual/tanpa pelacakan tidak mengarang pemakaian.
- Riwayat transaksi dengan filter dan bukti transaksi yang dapat dicetak/dibagikan.
- Pembatalan transaksi oleh admin dengan alasan, audit trail, dan pengembalian stok barang jadi.
- Kasir hanya dapat melihat transaksinya sendiri.

Phase 7 — Pengeluaran, sesi kas, dan laporan sudah tersedia:

- Kategori pengeluaran aktif/nonaktif dan pencatatan pengeluaran operasional.
- Pengeluaran tunai memerlukan sesi kas aktif; pengeluaran non-tunai tidak.
- Pembatalan pengeluaran dengan alasan dan audit trail, tanpa menghapus data.
- Sesi kas harian opsional: buka, hitung expected cash, tutup, dan catat selisih.
- Transaksi tunai penjualan, pembayaran pemasok, pembalikan pembayaran, dan pengeluaran terhubung ke sesi aktif.
- Laporan penjualan, inventaris, pembelian, dan keuangan dengan filter periode.
- Ringkasan keuangan mencakup omzet, cakupan HPP, estimasi laba, arus kas, dan utang pemasok.
- Export CSV laporan penjualan dan keuangan khusus admin.

Phase 8 — Hardening dan dokumentasi deployment sudah tersedia:

- Header keamanan dasar untuk seluruh response web.
- Validasi parameter periode laporan dan pengeluaran.
- Query utang pemasok bebas N+1 pada laporan keuangan dan pembelian.
- Laporan penjualan dan inventaris memakai daftar mobile-first untuk layar 320px.
- Panduan deployment, backup/restore, security review, performance review, dan user guide.
- Dependency audit bersih dari security advisory saat review.

MySQL produksi belum diverifikasi (Q-009). PWA/offline belum termasuk MVP (Q-011). Refund penjualan dan diskon belum termasuk phase yang sudah selesai.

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

## Dokumentasi

- `docs/INSPECTION_REPORT.md`
- `docs/DECISIONS.md`
- `docs/OPEN_QUESTIONS.md`
- `docs/ERD.md`
- `docs/DATA_DICTIONARY.md`
- `docs/MIGRATION_PLAN.md`
- `docs/IMPLEMENTATION_PLAN.md`
- `docs/RISK_REVIEW.md`
- `docs/DEPLOYMENT.md`
- `docs/BACKUP_RESTORE.md`
- `docs/SECURITY_REVIEW.md`
- `docs/PERFORMANCE_REVIEW.md`
- `docs/USER_GUIDE.md`

## Catatan Keamanan

- Semua route bisnis memakai `auth` dan `active`.
- Route pengguna, pengaturan, aktivitas, kategori, produk, pemasok, aksi inventaris, pengeluaran, sesi kas, dan laporan memakai `role:admin`. Kasir hanya dapat membaca daftar dan detail stok.
- Response web mengirim header `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, dan `Permissions-Policy`; HSTS dikirim untuk request HTTPS.
- Panduan produksi dan backup ada di `docs/DEPLOYMENT.md` dan `docs/BACKUP_RESTORE.md`. Jangan menjalankan deployment destruktif tanpa backup dan persetujuan.
- Semua perubahan stok wajib melalui `InventoryService` dalam transaksi dan mencatat `stock_movements`.
- Password disimpan sebagai hash dan tidak pernah ditampilkan kembali.
- Metadata activity log tidak boleh memuat password, token, atau secret.
- Pengujian dan database aplikasi memakai SQLite.
