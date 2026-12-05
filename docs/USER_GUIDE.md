# DapurKita — Panduan Pengguna

DapurKita adalah aplikasi web mobile-first untuk mengelola produk, bahan, pembelian, produksi, penjualan, pengeluaran, sesi kas, dan laporan warung.

## Peran pengguna

- **Admin**: mengelola pengguna, master data, inventaris, pembelian, produksi, pengeluaran, sesi kas, dan laporan.
- **Kasir**: melakukan penjualan, melihat riwayat transaksinya, dan melihat ketersediaan stok.

Admin pertama dibuat dari server:

```bash
php artisan app:admin:create
```

Tidak ada pendaftaran publik dan tidak ada password default.

## Login

1. Buka alamat aplikasi.
2. Masukkan email dan password.
3. Jika akun dinonaktifkan, sesi akan ditolak dan pengguna diarahkan ke halaman login.

## Pengaturan awal

1. Buka **Lainnya → Pengaturan**.
2. Isi nama warung, telepon, alamat, zona waktu, dan mata uang.
3. Buat kategori produk.
4. Buat produk dan pilih mode pelacakan stok:
   - **Produk jadi**: stok berkurang otomatis saat penjualan.
   - **Bahan manual**: pemakaian dicatat manual.
   - **Tanpa pelacakan**: tidak ada pengurangan stok otomatis.
5. Isi stok awal untuk item yang dilacak.
6. Tambahkan pemasok jika diperlukan.

Jangan memasukkan harga atau stok contoh sebagai data nyata. Semua data awal harus ditinjau admin.

## Penjualan (kasir)

1. Buka menu **Kasir**.
2. Cari produk atau pilih kategori, lalu tambahkan ke keranjang.
3. Periksa jumlah dan total.
4. Pilih metode pembayaran: tunai, transfer bank, QRIS, atau split payment.
5. Untuk tunai, masukkan uang diterima. Kembalian dihitung server.
6. Untuk transfer/QRIS, konfirmasi pembayaran sesuai alur.
7. Simpan transaksi. Bukti transaksi dapat dicetak atau dibagikan.

Catatan:

- Harga, stok, dan total dihitung ulang di server saat checkout.
- Keranjang tersimpan di perangkat, tetapi transaksi resmi hanya ada setelah server menyimpan.
- Tombol simpan mencegah double submit dengan idempotency key.
- Kasir hanya melihat riwayat transaksinya sendiri.
- Admin dapat membatalkan transaksi dengan alasan; stok produk jadi dikembalikan bila sesuai.

## Pembelian

1. Buka **Lainnya → Pembelian**.
2. Buat draf pembelian dan tambahkan item.
3. Posting pembelian untuk menambah stok dan memperbarui biaya rata-rata.
4. Catat pembayaran pemasok secara terpisah; pembayaran boleh sebagian.
5. Pembayaran dapat dibalik dengan alasan.
6. Pembelian posted dapat dibatalkan melalui reversal stok jika saldo mencukupi.

## Produksi

1. Buka **Lainnya → Produksi**.
2. Pilih produk jadi dan masukkan jumlah output.
3. Tambahkan bahan yang dipakai beserta satuan.
4. Simpan. Stok bahan berkurang dan stok produk jadi bertambah dalam satu transaksi.
5. Produksi dapat dibalik jika stok output mencukupi.

## Pengeluaran

1. Buka **Lainnya → Pengeluaran**.
2. Kelola kategori melalui tombol **Kategori**.
3. Catat pengeluaran dengan tanggal, nominal, metode pembayaran, dan deskripsi.
4. Pengeluaran tunai memerlukan sesi kas aktif jika modul sesi kas diaktifkan.
5. Pengeluaran tidak dihapus. Gunakan **Batalkan** dengan alasan untuk koreksi.

## Sesi kas (opsional)

Modul ini nonaktif secara default. Aktifkan hanya setelah kebijakan kas warung disetujui.

1. Buka **Lainnya → Sesi kas**.
2. Isi saldo awal dan buka sesi.
3. Transaksi tunai penjualan, pembayaran pemasok, pembalikan pembayaran, dan pengeluaran akan terhubung ke sesi aktif.
4. Saat tutup, hitung uang fisik dan masukkan jumlahnya.
5. Jika ada selisih, catatan wajib diisi.
6. Hanya satu sesi yang boleh terbuka.

Transfer bank dan QRIS tidak memengaruhi uang fisik.

## Laporan

Buka **Lainnya → Laporan**:

- **Penjualan**: omzet valid, transaksi void, penjualan harian, produk terlaris, metode pembayaran, dan per kasir.
- **Inventaris**: saldo, nilai persediaan, stok menipis/habis, dan pergerakan terbaru.
- **Pembelian**: pembelian posted, draf, pembatalan, per pemasok, dan utang pemasok.
- **Keuangan**: omzet, HPP diketahui, cakupan HPP, estimasi laba operasional, arus kas tunai, dan utang pemasok.

Gunakan preset periode atau rentang tanggal. Export CSV tersedia untuk laporan penjualan dan keuangan; hanya admin yang dapat mengakses export.

Laba operasional adalah **estimasi** jika HPP belum lengkap. HPP yang tidak diketahui tidak dianggap nol.

## Pengguna dan keamanan

- Admin dapat menambah pengguna, mengubah identitas/role, dan menonaktifkan akun.
- Admin terakhir yang aktif tidak dapat dinonaktifkan.
- Pengguna tidak dapat menonaktifkan akunnya sendiri.
- Ganti password melalui **Profil**.
- Jangan berbagi akun. Gunakan akun personal untuk setiap perangkat.

## Aktivitas dan audit

Admin dapat membuka **Lainnya → Aktivitas** untuk melihat jejak aksi penting. Activity log tidak menyimpan password, token, atau secret.

## Backup

Backup dan restore adalah tanggung jawab operator. Ikuti `docs/BACKUP_RESTORE.md`. Jangan menganggap backup berhasil sebelum restore diuji.
