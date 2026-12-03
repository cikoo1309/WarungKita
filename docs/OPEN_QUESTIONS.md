# DapurKita — Open Questions

Dokumen ini mencatat hal yang belum dikonfirmasi. Tidak ada jawaban yang dikarang. Selama terbuka, implementasi memakai default aman yang tercatat di `docs/DECISIONS.md`, dan fitur berisiko tetap nonaktif.

## Ringkasan prioritas

| ID | Pertanyaan | Dampak | Default sementara | Menghambat |
|---|---|---|---|---|
| Q-001 | Nama resmi warung dan informasi kontak? | Tampilan struk, laporan, identitas aplikasi. | `DapurKita` sebagai nama produk; nama warung dapat diisi di Pengaturan. | Finalisasi branding/struk, bukan fondasi. |
| Q-002 | Jam operasional warung? | Laporan per hari bisnis, batas tutup buku, pengingat. | Hari bisnis 00:00–23:59 Asia/Jakarta. | Belum menghambat Phase 1. |
| Q-003 | Berapa shift/laci kas dan apakah multi-shift diperlukan? | Model `cash_sessions`, konkurensi, expected cash. | Satu sesi kas aktif; modul nonaktif default. | Phase 7 cash session. |
| Q-004 | Apakah pembelian supplier boleh dicatat sebagai utang/partial payment? | Arus kas, payable, pembayaran supplier, pembatalan. | Boleh unpaid/partial, tanpa overpayment/credit balance. | Phase 4 dan Phase 7. |
| Q-005 | Apakah refund uang penjualan diperlukan pada MVP? | Reversal stok, refund payment, laporan revenue, audit. | Refund penuh nonaktif; hanya void dengan alasan. | Phase 6 refund. **Pertanyaan paling penting sebelum mengaktifkan refund.** |
| Q-006 | Apakah produksi batch rutin dilakukan? | Kebutuhan modul produksi dan alokasi biaya. | Modul produksi tersedia; tidak ada resep otomatis. | Prioritas Phase 5. |
| Q-007 | Apakah biaya kemasan/gas/listrik/tenaga kerja harus masuk HPP? | Kelengkapan HPP, laba. | Hanya biaya bahan tercatat; label `estimated`. | Akurasi laporan, bukan fondasi. |
| Q-008 | Apakah ada data awal/import dari pencatatan lama? | Opening stock, supplier, produk, saldo kas. | Tidak ada data dummy; admin input manual. | Migrasi data. |
| Q-009 | Apakah MySQL production sudah tersedia dan siapa yang mengelola kredensial? | Verifikasi migration/constraint/konkurensi di target DB. | SQLite lokal untuk pengembangan; MySQL belum terverifikasi. | Phase 8 deployment dan verifikasi MySQL. |
| Q-010 | Apakah repository perlu dijadikan Git repository dan siapa yang akan commit? | Riwayat perubahan, rollback, kolaborasi. | Tidak ada inisialisasi/commit tanpa izin. | Praktik deployment. |
| Q-011 | Apakah PWA installability diperlukan pada MVP? | Manifest/service worker, ekspektasi offline. | Tidak ada PWA/offline; web responsif saja. | Phase 8. |

## Detail pertanyaan

### Q-001 — Identitas warung
Diperlukan untuk struk dan laporan. Boleh dikosongkan saat instalasi dan diisi admin lewat menu Pengaturan.

### Q-002 — Hari bisnis
Default 00:00–23:59 Asia/Jakarta. Jika warung tutup lewat tengah malam, batas hari bisnis perlu ditentukan agar laporan tidak terpecah salah.

### Q-003 — Shift/laci kas
Master prompt meminta konfirmasi sebelum multi-shift. Tanpa konfirmasi, implementasi hanya satu sesi aktif. Jangan membuat dua sesi terbuka bersamaan.

### Q-004 — Utang supplier
Default aman: pembelian posted dapat memiliki pembayaran nol/sebagian, sisa dihitung payable. Overpayment, uang muka, dan saldo kredit supplier tidak didukung. Pembatalan purchase yang sudah dibayar tidak otomatis.

### Q-005 — Refund penjualan
Refund memengaruhi uang, stok, dan revenue. Default: refund nonaktif. Void hanya untuk transaksi yang masih memenuhi syarat, dengan alasan, user, waktu, reversal stok bila layak jual, dan audit. Makanan siap saji yang sudah diserahkan tidak otomatis kembali ke stok.

### Q-006 — Produksi
Modul produksi manual tidak bergantung pada resep. Jika produksi bukan aktivitas rutin, modul tetap dapat tersedia tetapi tidak wajib dipakai.

### Q-007 — Cakupan HPP
Saat ini HPP hanya dari biaya bahan yang tercatat dan snapshot average cost. Kemasan/gas/listrik/tenaga kerja belum dimasukkan kecuali dikelola sebagai stock item atau expense dengan kebijakan yang disetujui.

### Q-008 — Data awal
Tidak boleh mengarang harga/stok. Semua data awal harus dimasukkan/ditinjau admin. Data demo, jika dibuat, harus terpisah dan berlabel.

### Q-009 — Database target
Inspeksi menemukan SQLite aktif dan MySQL CLI tidak tersedia. Migration akan dibuat portabel, tetapi verifikasi MySQL harus dilakukan saat kredensial/instance tersedia. Jangan mengklaim MySQL sudah diuji sebelum benar-benar dijalankan.

### Q-010 — Git
Folder belum berupa repository Git. Agen tidak akan menjalankan `git init`, commit, atau reset tanpa permintaan eksplisit.

### Q-011 — PWA/offline
Tidak ada transaksi offline. Jika PWA ditambahkan, hanya untuk installability; bukan jaminan sinkronisasi offline.

## Pertanyaan yang diajukan ke pengguna pada checkpoint berikutnya

Satu pertanyaan paling penting sebelum Phase 6: **Apakah refund penuh penjualan memang diperlukan pada MVP, dan jika ya, apakah uang dikembalikan tunai/transfer/QRIS serta apakah barang benar-benar kembali dan layak dijual?** Tanpa jawaban ini, refund tetap nonaktif dan hanya void yang diimplementasikan.
