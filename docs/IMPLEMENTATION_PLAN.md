# DapurKita — Implementation Plan (Phase 0)

Dokumen ini menjadi checkpoint desain sebelum coding. Implementasi dilakukan per milestone; tidak ada klaim selesai sebelum test dijalankan.

## Ringkasan keputusan yang sudah dikonfirmasi

- Monolithic Laravel, Blade, Tailwind, Alpine/Chart.js hanya saat dibutuhkan.
- Mobile-first, online-first, satu database pusat.
- Role ADMIN dan CASHIER; akun personal.
- Tiga mode tracking produk: `finished_stock`, `manual_materials`, `not_tracked`.
- Tanpa resep otomatis; bahan dikurangi lewat konsumsi/produksi manual.
- Pembayaran cash/transfer/QRIS manual; split payment dengan total exact.
- Stok tidak negatif; movement append-only; reversal untuk koreksi.
- Snapshot harga, nama, SKU, unit cost, dan conversion factor pada transaksi.
- HPP dengan status `known`/`estimated`/`unknown`; unknown tidak dianggap nol.
- Kas dan pembelian persediaan dipisahkan dari expense operasional.

## Aturan bisnis inti

### Stok
1. Semua perubahan stok lewat `InventoryService`; tidak ada update `current_stock` dari controller/Blade.
2. Setiap perubahan membuat `stock_movements` dengan `balance_before` dan `balance_after`; saldo dan movement berada dalam satu database transaction.
3. Row lock stock item sebelum validasi dan update; dua checkout tidak boleh membuat saldo negatif.
4. Saldo awal wajib `opening_balance`; biaya unknown disimpan null, bukan nol.
5. Penyesuaian, konsumsi, waste, expired, damaged, internal use memakai reason yang valid; `other` wajib catatan.
6. Reversal tidak boleh membuat saldo negatif; jika tidak memungkinkan, tolak dan beri prosedur koreksi.
7. Rekonsiliasi menghitung saldo dari movement dan melaporkan mismatch tanpa menimpa otomatis.

### Penjualan
1. Server memuat ulang produk, harga, status, dan stok saat checkout.
2. Harga dari request diabaikan; total dihitung server.
3. Hanya produk aktif+available dan stok cukup untuk `finished_stock` yang dapat dijual.
4. Checkout atomik: sale, sale_items, payments, stock movement, idempotency record.
5. Idempotency key unik per user/action; retry mengembalikan sale yang sama.
6. Split payment: semua metode > 0; jumlah alokasi = total; cash received >= alokasi cash; kembalian dihitung server.
7. Transfer/QRIS disimpan dengan konfirmasi manual; status tidak diklaim otomatis.
8. Void/refund tidak menghapus sale; alasan, user, waktu, reversal, dan audit wajib.
9. Refund penjualan nonaktif secara default; void tidak otomatis mengembalikan makanan yang tidak layak jual.

### Pembelian
1. Draft tidak mengubah stok.
2. Posting memperbarui stok tepat satu kali, membuat movement, dan weighted average cost dalam satu transaction.
3. Snapshot conversion factor dan unit cost per base disimpan.
4. Harga nol ditolak secara default.
5. Pembayaran supplier terpisah dari penerimaan stok; tidak masuk expense operasional.
6. Total pembayaran valid tidak boleh melebihi kewajiban; overpayment/credit balance tidak didukung.
7. Pembelian posted dengan pembayaran tidak dapat dibatalkan otomatis.
8. Pembatalan posted membutuhkan reversal stok yang aman dan audit.

### Produksi
1. Satu batch satu output produk `finished_stock`.
2. Minimal satu bahan `ingredient`; qty output > 0; bahan cukup.
3. Input dan output atomik; biaya bahan di-snapshot.
4. Output cost memakai weighted average; status biaya `known`/`estimated`/`unknown`.
5. Batch posted tidak diedit; reversal dengan alasan dan movement pembalik.

