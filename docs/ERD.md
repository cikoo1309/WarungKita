# DapurKita — Final ERD (Phase 0)

Status: rancangan final untuk migrasi bertahap. Nama tabel/kolom dapat disesuaikan saat implementasi hanya jika ada alasan teknis yang dicatat; relasi dan aturan integritas tidak boleh dilanggar.

## Prinsip skema

- Uang: `DECIMAL(18,2)`; unit cost per base unit: `DECIMAL(20,6)`; kuantitas: `DECIMAL(18,4)`.
- Tidak memakai `FLOAT`/`DOUBLE` untuk uang.
- `stock_items.current_stock` adalah cache saldo; sumber audit adalah `stock_movements`.
- Movement append-only; koreksi lewat reversal/adjustment.
- Snapshot disimpan pada detail transaksi (nama, SKU, harga, unit cost, faktor konversi) agar perubahan master tidak mengubah histori.
- Foreign key `RESTRICT` untuk data berhistori; `CASCADE` hanya untuk detail yang tidak boleh hidup tanpa header dan tidak pernah dihapus setelah posted.
- Soft delete tidak dipakai untuk transaksi. Master data memakai `is_active`/`archived_at`.
- Tidak ada tabel yang dibuat hanya untuk kelengkapan. Tabel refund supplier/penjualan dibuat hanya jika fitur diaktifkan setelah konfirmasi.

## Diagram relasi inti

```mermaid
erDiagram
  USERS ||--o{ SALES : creates
  USERS ||--o{ PURCHASES : creates
  USERS ||--o{ STOCK_MOVEMENTS : records
  USERS ||--o{ EXPENSES : records
  USERS ||--o{ PRODUCTION_BATCHES : creates
  USERS ||--o{ CASH_SESSIONS : opens
  USERS ||--o{ ACTIVITY_LOGS : acts
  USERS ||--o{ IDEMPOTENCY_RECORDS : owns

  CATEGORIES ||--o{ PRODUCTS : contains
  STOCK_ITEMS ||--o{ STOCK_ITEM_UNITS : has
  STOCK_ITEMS ||--o| PRODUCTS : finished_goods_for
  STOCK_ITEMS ||--o{ STOCK_MOVEMENTS : ledger
  STOCK_ITEMS ||--o{ PURCHASE_ITEMS : purchased
  STOCK_ITEMS ||--o{ PRODUCTION_CONSUMPTIONS : consumed

  SUPPLIERS ||--o{ PURCHASES : supplies
  PURCHASES ||--o{ PURCHASE_ITEMS : has
  PURCHASES ||--o{ PURCHASE_PAYMENTS : paid_by
  PURCHASE_PAYMENTS ||--o{ PURCHASE_PAYMENT_REVERSALS : reversed_by

  SALES ||--o{ SALE_ITEMS : has
  SALES ||--o{ PAYMENTS : paid_by
  SALES ||--o{ SALE_REFUNDS : refunded_by
  SALE_REFUNDS ||--o{ REFUND_PAYMENTS : paid_by
  PRODUCTS ||--o{ SALE_ITEMS : sold_as

  PRODUCTS ||--o{ PRODUCTION_BATCHES : output
  PRODUCTION_BATCHES ||--o{ PRODUCTION_CONSUMPTIONS : uses

  CASH_SESSIONS ||--o{ PAYMENTS : contains_cash
  CASH_SESSIONS ||--o{ PURCHASE_PAYMENTS : contains_cash
  CASH_SESSIONS ||--o{ EXPENSES : contains_cash
  CASH_SESSIONS ||--o{ REFUND_PAYMENTS : contains_cash

  EXPENSE_CATEGORIES ||--o{ EXPENSES : classifies
```

## Tabel dan aturan relasi

### Fase 1

| Tabel | Relasi/inti | Aturan |
|---|---|---|
| `users` | Punya banyak sales/purchases/movements/expenses/batches/cash_sessions/activity_logs. | `email` unik, `role` admin/cashier, `is_active`; akun nonaktif tidak bisa login/request. |
| `settings` | Key-value. | `key` unik; nilai bukan secret; timezone/currency/feature flags. |
| `activity_logs` | `user_id` nullable. | Append-only audit; metadata aman tanpa password/token. |

### Master data

| Tabel | Relasi/inti | Aturan |
|---|---|---|
| `categories` | hasMany products. | Nama unik; nonaktif tidak muncul untuk produk baru. |
| `stock_items` | hasMany stock_item_units, stock_movements; hasOne product (jika tipe product). | `type` product/ingredient; `base_unit`; saldo >= 0; `average_unit_cost` nullable jika unknown. |
| `stock_item_units` | belongsTo stock_item. | `conversion_factor_to_base > 0`; satu base unit per item; unit_code unik per item. |
| `products` | belongsTo category; belongsTo stock_item (nullable); hasMany sale_items; hasMany production_batches. | `stock_item_id` unik bila diisi; `finished_stock` wajib stock item product; `is_active` dan `is_available`; SKU unik bila diisi. |
| `suppliers` | hasMany purchases. | Nonaktif, tidak dihapus permanen jika punya histori. |

