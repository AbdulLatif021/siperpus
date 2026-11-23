# SIPERPUS

SIPERPUS (Sistem Informasi Perpustakaan Berbasis Web) adalah aplikasi perpustakaan dengan role Admin, Petugas, dan Anggota. Aplikasi menggunakan Laravel, Blade, Tailwind CSS, Laravel Sanctum, dan SQLite.

## Fitur

- Manajemen kategori, buku, eksemplar, anggota, akun, dan hak akses.
- Peminjaman dan pengembalian dengan validasi stok serta riwayat transaksi.
- Katalog buku, dashboard, dan riwayat pinjaman anggota.
- API JSON v1 dengan autentikasi bearer token.

## Persyaratan

- PHP 8.3 atau lebih baru (proyek ini dikembangkan pada PHP 8.4).
- Composer.
- Node.js dan npm untuk aset frontend.
- SQLite dengan ekstensi PDO SQLite PHP aktif.
- Laravel Herd direkomendasikan untuk lingkungan Windows.

## Menjalankan secara lokal

Jalankan perintah dari folder proyek:

```powershell
composer install
npm install

if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
}

if (-not (Test-Path 'database\database.sqlite')) {
    New-Item -ItemType File -Path 'database\database.sqlite' | Out-Null
}

php artisan key:generate
php artisan migrate --seed
php artisan app:create-admin-user
npm run build
```

Pastikan koneksi pada `.env` menggunakan `DB_CONNECTION=sqlite`. Jika `DB_DATABASE` tidak diisi, aplikasi menggunakan `database/database.sqlite`. Perintah migrasi di atas ditujukan untuk database lokal saat instalasi; buat cadangan database sebelum menjalankannya pada database yang sudah berisi data. Jangan gunakan `migrate:fresh` pada database utama.

Dengan Laravel Herd, buka domain lokal yang dikonfigurasi untuk folder proyek. Untuk menjalankan server Laravel, worker antrean, dan Vite secara bersamaan, gunakan:

```powershell
composer run dev
```

Untuk pengembangan frontend saja, jalankan `npm run dev`. Untuk aset produksi, jalankan `npm run build`.

Tidak ada akun Admin bawaan. Perintah `app:create-admin-user` meminta nama, email, dan kata sandi secara interaktif; kredensial tidak disimpan di source code.

## Pengujian

Jalankan suite PHPUnit:

```powershell
php artisan test --compact
```

PHPUnit memaksa koneksi SQLite terpisah pada `database/testing.sqlite` melalui [phpunit.xml](phpunit.xml). Trait `RefreshDatabase` menjalankan migrasi untuk database tersebut, bukan `database/database.sqlite`. File database lokal dan testing diabaikan Git.

## Dokumentasi API

Import koleksi Postman [SIPERPUS.postman_collection.json](docs/api/SIPERPUS.postman_collection.json). Ubah variabel `baseUrl`, login dengan akun aplikasi, lalu gunakan bearer token untuk endpoint yang memerlukannya. Gunakan data uji untuk request yang mengubah atau menghapus data.

## Dokumen desain

- [Use Case SIPERPUS](docs/fase-1/desain-sistem/UseCase_SIPERPUS.png)
- [ERD SIPERPUS](docs/fase-1/desain-sistem/ERD_SIPERPUS.svg)
- [Flowchart Alur Sistem SIPERPUS](docs/fase-1/desain-sistem/Flowchart_Alur_Sistem_SIPERPUS.png)

## Git dan keamanan

Sebelum commit atau push, periksa daftar file yang akan dikirim dan pastikan `.env`, `.env.testing`, file SQLite, token, serta kredensial tidak masuk ke repository. Gunakan `.env.example` sebagai template konfigurasi tanpa mengisinya dengan secret. Jangan membagikan token bearer atau nilai `APP_KEY`.
