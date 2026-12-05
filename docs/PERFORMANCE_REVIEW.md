# DapurKita — Performance Review Phase 8

Review fokus pada query N+1, pagination, dan tampilan mobile 320px. Pengukuran beban produksi belum dilakukan karena data produksi dan MySQL belum tersedia.

## Perbaikan Phase 8

- Menghapus N+1 pada perhitungan utang pemasok di `FinanceService` dan `ReportService`.
  - Sebelumnya setiap purchase posted menjalankan query pembayaran sendiri.
  - Sekarang memakai `withSum` untuk total pembayaran terkonfirmasi dalam satu query agregat.
- Mengganti tabel laporan penjualan harian dan inventaris menjadi daftar card/list agar nyaman pada layar 320px tanpa horizontal scroll.
- Menambahkan validasi periode untuk mencegah query tidak perlu dan error server akibat tanggal tidak valid.

## Pola yang sudah baik

- Daftar transaksi, pembelian, produksi, pengguna, dan master data memakai pagination.
- Relasi yang ditampilkan di daftar utama memakai eager loading dan kolom terbatas.
- Laporan penjualan memakai eager loading item, pembayaran, dan kasir.
- Activity log dibatasi dan dipaginasi.
- Perhitungan uang memakai bcmath/desimal, bukan float.
- Tidak ada cache data transaksi sensitif tanpa strategi invalidasi.

## Batasan dan rekomendasi

| Area | Catatan | Rekomendasi |
|---|---|---|
| Laporan penjualan | Memuat seluruh sale dalam periode lalu agregasi di PHP. | Untuk periode sangat besar, pindahkan agregasi harian ke query database atau batasi rentang laporan. |
| Export CSV | Memakai data laporan yang sama dengan halaman. | Pantau durasi export saat data bertumbuh. |
| Laporan inventaris | Memuat seluruh stock item. | Tambahkan filter/pagination jika jumlah item menjadi besar. |
| Sesi kas | Memuat seluruh transaksi tunai pada sesi aktif. | Wajar untuk satu shift; pantau jika volume harian tinggi. |
| Pengaturan | View composer membaca settings pada setiap render view. | Jika profiling menunjukkan biaya berarti, tambahkan cache dengan invalidasi saat settings berubah. |
| Database | Index sudah tersedia pada kolom pencarian utama, tetapi query plan MySQL belum diuji. | Ukur dengan data staging dan tambahkan index berdasarkan query nyata. |

## Verifikasi

- `php artisan test --compact` lulus setelah perubahan.
- Test finance/report memastikan total utang pemasok dan laporan tetap benar setelah `withSum`.
- Tampilan laporan diuji melalui render Blade di feature test; pengujian visual manual 320px tetap disarankan sebelum go-live.
