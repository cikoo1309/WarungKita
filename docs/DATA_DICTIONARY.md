# DapurKita — Data Dictionary (Phase 0)

Tipe mengikuti MySQL/portable Laravel schema. Untuk SQLite, tipe mengikuti affinity; validasi bisnis tetap di service dan Form Request.

## Konvensi

- `id`: `BIGINT UNSIGNED` primary key.
- `*_id`: foreign key `BIGINT UNSIGNED`; aturan delete dicatat per tabel.
- Uang: `DECIMAL(18,2)`; unit cost per base: `DECIMAL(20,6)`; kuantitas: `DECIMAL(18,4)`.
- `timestamps`: `created_at`, `updated_at` nullable. Tabel append-only memakai `created_at` saja bila sesuai.
- Enum disimpan sebagai string dengan cast PHP Enum; nilai valid dijaga Form Request/service.
- `is_*`: `BOOLEAN` default sesuai aturan.
- `notes`/`description`: `TEXT` nullable.
- `metadata`: `JSON` nullable, hanya data aman.

## Fase 1

### users

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| name | string(255) | tidak | — | Nama orang |
| email | string(255) | tidak | — | Unik; login |
| email_verified_at | timestamp | ya | null | Bawaan Laravel |
| password | string(255) | tidak | — | Hash |
| role | string(20) | tidak | cashier | admin/cashier |
| is_active | boolean | tidak | true | Akun nonaktif ditolak |
| remember_token | string(100) | ya | null | Bawaan |
| timestamps | timestamp | ya | null | — |

Index: unique(email), index(role), index(is_active).

### settings

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| key | string(100) | tidak | — | Unik |
| value | text | ya | null | Bukan secret |
| type | string(20) | tidak | string | string/integer/boolean/json |
| group | string(50) | tidak | general | business/features |
| timestamps | timestamp | ya | null | — |

### activity_logs

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| user_id | bigint unsigned | ya | null | FK users nullOnDelete |
| action | string(100) | tidak | — | Contoh: user.updated |
| subject_type | string(255) | ya | null | Morph type |
| subject_id | bigint unsigned | ya | null | Morph id |
| description | text | tidak | — | Bahasa manusia |
| metadata | json | ya | null | Tanpa secret |
| created_at | timestamp | ya | null | Append-only |

Index: (user_id, created_at), (subject_type, subject_id), action.

## Master data

### categories

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| name | string(100) | tidak | — | Unik |
| sort_order | integer | tidak | 0 | Urutan tampil |
| is_active | boolean | tidak | true | Nonaktif tidak untuk produk baru |
| timestamps | timestamp | ya | null | — |

### stock_items

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| name | string(150) | tidak | — | — |
| type | string(20) | tidak | — | product/ingredient |
| base_unit | string(20) | tidak | — | g/ml/pcs/dll |
| current_stock | decimal(18,4) | tidak | 0 | Cache; >= 0 |
| minimum_stock | decimal(18,4) | tidak | 0 | Ambang menipis |
| average_unit_cost | decimal(20,6) | ya | null | Null = belum diketahui |
| is_active | boolean | tidak | true | — |
| timestamps | timestamp | ya | null | — |

Index: type, is_active, name.

### stock_item_units

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| stock_item_id | bigint unsigned | tidak | — | FK stock_items restrict |
| unit_code | string(20) | tidak | — | Unik per item |
| unit_label | string(50) | tidak | — | Tampilan |
| conversion_factor_to_base | decimal(18,4) | tidak | — | > 0 |
| is_base_unit | boolean | tidak | false | Satu per item (validasi app) |
| is_active | boolean | tidak | true | — |
| timestamps | timestamp | ya | null | — |

Unique: (stock_item_id, unit_code). Index: stock_item_id, is_active.