### Pembelian

| Tabel | Relasi/inti | Aturan |
|---|---|---|
| `purchases` | belongsTo supplier (nullable), user; hasMany items/payments. | Status draft/posted/cancelled; posting atomik; invoice unik; draft tidak mengubah stok. |
| `purchase_items` | belongsTo purchase, stock_item. | Snapshot qty/unit/conversion/base qty/unit cost/subtotal; harga nol default ditolak. |
| `purchase_payments` | belongsTo purchase, user, cash_session (nullable); hasMany reversals. | Total pembayaran valid <= total purchase; non-cash butuh konfirmasi; cash butuh session jika modul aktif. |
| `purchase_payment_reversals` | belongsTo purchase_payment, user, cash_session (nullable). | Reversal append-only; tidak menghapus pembayaran asli. |

### Penjualan dan pembayaran

| Tabel | Relasi/inti | Aturan |
|---|---|---|
| `sales` | belongsTo user; hasMany sale_items, payments, refunds. | Invoice unik; idempotency; status completed/void/refunded; void/refund tidak menghapus data. |
| `sale_items` | belongsTo sale, product (nullable). | Snapshot nama/SKU/harga/qty/diskon/unit cost/cogs_status/tracking mode. |
| `payments` | belongsTo sale, user, cash_session (nullable). | Metode cash/bank_transfer/qris; alokasi > 0; total alokasi = total sale; kembalian server-side; konfirmasi manual tersimpan. |
| `sale_refunds` | belongsTo sale, user; hasMany refund_payments. | Fitur nonaktif default; full refund saja; tidak otomatis mengembalikan stok yang tidak layak jual. |
| `refund_payments` | belongsTo sale_refund, user, cash_session (nullable). | Uang keluar tercatat terpisah dari status refund. |

### Inventaris

| Tabel | Relasi/inti | Aturan |
|---|---|---|
| `stock_movements` | belongsTo stock_item, user. | Append-only; quantity_delta bertanda; balance_before/after; unit cost snapshot; reference_type/id; reason/notes. |
| `production_batches` | belongsTo product, output stock_item, user; hasMany consumptions. | Posted/reversed; output qty > 0; minimal satu bahan; cost snapshot; reversal tidak boleh membuat saldo negatif. |
| `production_consumptions` | belongsTo batch, ingredient stock_item. | Qty/unit/conversion/base qty/unit cost/line cost; semua ingredient aktif. |

### Kas dan expense

| Tabel | Relasi/inti | Aturan |
|---|---|---|
| `expense_categories` | hasMany expenses. | Dapat dikelola admin; nama unik. |
| `expenses` | belongsTo category, user, cash_session (nullable). | Nominal > 0; keterangan wajib; dicatat saat dibayar; void/reversal diaudit. |
| `cash_sessions` | belongsTo opener/closer; hasMany cash payments/expenses/supplier payments/refunds. | Satu open per laci; expected/count/difference; closed tidak diedit langsung. |

### Idempotency

| Tabel | Relasi/inti | Aturan |
|---|---|---|
| `idempotency_records` | belongsTo user. | Unique `(user_id, action, key)`; `request_hash`; response id/payload; retry mengembalikan hasil sama. |

## Tabel kondisional (tidak dibuat sebelum fitur disetujui)

- `sale_refunds`, `refund_payments`: hanya jika Q-005 dikonfirmasi dan refund diaktifkan.
- `purchase_payment_reversals`: dibuat bersama fitur pembayaran supplier; jika pembayaran supplier tidak diaktifkan, tabel tidak diperlukan.
- `inventory_adjustments`: tidak dibuat; adjustment memakai `stock_movements` dengan tipe/reason yang eksplisit. Jika kelak butuh header multi-baris dengan approval, baru dipertimbangkan.

## Aturan integritas lintas tabel

1. `products.stock_item_id` hanya boleh menunjuk stock item `type=product` dan unik (one-to-one).
2. `purchase_items` dan `production_consumptions` menyimpan snapshot conversion factor; perubahan `stock_item_units` tidak mengubah histori.
3. `stock_movements.balance_after = balance_before + quantity_delta`; `balance_before` harus sama dengan saldo terakhir item saat transaksi.
4. `current_stock` hanya diubah bersama movement dalam satu database transaction dan row lock.
5. `sales.total_amount = subtotal - discount_amount`; `sum(payments.amount) = sales.total_amount` pada checkout.
6. `purchases.total = sum(purchase_items.subtotal)`; `sum(valid purchase_payments.amount) <= purchases.total`.
7. `sales.sale_items` snapshot tidak berubah saat produk/harga berubah.
8. `cogs_status` dihitung saat penjualan; produk tanpa biaya valid menjadi `unknown`, bukan nol.
9. `cash_sessions` hanya menerima payment/expense/refund tunai; QRIS/transfer tidak memengaruhi expected cash.
10. Activity log tidak boleh memuat password, token sesi, atau secret.
