# DapurKita — Decision Register

Versi dokumen: 1.0 (Phase 0)  
Status: hasil inspeksi dan analisis master prompt v1.1. Dokumen ini adalah sumber keputusan untuk implementasi.

## Status

| Status | Arti |
|---|---|
| `CONFIRMED` | Ditetapkan pengguna atau tertulis eksplisit di master prompt. |
| `SAFE_DEFAULT` | Asumsi sederhana, aman, dapat diubah lewat konfigurasi; bukan fakta bisnis. |
| `NEEDS_CONFIRMATION` | Berpengaruh besar terhadap uang/stok/proses; tidak boleh dianggap fakta. Fitur terkait ditunda atau dinonaktifkan. |
| `OUT_OF_SCOPE` | Tidak dikerjakan pada MVP. |

## Keputusan produk dan operasional

| ID | Keputusan | Status | Catatan implementasi |
|---|---|---|---|
| D-001 | Nama produk DapurKita, bahasa Indonesia, IDR, Asia/Jakarta. | `CONFIRMED` | Tampilan dan format mengikuti keputusan ini. |
| D-002 | Platform smartphone, web responsif mobile-first, online-first, database pusat. | `CONFIRMED` | Tidak ada offline transaction. Perubahan tersimpan setelah konfirmasi server. |
| D-003 | Role awal hanya ADMIN dan CASHIER; akun personal, bukan akun bersama. | `CONFIRMED` | Role disimpan server-side, tidak dipercaya dari form. |
| D-004 | Pembayaran cash, bank_transfer, qris dicatat manual; split payment diizinkan jika total alokasi sama persis dengan total transaksi. | `CONFIRMED` | Tidak ada klaim gateway/verifikasi otomatis. |
| D-005 | Satu sistem inventaris untuk stock item `product` dan `ingredient`. | `CONFIRMED` | `stock_items.type`. |
| D-006 | Mode pelacakan produk: `finished_stock`, `manual_materials`, `not_tracked`. | `CONFIRMED` | `finished_stock` wajib terhubung ke satu stock item bertipe `product`; satu stock item produk jadi hanya untuk satu produk. |
| D-007 | Penjualan `manual_materials` tidak mengurangi bahan otomatis. Tidak ada resep otomatis pada MVP. | `CONFIRMED` | Bahan dikurangi lewat konsumsi manual/produksi manual. |
| D-008 | Stok tidak boleh negatif; movement bersifat append-only; koreksi lewat reversal/adjustment. | `CONFIRMED` | Semua perubahan stok melalui `InventoryService` dalam transaksi database. |
| D-009 | Harga, subtotal, total, diskon, stok, dan unit cost dihitung/divalidasi server. | `CONFIRMED` | Frontend hanya mengirim product id, qty, payment alokasi, dll. |
| D-010 | Data historis tidak dihapus: transaksi, movement, purchase, produksi, supplier, expense. | `CONFIRMED` | Nonaktif/arsipkan master data;Restrict delete untuk data berhistori. |
| D-011 | Timestamp disimpan UTC; periode bisnis dan tampilan dihitung Asia/Jakarta. | `SAFE_DEFAULT` | `config('app.timezone')` tetap UTC; `config('dapurkita.business_timezone')` = Asia/Jakarta. Semua query tanggal bisnis dikonversi eksplisit. |
| D-012 | Satu usaha/warung per instalasi. | `SAFE_DEFAULT` | Tidak ada multi-cabang. Nama resmi warung masih terbuka (Q-001). |
| D-013 | Satu sesi kas aktif untuk satu laci kas. | `SAFE_DEFAULT` | Multi-shift tidak didukung sampai dikonfirmasi (Q-003). |
| D-014 | Modul penutupan kas dinonaktifkan secara default lewat `dapurkita.features.cash_sessions = false`. | `SAFE_DEFAULT` | Jika aktif, transaksi tunai wajib memiliki cash session. Tidak ada campuran QRIS/bank ke kas fisik. |
| D-015 | Pembayaran supplier dapat berstatus unpaid/partially_paid/paid; overpayment ditolak; credit balance/uang muka tidak didukung. | `SAFE_DEFAULT` | Masih perlu konfirmasi operasional (Q-004). Fitur tidak mengaktifkan refund supplier otomatis. |
| D-016 | Pembelian posted yang sudah memiliki pembayaran tidak dapat dibatalkan otomatis; harus through reversal/prosedur manual. | `SAFE_DEFAULT` | Mencegah kehilangan uang/barang. |
| D-017 | Diskon transaksi dinonaktifkan default; jika diaktifkan hanya ADMIN yang dapat memberi, dengan alasan dan audit. | `SAFE_DEFAULT` | Kasir tidak mengubah harga. |
| D-018 | Refund penuh penjualan dinonaktifkan default sampai alur uang/stok dikonfirmasi. Void tetap tersedia dengan aturan ketat. | `NEEDS_CONFIRMATION` | Q-005. Jika tidak dikonfirmasi, MVP hanya void. |
| D-019 | Expense dicatat saat uang benar-benar dibayar. Kewajiban belum bayar tidak masuk MVP. | `SAFE_DEFAULT` | Pembelian persediaan tidak dicatat ulang sebagai expense. |
| D-020 | Produksi batch satu output produk `finished_stock`, beberapa input `ingredient`, tanpa resep otomatis. | `CONFIRMED` | Biaya input di-snapshot; output diberi label estimasi biaya bahan, bukan HPP penuh. |
| D-021 | HPP: `known`, `estimated`, `unknown`; unknown tidak diisi nol sebagai biaya gratis. | `CONFIRMED` | Laporan menampilkan cakupan kelengkapan HPP. |
| D-022 | Weighted average cost dipakai untuk stock item saat pembelian posted dan produksi output. | `SAFE_DEFAULT` | Formula mengikuti master prompt; gunakan decimal arithmetic. |
| D-023 | Konversi unit hanya untuk dimensi kompatibel; faktor nonstandar wajib dikonfigurasi admin dan di-snapshot per transaksi. | `CONFIRMED` | Pack/karton tidak ditebak. |
| D-024 | Idempotency checkout wajib: unique key per user + payload; retry mengembalikan transaksi yang sama. | `CONFIRMED` | Double submit dan retry diuji. |
| D-025 | Admin pertama dibuatmelalui perintah Artisan aman; tidak ada password default produksi. | `SAFE_DEFAULT` | Perintah akan dibuat Phase 1; dokumentasi bootstrap wajib. |
| D-026 | Upload foto produk disimpan di storage lokal `public`, nama file generated, MIME/ukuran divalidasi. | `SAFE_DEFAULT` | Bukan nama file dari pengguna. |
| D-027 | Database produksi MySQL; lingkungan lokal saat inspeksi SQLite karena MySQL CLI tidak tersedia. | `SAFE_DEFAULT` | Migration ditulis portabel; pengujian MySQL ditunda sampai koneksi tersedia. Tidak klaim MySQL terverifikasi. |
| D-028 | Testing memakai SQLite terpisah/in-memory; tidak memakai database warung. | `SAFE_DEFAULT` | `RefreshDatabase` aktif untuk test. |
| D-029 | Tidak ada Git repository pada inspeksi; tidak ada commit/branch yang dapat dilaporkan. | `CONFIRMED` (temuan) | Inisialisasi Git hanya jika pengguna meminta; tidak dilakukan agen. |
| D-030 | Fitur di luar MVP mengikuti daftar master prompt. | `OUT_OF_SCOPE` | Lihat bagian bawah. |