### products

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| category_id | bigint unsigned | tidak | — | FK categories restrict |
| stock_item_id | bigint unsigned | ya | null | FK stock_items restrict; unik bila diisi |
| sku | string(50) | ya | null | Unik bila diisi |
| name | string(150) | tidak | — | — |
| description | text | ya | null | — |
| selling_price | decimal(18,2) | tidak | 0 | >= 0 |
| image_path | string(255) | ya | null | Path storage |
| stock_tracking_mode | string(30) | tidak | — | finished_stock/manual_materials/not_tracked |
| is_active | boolean | tidak | true | Arsip/nonaktif |
| is_available | boolean | tidak | true | Ketersediaan jual |
| timestamps | timestamp | ya | null | — |

Unique: sku, stock_item_id. Index: category_id, is_active, is_available, stock_tracking_mode, name.

### suppliers

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| name | string(150) | tidak | — | — |
| phone | string(30) | ya | null | — |
| address | text | ya | null | — |
| notes | text | ya | null | — |
| is_active | boolean | tidak | true | — |
| timestamps | timestamp | ya | null | — |

## Pembelian

### purchases

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| supplier_id | bigint unsigned | ya | null | FK suppliers restrict |
| user_id | bigint unsigned | tidak | — | FK users restrict; pembuat |
| invoice_number | string(50) | tidak | — | Unik |
| status | string(20) | tidak | draft | draft/posted/cancelled |
| purchased_at | datetime | tidak | — | Waktu bisnis |
| subtotal | decimal(18,2) | tidak | 0 | Dari item |
| total_amount | decimal(18,2) | tidak | 0 | = subtotal |
| notes | text | ya | null | — |
| posted_at | datetime | ya | null | — |
| cancelled_at | datetime | ya | null | — |
| cancellation_reason | text | ya | null | Wajib saat cancel |
| timestamps | timestamp | ya | null | — |

Index: status, purchased_at, supplier_id, user_id, invoice.

### purchase_items

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| purchase_id | bigint unsigned | tidak | — | FK purchases restrict |
| stock_item_id | bigint unsigned | tidak | — | FK stock_items restrict |
| input_quantity | decimal(18,4) | tidak | — | > 0 |
| input_unit_code | string(20) | tidak | — | Snapshot |
| conversion_factor_to_base | decimal(18,4) | tidak | — | Snapshot > 0 |
| base_quantity | decimal(18,4) | tidak | — | qty * factor |
| unit_cost_input | decimal(18,2) | tidak | — | Harga per unit input |
| unit_cost_per_base | decimal(20,6) | tidak | — | Biaya per base |
| subtotal | decimal(18,2) | tidak | — | qty * unit_cost_input |
| timestamps | timestamp | ya | null | — |

### purchase_payments

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| purchase_id | bigint unsigned | tidak | — | FK purchases restrict |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| cash_session_id | bigint unsigned | ya | null | FK cash_sessions restrict; wajib jika cash & fitur aktif |
| method | string(20) | tidak | — | cash/bank_transfer/qris |
| amount | decimal(18,2) | tidak | — | > 0 |
| paid_at | datetime | tidak | — | — |
| reference_number | string(100) | ya | null | — |
| confirmation_status | string(20) | tidak | confirmed | pending/confirmed/reversed |
| confirmed_by | bigint unsigned | ya | null | FK users restrict |
| confirmed_at | datetime | ya | null | — |
| notes | text | ya | null | — |
| timestamps | timestamp | ya | null | — |

### purchase_payment_reversals

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| purchase_payment_id | bigint unsigned | tidak | — | FK restrict |
| reversed_by | bigint unsigned | tidak | — | FK users restrict |
| cash_session_id | bigint unsigned | ya | null | FK cash_sessions restrict |
| amount | decimal(18,2) | tidak | — | > 0 |
| reason | text | tidak | — | Wajib |
| reversed_at | datetime | tidak | — | — |
| timestamps | timestamp | ya | null | — |

## Penjualan

