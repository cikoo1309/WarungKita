# DapurKita — Security Review Phase 8

Tanggal review: 2026-12-05. Review ini berbasis kode dan test lokal, bukan penetration test profesional.

## Kontrol yang sudah ada

- Login session Laravel dengan rate limit `5` percobaan per menit per kombinasi email/IP.
- Password disimpan sebagai hash dan tidak ditampilkan kembali.
- Middleware `auth`, `active`, dan `role:admin` pada route bisnis.
- Form Request untuk validasi dan otorisasi aksi sensitif.
- CSRF protection pada seluruh form web state-changing.
- Session driver database; konfigurasi cookie HttpOnly dan SameSite default aman.
- Upload foto produk dibatasi `image`, MIME `jpg/jpeg/png/webp`, dan maksimal 2 MB; nama file dibuat sistem.
- Query memakai Eloquent/parameter binding; tidak ditemukan interpolasi SQL dari input pengguna.
- Blade memakai escaping default; tidak ditemukan penggunaan `{!! !!}` untuk input pengguna.
- Activity log append-only untuk aksi penting.
- Feature flag modul berisiko tetap default nonaktif (`cash_sessions`, refund, diskon, multi-drawer).
- Export laporan dibatasi `role:admin`.
- `composer audit` tidak menemukan security advisory pada dependency saat review.

## Perbaikan Phase 8

- Menambahkan middleware `SecurityHeaders` pada grup `web`:
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - `Strict-Transport-Security` hanya untuk request HTTPS.
- Menambahkan validasi parameter periode laporan/pengeluaran agar tanggal tidak valid ditolak dengan pesan validasi, bukan error server.
- Menambahkan test otorisasi route sensitif dan header keamanan.

## Risiko residual

| Risiko | Status | Tindakan |
|---|---|---|
| MySQL produksi belum diverifikasi | Terbuka (Q-009) | Uji migration, constraint, dan locking di staging MySQL sebelum go-live. |
| HTTPS/HSTS bergantung konfigurasi server | Sebagian | Aktifkan HTTPS dan HSTS di web server; aplikasi mengirim HSTS untuk request secure. |
| CSP belum diterapkan | Terbuka | Aplikasi memakai inline script POS/receipt. Terapkan CSP bertahap setelah inline script dipindahkan atau diberi nonce. |
| Audit login gagal belum terpisah | Terbuka | Log Laravel dan rate limit sudah ada; tambahkan audit keamanan jika diperlukan. |
| Backup produksi belum diuji | Terbuka | Ikuti `docs/BACKUP_RESTORE.md` dan catat hasil restore test. |
| PWA/offline tidak tersedia | Diterima (Q-011) | Jangan klaim dukungan offline. |
| Refund penjualan belum aktif | Diterima (Q-005) | Hanya void dengan alasan yang tersedia. |
| Satu sesi kas aktif | Diterima (Q-003) | Multi-shift menunggu keputusan produk. |

## Catatan deployment

- `APP_DEBUG=false` dan `APP_ENV=production` wajib.
- Kredensial hanya dari secret store atau `.env` dengan permission terbatas.
- Document root harus `public/`.
- File `.env`, `.git`, log, dan backup tidak boleh dapat diakses publik.
- Session encryption dan secure cookie wajib untuk HTTPS produksi.
- Jangan menyimpan password default production.

## Verifikasi

```bash
composer audit
php artisan test --compact
php artisan route:list --middleware=web
```

Test keamanan mencakup header, tamu yang diarahkan ke login, kasir yang mendapat 403 pada route admin, validasi periode, dan export admin.