### Keuangan dan kas
1. Omzet hanya penjualan valid; void/refund dikeluarkan sesuai status.
2. COGS memakai snapshot unit cost; unknown tidak dihitung nol.
3. Expense dicatat saat dibayar; pembelian persediaan bukan expense operasional.
4. Cash session: satu sesi open; cash sales/expense/payment/refund memengaruhi expected cash; non-cash tidak.
5. Selisih kas wajib catatan jika tidak nol.
6. Laporan menampilkan cakupan HPP dan label estimasi.

## Route/module map

Prefix route aplikasi: `/`. Semua route bisnis memakai middleware `auth`, `active`, dan otorisasi role/policy.

| Area | Route contoh | Role | Fase |
|---|---|---|---|
| Auth | `GET/POST /login`, `POST /logout`, `GET/PUT /profile/password` | guest/auth | 1 |
| Dashboard | `GET /dashboard` | admin, cashier | 1 |
| Pengguna | `GET/POST/PUT /users`, `PATCH /users/{user}/status` | admin | 1 |
| Pengaturan | `GET/PUT /settings` | admin | 1/7 |
| Aktivitas | `GET /activity-logs` | admin | 1/8 |
| Kategori | `GET/POST/PUT /categories` | admin | 2 |
| Produk | `GET/POST/PUT /products`, `DELETE /products/{product}` (arsip) | admin | 2 |
| Stok | `GET /inventory`, `GET /inventory/{stockItem}` | admin; cashier read-only ketersediaan | 3 |
| Penyesuaian | `POST /inventory/{stockItem}/adjustments` | admin | 3 |
| Konsumsi | `POST /inventory/consumptions` | admin | 3 |
| Supplier | `GET/POST/PUT /suppliers` | admin | 2/4 |
| Pembelian | `GET/POST /purchases`, `POST /purchases/{purchase}/post`, `POST /purchases/{purchase}/cancel` | admin | 4 |
| Pembayaran supplier | `POST /purchases/{purchase}/payments` | admin | 4 |
| Produksi | `GET/POST /production`, `POST /production/{batch}/reverse` | admin | 5 |
| Kasir | `GET /cashier`, `POST /cashier/checkout` | admin, cashier | 6 |
| Riwayat penjualan | `GET /cashier/history`, `GET /cashier/history/{sale}` | admin, cashier (batas akses) | 6 |
| Void/refund | `POST /sales/{sale}/void`, `POST /sales/{sale}/refund` (kondisional) | admin | 6 |
| Pengeluaran | `GET/POST /expenses`, `POST /expenses/{expense}/void` | admin | 7 |
| Kas | `GET/POST /cash-sessions`, `POST /cash-sessions/{session}/close` | admin; cashier jika diizinkan | 7 |
| Laporan | `GET /reports/sales`, `/inventory`, `/purchases`, `/finance`; export CSV | admin; kasir hanya transaksi sendiri | 7 |
| Lainnya | `GET /more` | admin, cashier | 1 |
| PWA | manifest/service worker | public | 8 (opsional) |

Route yang belum dibuat tidak boleh muncul sebagai menu palsu. Menu difilter role, tetapi route tetap dilindungi di server.

## Role-permission matrix

| Kemampuan | ADMIN | CASHIER |
|---|---|---|
| Dashboard ringkas | ya | ya (operasional) |
| Kasir/checkout | ya | ya |
| Lihat produk aktif | ya | ya |
| Lihat ketersediaan stok | ya | ya (read-only) |
| Ubah harga/produk/kategori | ya | tidak |
| Stok awal/adjustment/konsumsi | ya | tidak |
| Supplier/pembelian/pembayaran supplier | ya | tidak |
| Produksi | ya | tidak |
| Pengeluaran | ya | tidak |
| Penutupan kas | ya | sesuai kebijakan/config |
| Laporan penjualan | ya | riwayat sendiri |
| Laporan HPP/laba/keuangan | ya | tidak |
| Kelola pengguna/role | ya | tidak |
| Pengaturan | ya | tidak |
| Riwayat aktivitas | ya | tidak |
| Void/refund | ya | tidak (default) |