### sales

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| invoice_number | string(50) | tidak | — | Unik |
| subtotal | decimal(18,2) | tidak | 0 | Server |
| discount_amount | decimal(18,2) | tidak | 0 | Default 0 |
| total_amount | decimal(18,2) | tidak | 0 | subtotal - diskon |
| status | string(20) | tidak | completed | completed/void/refunded |
| sold_at | datetime | tidak | — | Waktu bisnis |
| idempotency_key | string(100) | ya | null | Unik bila diisi; dikelola record |
| notes | text | ya | null | — |
| voided_at | datetime | ya | null | — |
| voided_by | bigint unsigned | ya | null | FK users restrict |
| void_reason | text | ya | null | Wajib saat void |
| timestamps | timestamp | ya | null | — |

Index: sold_at, status, user_id, invoice.

### sale_items

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| sale_id | bigint unsigned | tidak | — | FK sales restrict |
| product_id | bigint unsigned | ya | null | FK products restrict |
| product_name | string(150) | tidak | — | Snapshot |
| product_sku | string(50) | ya | null | Snapshot |
| stock_tracking_mode | string(30) | tidak | — | Snapshot |
| quantity | decimal(18,4) | tidak | — | > 0 |
| unit_price | decimal(18,2) | tidak | — | Snapshot server |
| discount_amount | decimal(18,2) | tidak | 0 | Alokasi |
| subtotal | decimal(18,2) | tidak | — | qty*price-diskon |
| unit_cost_snapshot | decimal(20,6) | ya | null | Bila diketahui |
| cogs_status | string(20) | tidak | unknown | known/estimated/unknown |
| timestamps | timestamp | ya | null | — |

### payments

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| sale_id | bigint unsigned | tidak | — | FK sales restrict |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| cash_session_id | bigint unsigned | ya | null | FK cash_sessions restrict |
| method | string(20) | tidak | — | cash/bank_transfer/qris |
| amount | decimal(18,2) | tidak | — | > 0 |
| amount_received | decimal(18,2) | ya | null | Khusus cash |
| change_amount | decimal(18,2) | ya | null | Server |
| reference_number | string(100) | ya | null | Non-cash opsional |
| confirmation_status | string(20) | tidak | confirmed | pending/confirmed/reversed |
| confirmed_by | bigint unsigned | ya | null | FK users restrict |
| confirmed_at | datetime | ya | null | — |
| paid_at | datetime | tidak | — | — |
| timestamps | timestamp | ya | null | — |

### sale_refunds (kondisional)

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| sale_id | bigint unsigned | tidak | — | FK sales restrict |
| refunded_by | bigint unsigned | tidak | — | FK users restrict |
| amount | decimal(18,2) | tidak | — | Full refund |
| reason | text | tidak | — | Wajib |
| stock_returned | boolean | tidak | false | Barang kembali & layak jual |
| refunded_at | datetime | tidak | — | — |
| notes | text | ya | null | — |
| timestamps | timestamp | ya | null | — |

### refund_payments (kondisional)

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| sale_refund_id | bigint unsigned | tidak | — | FK restrict |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| cash_session_id | bigint unsigned | ya | null | FK restrict |
| method | string(20) | tidak | — | cash/bank_transfer/qris |
| amount | decimal(18,2) | tidak | — | > 0 |
| reference_number | string(100) | ya | null | — |
| confirmed_at | datetime | ya | null | Konfirmasi manual |
| paid_at | datetime | tidak | — | — |
| timestamps | timestamp | ya | null | — |

## Inventaris

### stock_movements

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| stock_item_id | bigint unsigned | tidak | — | FK stock_items restrict |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| movement_type | string(30) | tidak | — | opening_balance/purchase/sale/... |
| quantity_delta | decimal(18,4) | tidak | — | Bertanda; != 0 |
| balance_before | decimal(18,4) | tidak | — | Audit |
| balance_after | decimal(18,4) | tidak | — | >= 0 |
| unit_cost_snapshot | decimal(20,6) | ya | null | Bila relevan |
| reason_code | string(40) | ya | null | stock_count_correction/dll |
| notes | text | ya | null | Wajib untuk other |
| reference_type | string(100) | ya | null | Morph type |
| reference_id | bigint unsigned | ya | null | Morph id |
| created_at | timestamp | ya | null | Append-only |

