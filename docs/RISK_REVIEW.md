# DapurKita — Risk Review (Phase 0)

Fokus: uang, stok, konkurensi, audit, dan data yang tidak boleh dikarang. Setiap risiko memiliki mitigasi dan bukti uji yang harus dijalankan sebelum fitur dianggap selesai.

## Register risiko

| ID | Risiko | Dampak | Mitigasi wajib | Uji/verifikasi |
|---|---|---|---|---|
| R-01 | Saldo `current_stock` menyimpang dari ledger movement. | Stok salah, oversell, laporan salah. | Semua perubahan lewat `InventoryService`; movement + saldo dalam satu transaction; reconciliation report. | Bandingkan saldo dengan sum movement setelah opening, sale, purchase, production, adjustment. |
| R-02 | Dua HP checkout stok yang sama. | Overselling/stok negatif. | Row lock stock item; validasi stok setelah lock; transaction; unique/idempotency. | Test konkurensi dua request; pastikan satu berhasil dan satu ditolak bila stok tidak cukup. |
| R-03 | Double submit/retry checkout. | Dua invoice/dua pengurangan stok. | Idempotency record unique per user/action/key; retry mengembalikan hasil yang sama; disable tombol bukan pengganti server. | Double request dengan key sama; simulasi refresh/retry; pastikan satu sale. |
| R-04 | Weighted average cost salah saat stok nol atau biaya unknown. | HPP/laba salah. | Formula eksplisit; tidak membagi nol; average cost null jika unknown; simpan cost snapshot. | Kasus stok 0, pembelian pertama, pembelian campuran, biaya null. |
| R-05 | Konversi unit salah dimensi atau pack tanpa faktor. | Stok dan biaya kacau. | Hanya konversi terdaftar; factor > 0; snapshot factor; tolak unit tidak dikenal; jangan menebak pack. | kg→g, liter→ml, pack dengan/tanpa faktor, unit salah dimensi. |
| R-06 | Pembulatan kuantitas/biaya menghilangkan saldo. | Selisih kecil yang menumpuk. | DECIMAL konsisten; simpan presisi; pembulatan hanya di tampilan; jangan float. | Test kuantitas desimal dan total pembelian. |
| R-07 | Checkout menyimpan payment tetapi stok gagal (atau sebaliknya). | Uang/stok tidak konsisten. | Satu database transaction; validasi semua item sebelum commit; rollback total. | Simulasi kegagalan di tengah proses; pastikan tidak ada partial record. |
| R-08 | Split payment tidak balance. | Kurang/lebih bayar. | Validasi server: jumlah alokasi = total; setiap baris > 0; cash received cukup; kembalian server. | Cash+QRIS, lebih bayar, kurang bayar, nominal nol/negatif. |
| R-09 | Refund/void mengembalikan stok yang tidak layak jual. | Stok fiktif, HPP salah. | Void/refund terpisah; stok hanya reversal jika barang kembali dan layak jual; refund nonaktif default. | Void produk finished_stock; refund makanan siap saji; pastikan stok tidak naik otomatis. |
| R-10 | HPP unknown diperlakukan nol. | Laba tampak lebih besar. | `cogs_status`; laporan memisahkan known/estimated/unknown; tidak menjumlah unknown sebagai nol. | Sale produk tanpa cost; laporan coverage dan gross profit. |
| R-11 | Pembelian persediaan dicatat lagi sebagai expense. | Biaya dobel. | Purchase bukan expense; expense hanya biaya operasional; laporan memisahkan. | Posting purchase lalu cek expense/cashflow/laporan. |
| R-12 | Cash session mencampur QRIS/transfer ke kas fisik. | Selisih kas salah. | Hanya cash yang memengaruhi expected cash; cash session FK untuk cash. | Cash sale, QRIS sale, cash expense, transfer, closing variance. |
| R-13 | Multi-shift/laci kas tidak dikonfirmasi. | Expected cash kacau. | Satu sesi aktif; fitur nonaktif default; Q-003. | Test sesi kedua ditolak saat ada sesi open. |
| R-14 | Tanggal bisnis salah karena UTC/Asia/Jakarta. | Transaksi masuk hari yang salah. | Simpan UTC; query periode bisnis dengan konversi eksplisit; test batas tengah malam. | Transaksi 23:59 dan 00:01 WIB. |
| R-15 | Akun nonaktif tetap memakai sesi lama. | Akses tidak sah. | Middleware `active` pada setiap request; logout/invalidate sesi saat dinonaktifkan. | Login, nonaktifkan akun, request berikutnya harus ditolak. |
| R-16 | Otorisasi hanya menyembunyikan menu. | Kasir bisa akses route langsung. | Middleware/policy di server; test direct URL; endpoint AJAX juga dilindungi. | Kasir akses /users, /reports/finance, /purchases → 403. |
| R-17 | Perubahan mode tracking produk mengubah histori. | Snapshot lama rusak. | Simpan `stock_tracking_mode` di sale item; perubahan mode hanya untuk transaksi baru; konfirmasi admin. | Ubah mode setelah sale; cek histori dan laporan. |
| R-18 | Satu stock item terhubung ke banyak produk. | Stok ganda/ambigu. | Unique `products.stock_item_id`; validasi type product. | Coba hubungkan dua produk ke satu stock item → ditolak. |
| R-19 | Pembayaran supplier melebihi kewajiban. | Uang keluar berlebih/credit tidak terlacak. | Batas pembayaran <= sisa; overpayment ditolak; reversal record. | Payment penuh, partial, overpay, cancel dengan payment. |
| R-20 | Pembatalan purchase setelah stok terpakai. | Stok negatif. | Cek saldo cukup; tolak reversal yang membuat negatif; minta koreksi. | Posting purchase, jual stok, cancel → ditolak dengan alasan. |
| R-21 | Produksi reversal setelah output terjual. | Stok output negatif. | Cek saldo output; tolak jika tidak cukup; jangan paksa. | Produksi, jual output, reverse → ditolak. |
| R-22 | File upload berbahaya/nama file pengguna. | XSS/path traversal/overwrite. | Validasi MIME/ukuran/ekstensi; nama generated; storage terbatas; jangan tampilkan path mentah. | Upload file salah tipe/oversize; cek nama tersimpan. |
| R-23 | Secret/password bocor ke log. | Keamanan. | Activity log hanya metadata aman; jangan catat `.env`, token, password. | Review log setelah aksi user/password. |
| R-24 | MySQL belum terverifikasi. | Migration/locking berbeda di produksi. | Migration portabel; uji SQLite sekarang; jadwalkan MySQL staging; jangan klaim MySQL lulus. | `migrate:status` dan test di MySQL saat tersedia. |
| R-25 | SQLite locking berbeda. | Test konkurensi tidak mewakili produksi. | Gunakan SQLite untuk unit/feature; dokumentasikan batas; uji konkurensi MySQL terpisah. | Catat hasil per driver; jangan overclaim. |
| R-26 | Tidak ada Git/backup. | Tidak ada rollback. | Jangan operasi destruktif; dokumentasikan backup; minta izin Git. | Cek status; test restore hanya dengan backup aman. |
| R-27 | N+1/query laporan lambat. | UI lambat. | Eager loading; index; pagination; agregasi database. | Review query dan waktu respons dengan data uji. |
| R-28 | Tombol/menu tanpa fungsi. | Kebingungan pengguna. | Hanya tampilkan route yang berfungsi; empty state; disabled dengan alasan. | Uji navigasi per role; klik semua menu. |

## Keputusan yang memblokir fitur berisiko

| Area | Blocker | Perilaku sampai dikonfirmasi |
|---|---|---|
| Refund penjualan | Q-005 | Refund nonaktif; hanya void dengan syarat. |
| Multi-shift/kas | Q-003 | Satu sesi aktif; modul kas nonaktif default. |
| Utang supplier/overpayment | Q-004 | Unpaid/partial didukung; overpayment/credit tidak. |
| Cakupan HPP | Q-007 | Hanya biaya bahan; label estimated. |
| MySQL production | Q-009 | Uji SQLite; MySQL belum diklaim. |

## Gate sebelum milestone berikutnya

1. Test fitur saat ini lulus; kegagalan penting memblokir milestone berikutnya.
2. Tidak ada saldo negatif pada skenario normal dan edge case yang diuji.
3. Tidak ada perubahan stok tanpa movement.
4. Tidak ada checkout ganda pada test idempotency.
5. Semua route baru memiliki middleware/otorisasi.
6. Tidak ada data dummy yang tampil sebagai data nyata.
7. Risiko baru dicatat di dokumen ini atau `docs/OPEN_QUESTIONS.md`.