## Service boundaries

| Service | Tanggung jawab |
|---|---|
| `InventoryService` | opening balance, movement, adjustment, consumption, lock, reconciliation. |
| `SalesService` | checkout, invoice, snapshot, stock deduction, void/refund orchestration. |
| `PurchaseService` | draft/post/cancel, items, weighted average cost, supplier payment. |
| `ProductionService` | input/output batch, cost snapshot, reversal. |
| `PaymentService` | validasi alokasi, cash change, konfirmasi, split payment. |
| `FinanceService` | revenue, COGS, expense, estimated profit, cashflow, payable. |
| `CashSessionService` | open/close, expected cash, variance. |
| `ReportService` | query laporan terfilter dan agregasi. |

## Rencana pengujian

### Phase 1 wajib

| Test | Skenario |
|---|---|
| Authentication | login valid, password salah, akun nonaktif, logout, rate limit. |
| Authorization | admin akses pengguna; cashier 403; akses URL langsung; route aktif dilindungi. |
| Session | akun dinonaktifkan tidak dapat melanjutkan request; sesi diinvalidate. |
| User management | create, email unik, ubah role, nonaktifkan, tidak dapat menonaktifkan diri sendiri, minimal satu admin aktif. |
| Password | ganti password sendiri; password lama tidak ditampilkan. |
| Layout | halaman utama merespons 200; navigasi sesuai role; tidak ada menu terlarang. |
| Registration | pendaftaran publik tidak tersedia. |

### Phase lanjutan (ringkas)

- Phase 2: validasi produk, SKU, tracking mode, stock item product, konversi unit.
- Phase 3: opening balance, adjustment, consumption, stok negatif, konsistensi ledger, rekonsiliasi, role.
- Phase 4: draft vs posted, average cost, payment payable, reversal, price zero.
- Phase 5: batch multi-bahan, stok kurang, cost snapshot, reversal.
- Phase 6: cash/transfer/QRIS/split, cash change, idempotency, double submit, concurrency, snapshot, void.
- Phase 7: revenue vs COGS vs expense, HPP coverage, cash session variance, export authorization.
- Phase 8: security review, responsive 320px, MySQL staging, backup/restore documentation.

## Definition of Done per milestone

1. Perubahan file dilaporkan.
2. Migration/check dijalankan bila ada.
3. Formatter/static check dijalankan bila tersedia.
4. Feature/unit test relevan dijalankan dan hasilnya dilaporkan.
5. Route/middleware diperiksa.
6. Tidak ada fitur dummy/tombol tanpa fungsi.
7. Tidak ada klaim selesai untuk bagian yang belum diuji.
8. Risiko dan keputusan terbuka dicatat.

## Phase 1 scope (yang akan dikerjakan setelah risk review)

- Migrasi role/is_active, settings, activity_logs.
- Login/logout manual dengan Laravel session auth; rate limit.
- Middleware akun aktif + role.
- Policy user management.
- Layout mobile-first, bottom navigation, komponen dasar (button, input, card, badge, alert, empty state).
- Dashboard admin/cashier dengan data nyata minimal (belum ada angka dummy; gunakan empty state).
- CRUD pengguna minimum: daftar, tambah, edit nama/email/role, aktif/nonaktif, ubah password sendiri.
- Pengaturan dasar: nama warung, timezone tampilan, currency, feature flag aman.
- Command pembuatan admin pertama tanpa password default.
- Test authentication/authorization/user management.
- Dokumentasi Phase 1 dan README awal.

Di luar Phase 1: modul stok, produk, penjualan, pembelian, produksi, laporan keuangan.
