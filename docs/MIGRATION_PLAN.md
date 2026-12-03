# DapurKita — Migration Plan (Phase 0)

Tujuan: urutan migration yang tidak melanggar foreign key dan memungkinkan pengujian bertahap. Tidak ada `migrate:fresh`, drop database, atau reset data pengguna tanpa persetujuan eksplisit.

## Baseline yang sudah ada

Yang sudah ada di skeleton dan tidak dibuat ulang:

1. `0001_01_01_000000_create_users_table.php`
2. `0001_01_01_000001_create_cache_table.php`
3. `0001_01_01_000002_create_jobs_table.php`

`users` akan diperluas, bukan dibuat ulang.

## Urutan migration final

### Phase 1 — Foundation

| Urutan | Migration | Tabel/aksi | Dependensi |
|---|---|---|---|
| 1 | `add_role_and_is_active_to_users_table` | Tambah `role`, `is_active`; index. | users |
| 2 | `create_settings_table` | `settings` | — |
| 3 | `create_activity_logs_table` | `activity_logs` | users |

### Phase 2 — Master data dan opening stock

| Urutan | Migration | Tabel/aksi | Dependensi |
|---|---|---|---|
| 4 | `create_categories_table` | `categories` | — |
| 5 | `create_stock_items_table` | `stock_items` | — |
| 6 | `create_stock_item_units_table` | `stock_item_units` | stock_items |
| 7 | `create_suppliers_table` | `suppliers` | — |
| 8 | `create_products_table` | `products` | categories, stock_items |

Opening balance tidak memerlukan tabel baru; memakai `stock_movements` Phase 3. Karena Phase 2 membutuhkan movement untuk stok awal, Phase 3 `stock_movements` harus dibuat sebelum data opening balance diinput.

### Phase 3 — Inventory core

| Urutan | Migration | Tabel/aksi | Dependensi |
|---|---|---|---|
| 9 | `create_stock_movements_table` | `stock_movements` | stock_items, users |

Catatan: Phase 2 boleh membuat master data, tetapi input stok awal baru dilakukan setelah Phase 3 siap.

### Phase 4 — Purchasing dan pembayaran supplier

| Urutan | Migration | Tabel/aksi | Dependensi |
|---|---|---|---|
| 10 | `create_cash_sessions_table` | `cash_sessions` | users |
| 11 | `create_purchases_table` | `purchases` | suppliers, users |
| 12 | `create_purchase_items_table` | `purchase_items` | purchases, stock_items |
| 13 | `create_purchase_payments_table` | `purchase_payments` | purchases, users, cash_sessions |
| 14 | `create_purchase_payment_reversals_table` | `purchase_payment_reversals` | purchase_payments, users, cash_sessions |

`cash_sessions` dibuat lebih awal karena tabel pembayaran membutuhkan FK. Fitur penutupan kas tetap nonaktif sampai Phase 7 dan sampai Q-003 dikonfirmasi.

### Phase 5 — Production manual

| Urutan | Migration | Tabel/aksi | Dependensi |
|---|---|---|---|
| 15 | `create_production_batches_table` | `production_batches` | products, stock_items, users |
| 16 | `create_production_consumptions_table` | `production_consumptions` | production_batches, stock_items |

### Phase 6 — Point of Sale

| Urutan | Migration | Tabel/aksi | Dependensi |
|---|---|---|---|
| 17 | `create_idempotency_records_table` | `idempotency_records` | users |
| 18 | `create_sales_table` | `sales` | users |
| 19 | `create_sale_items_table` | `sale_items` | sales, products |
| 20 | `create_payments_table` | `payments` | sales, users, cash_sessions |

### Phase 7 — Expense, cash session, finance, reports

| Urutan | Migration | Tabel/aksi | Dependensi |
|---|---|---|---|
| 21 | `create_expense_categories_table` | `expense_categories` | — |
| 22 | `create_expenses_table` | `expenses` | expense_categories, users, cash_sessions |

Tidak ada tabel laporan khusus; laporan memakai agregasi dari tabel transaksi.

### Kondisional, belum dijalankan

| Migration | Syarat |
|---|---|
| `create_sale_refunds_table` | Q-005 dikonfirmasi dan `features.sale_refunds` diaktifkan. |
| `create_refund_payments_table` | Refund penjualan diaktifkan. |
| `create_inventory_adjustments_table` | Hanya jika dibutuhkan header adjustment multi-baris; default tidak. |

## Aturan eksekusi migration

1. Periksa status migration dengan `php artisan migrate:status` sebelum dan sesudah.
2. Jangan menjalankan `migrate:fresh` atau menghapus `database/database.sqlite`.
3. Migration harus reversible, tetapi rollback data bisnis tidak boleh diandalkan sebagai pemulihan; gunakan backup.
4. Uji migration di SQLite test/in-memory dan, saat tersedia, MySQL staging.
5. Jangan mengandalkan constraint database saja; service tetap memvalidasi stok, pembayaran, total, dan status.
6. Foreign key yang berpotensi menghambat histori memakai `restrictOnDelete`.
7. Index ditambahkan berdasarkan query nyata: tanggal, status, invoice, user, stock item, dan filter laporan.
8. Unique constraint penting: `users.email`, `settings.key`, `categories.name`, `products.sku`, `products.stock_item_id`, `purchases.invoice_number`, `sales.invoice_number`, `idempotency_records(user_id, action, key)`, `stock_item_units(stock_item_id, unit_code)`.
9. Snapshot kolom pada detail transaksi wajib ada sejak migration, bukan ditambahkan setelah data berjalan.
10. Untuk MySQL, verifikasi `DECIMAL`, FK, index, dan locking. Untuk SQLite, validasi perilaku test dan jangan mengklaim perilaku MySQL sudah teruji.