## Alur bisnis yang disepakati

1. **Produk siap jual (`finished_stock`)**: admin membuat stock item bertipe `product`, mengatur stok awal via `opening_balance`, menghubungkan produk. Kasir menjual → server mengunci stock item, memvalidasi stok, mengurangi stok, membuat movement `sale`, menyimpan snapshot harga/unit cost.
2. **Produk `manual_materials`**: penjualan tidak menyentuh stok. Admin mencatat konsumsi/produksi manual secara terpisah. HPP ditandai `unknown`/`estimated` bila tidak dapat diatribusikan.
3. **Produk `not_tracked`**: penjualan tidak menyentuh inventaris.
4. **Pembelian**: draft tidak memengaruhi stok. Posting menambah stok, movement `purchase`, weighted average cost diperbarui dalam satu transaksi. Pembayaran supplier adalah record terpisah; tidak masuk expense operasional.
5. **Produksi manual**: input bahan bertipe `ingredient` dikurangi, output produk `finished_stock` ditambah, movement dan batch tercatat atomik. Biaya per bahan di-snapshot.
6. **Pembayaran**: cash/transfer/QRIS manual; split payment harus sama persis dengan match dengan total. Transfer/QRIS butuh konfirmasi manual tersimpan. Jika cash session aktif, cash harus terkait session open.
7. **Void/refund**: void membalik stok hanya untuk barang layak jual dan belum tersedia di fitur default. Refund tidak otomatis memulihkan stok; tidak diaktifkan tanpa konfirmasi.
8. **Kas**: expected cash = opening + cash sales + cash in - cash refund - cash expense - cash supplier payment + adjustment yang disetujui. Non-cash tidak masuk laci fisik.
9. **Laporan**: omzet, HPP known, cakupan HPP, laba kotor, expense, estimasi laba operasional, arus kas actual, payable — semuanya dari data tercatat dan dipisah sesuai maknanya.

## Batasan yang tidak diaktifkan tanpa konfirmasi

- Refund penjualan penuh (D-018/Q-005).
- Beberapa shift/laci kas bersamaan (D-013/Q-003).
- Pembayaran supplier lebih bayar/uang muka/credit balance (D-015/Q-004).
- Diskon kasir (D-017).
- Multi-cabang, payroll, double-entry, payment gateway, bank integration, WhatsApp API, katalog publik, AI stock prediction, offline sync, resep otomatis, loyalty, modul pesanan terpisah (`OUT_OF_SCOPE`).

## Catatan konfigurasi yang akan dibuat

| Key | Default | Tujuan |
|---|---|---|
| `dapurkita.business_timezone` | `Asia/Jakarta` | Periode bisnis dan tampilan. |
| `dapurkita.currency` | `IDR` | Format mata uang. |
| `dapurkita.features.cash_sessions` | `false` | Mengaktifkan penutupan kas. |
| `dapurkita.features.supplier_payments` | `true` | Mencatat pembayaran supplier terpisah. |
| `dapurkita.features.discounts` | `false` | Diskon transaksi ADMIN only. |
| `dapurkita.features.sale_refunds` | `false` | Refund penuh; tetapi perlu konfirmasi Q-005. |
| `dapurkita.features.multi_cash_drawer` | `false` | Tidak didukung MVP. |
