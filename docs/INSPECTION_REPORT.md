# DapurKita — Inspection Report (Phase 0)

Tanggal inspeksi: 2026-12-03  
Lokasi: `C:\Users\rieko\OneDrive\Dokumen\mamariesta\WarungKita`  
Mode: read-only; tidak ada file aplikasi diubah sebelum laporan ini dibuat.

## Lingkungan

| Item | Temuan |
|---|---|
| OS | Windows (MINGW64/MSYS bash), PHP_OS_FAMILY=Windows |
| Shell | MSYS2/Git Bash |
| PHP | 8.4.24 CLI, ZTS, Visual C++ 2022 x64 |
| Ekstensi PHP tersedia | bcmath, ctype, curl, dom, fileinfo, gd, intl, mbstring, mysqli, PDO, pdo_mysql, pdo_sqlite, openssl, sodium, tokenizer, xml, zip, dll. |
| Composer | 2.11.3, PHP 8.4.24 |
| Laravel | 13.45.0 |
| Node.js | v24.14.0 |
| NPM | 11.9.0 |
| Database aktif | SQLite (`.env`: `DB_CONNECTION=sqlite`) |
| MySQL/MariaDB CLI | Tidak ditemukan di PATH |
| Driver PDO | mysql, sqlite |
| Session/queue/cache | database/database/database |
| Timezone aplikasi | UTC |
| Git | Bukan repository Git (`fatal: not a git repository`) |

## Struktur proyek

Proyek adalah skeleton Laravel baru:

- `app/` hanya berisi `Controller.php`, `User.php`, `AppServiceProvider.php`.
- `routes/web.php` hanya route `/` ke `welcome`.
- Belum ada autentikasi, role, layout aplikasi, policy, service, request, atau modul DapurKita.
- `database/migrations` hanya tabel bawaan: users, cache, jobs. Belum ada tabel bisnis.
- `tests/` hanya contoh bawaan; `RefreshDatabase` belum diaktifkan di `tests/Pest.php`.
- Frontend: Vite 8, Tailwind CSS 4, plugin font Bunny, `resources/css/app.css` minimal.
- `laravel/boost` sudah ada di `require-dev`, `boost.json` sudah ada.
- `.env` dan `.env.example` ada; `.env` tidak diubah. Tidak ada secret yang dicetak.
- `database/database.sqlite` ada.
- Folder `docs/` belum ada sebelum Phase 0.

## Dependensi utama

- Backend: Laravel Framework 13.45.0, PHP ^8.3.
- Testing: Pest 5.3, Pest Laravel plugin, Mockery, Collision.
- Tooling: Laravel Pint, Pail, Boost.
- Frontend: Tailwind CSS 4, Vite 8, `laravel-vite-plugin`, `@tailwindcss/vite`.

## Kesesuaian dengan target arsitektur

| Target | Status |
|---|---|
| Monolithic Laravel | Sesuai. |
| Blade + Tailwind + Alpine | Blade/Tailwind tersedia; Alpine belum terpasang di `package.json`. Perlu ditambahkan saat ada interaksi UI yang membutuhkan, dengan alasan. |
| Chart.js | Belum ada; ditambahkan saat laporan grafik benar-benar dibuat. |
| MySQL | Driver PHP tersedia, tetapi server/CLI belum tersedia/terverifikasi. |
| Mobile-first | Skeleton belum memiliki layout aplikasi; akan dibuat Phase 1. |
| Auth/role | Belum ada. |
| Test DB terpisah | Belum dikonfigurasi; akan diaktifkan Phase 1. |

## Risiko awal

1. **MySQL belum terverifikasi.** Migration harus portabel; uji konkurensi MySQL harus ditunda sampai instance tersedia. Jangan mengklaim sudah diuji MySQL.
2. **Tanpa Git.** Tidak ada riwayat/rollback. Jangan melakukan reset atau perubahan destruktif. Inisialisasi Git memerlukan izin.
3. **Laravel 13 masih baru.** Gunakan API yang tersedia di 13.45; jangan menyalin asumsi versi lama. Boost sudah terpasang dan akan diperbarui/dibaca ulang sebelum coding.
4. **Database SQLite aktif.** SQLite berguna untuk development/test, tetapi perilaku locking/constraint berbeda dari MySQL. Jangan memakai fitur MySQL-only di migration.
5. **`tests/Pest.php` belum memakai RefreshDatabase.** Test database harus diarahkan ke SQLite test/in-memory dan tidak menyentuh database pengguna.
6. **Folder berada di OneDrive.** Sinkronisasi dapat memengaruhi performa/IO; tidak menghalangi pengembangan.
7. **Timezone UTC vs Asia/Jakarta.** Butuh satu konfigurasi bisnis eksplisit; jangan mencampur timestamp lokal dan UTC.
8. **Tidak boleh ada data contoh yang tampak nyata.** Seeder produksi tidak boleh mengisi harga/stok asli; data demo harus terpisah dan berlabel.

## Kesimpulan inspeksi

Repository adalah proyek Laravel baru yang sehat untuk fondasi DapurKita. Tidak ada modul bisnis yang perlu diaudit/digunakan ulang karena belum ada. Phase 1 dapat dimulai setelah dokumen desain, risk review, dan pembaruan Boost selesai. Tidak ada file pengguna yang dihapus atau ditimpa pada inspeksi.