Index: (stock_item_id, created_at), movement_type, (reference_type, reference_id), user_id.

### production_batches

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| product_id | bigint unsigned | tidak | — | FK products restrict; output |
| output_stock_item_id | bigint unsigned | tidak | — | FK stock_items restrict |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| quantity_produced | decimal(18,4) | tidak | — | > 0 |
| status | string(20) | tidak | posted | posted/reversed |
| produced_at | datetime | tidak | — | — |
| total_material_cost | decimal(18,2) | ya | null | Known cost |
| estimated_unit_cost | decimal(20,6) | ya | null | Cost/qty |
| cost_status | string(20) | tidak | unknown | known/estimated/unknown |
| notes | text | ya | null | — |
| reversed_at | datetime | ya | null | — |
| reversed_by | bigint unsigned | ya | null | FK users restrict |
| reversal_reason | text | ya | null | Wajib saat reversal |
| timestamps | timestamp | ya | null | — |

### production_consumptions

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| production_batch_id | bigint unsigned | tidak | — | FK restrict |
| ingredient_stock_item_id | bigint unsigned | tidak | — | FK stock_items restrict |
| input_quantity | decimal(18,4) | tidak | — | > 0 |
| input_unit_code | string(20) | tidak | — | Snapshot |
| conversion_factor_to_base | decimal(18,4) | tidak | — | Snapshot |
| base_quantity | decimal(18,4) | tidak | — | — |
| unit_cost_snapshot | decimal(20,6) | ya | null | Null = unknown |
| line_cost | decimal(18,2) | ya | null | Null = unknown |
| timestamps | timestamp | ya | null | — |

## Kas dan expense

### expense_categories

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| name | string(100) | tidak | — | Unik |
| is_active | boolean | tidak | true | — |
| timestamps | timestamp | ya | null | — |

### expenses

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| expense_category_id | bigint unsigned | tidak | — | FK restrict |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| cash_session_id | bigint unsigned | ya | null | FK cash_sessions restrict |
| description | text | tidak | — | Wajib |
| amount | decimal(18,2) | tidak | — | > 0 |
| expense_date | date | tidak | — | Tanggal bisnis |
| paid_at | datetime | tidak | — | Expense dibayar |
| payment_method | string(20) | tidak | — | cash/bank_transfer/qris |
| status | string(20) | tidak | posted | posted/void |
| voided_at | datetime | ya | null | — |
| voided_by | bigint unsigned | ya | null | FK users restrict |
| void_reason | text | ya | null | Wajib |
| notes | text | ya | null | — |
| timestamps | timestamp | ya | null | — |

### cash_sessions

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| opened_by | bigint unsigned | tidak | — | FK users restrict |
| opened_at | datetime | tidak | — | — |
| opening_cash | decimal(18,2) | tidak | 0 | — |
| status | string(20) | tidak | open | open/closed |
| closed_by | bigint unsigned | ya | null | FK users restrict |
| closed_at | datetime | ya | null | — |
| expected_cash_at_close | decimal(18,2) | ya | null | — |
| counted_cash | decimal(18,2) | ya | null | — |
| cash_difference | decimal(18,2) | ya | null | counted - expected |
| notes | text | ya | null | Wajib jika selisih != 0 |
| timestamps | timestamp | ya | null | — |

## Idempotency

### idempotency_records

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| id | bigint unsigned | tidak | auto | PK |
| user_id | bigint unsigned | tidak | — | FK users restrict |
| action | string(50) | tidak | — | contoh: sale.checkout |
| key | string(100) | tidak | — | Dari client |
| request_hash | string(64) | tidak | — | SHA-256 payload relevan |
| response_type | string(50) | ya | null | contoh: sale |
| response_id | bigint unsigned | ya | null | ID hasil |
| response_payload | json | ya | null | Data aman untuk retry |
| timestamps | timestamp | ya | null | — |

Unique: (user_id, action, key). Index: (response_type, response_id).
