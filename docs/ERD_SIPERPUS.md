# SIPERPUS: Analisis Kebutuhan dan Rancangan ERD

Status rancangan: **draf untuk ditinjau; belum disetujui dan belum diterapkan ke database**.

## Kondisi Proyek yang Diperiksa

- PHP CLI: 8.4.25.
- Laravel Framework: 13.42.0.
- Koneksi efektif Laravel: `sqlite`.
- `.env`: `DB_CONNECTION=sqlite`; file `database/database.sqlite` tersedia.
- Migration saat ini masih migration awal Laravel (`users`, `password_reset_tokens`, `sessions`, `cache`, dan `jobs`). Belum ada migration domain SIPERPUS.
- Repository belum memiliki direktori `.git`; pemeriksaan status Git tidak dapat dilakukan.
- Renderer Mermaid tidak tersedia di dependency yang terpasang. Mermaid source dan SVG disediakan tanpa memasang atau mengubah dependency.

## Gambaran Sistem

SIPERPUS membantu perpustakaan mengelola akun dan hak akses, katalog serta eksemplar buku, anggota, peminjaman, pengembalian, keterlambatan, riwayat, dan laporan. Setiap proses yang mengubah status eksemplar perlu dijalankan secara atomik agar satu eksemplar tidak dipinjam dua kali dan histori transaksi tidak hilang.

### Aktor

| Aktor   | Tanggung jawab dan batas akses                                                                                                                                                     |
| ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Admin   | Mengelola akun, role dan permission, katalog, eksemplar, anggota, seluruh transaksi, serta laporan.                                                                                |
| Petugas | Mengelola katalog/eksemplar dan data anggota, memproses pinjam-kembali, serta melihat riwayat dan laporan operasional. Tidak mengelola akun Admin atau konfigurasi akses istimewa. |
| Anggota | Melihat katalog dan detail buku, serta hanya melihat transaksi dan status miliknya sendiri. Tidak mengakses administrasi atau data anggota lain.                                   |

### Kebutuhan Fungsional

1. Pengguna dapat login dan logout; sistem menyimpan password dalam bentuk hash dan membatasi akun nonaktif.
2. Admin dapat mengelola pengguna, role, permission, kategori, buku, eksemplar, anggota, transaksi, dan laporan.
3. Petugas dapat mengelola data operasional dan memproses peminjaman/pengembalian, tetapi tidak dapat mengubah hak akses administratif.
4. Anggota dapat mencari/menjelajahi buku dan melihat riwayat, status, serta keterlambatan transaksi miliknya sendiri.
5. Peminjaman mencatat anggota, petugas yang memproses, tanggal pinjam/jatuh tempo, dan satu atau lebih eksemplar yang benar-benar tersedia.
6. Pengembalian dapat dilakukan sebagian. Setiap pengembalian mencatat petugas, waktu, eksemplar, dan kondisi buku; histori pinjam-kembali tetap tersimpan.
7. Sistem menolak peminjaman eksemplar yang tidak berstatus tersedia. Perubahan status eksemplar dan penyimpanan transaksi dilakukan dalam transaksi database.
8. Keterlambatan dihitung dari tanggal jatuh tempo terhadap tanggal pengembalian; pinjaman aktif yang melewati jatuh tempo dihitung terhadap tanggal saat ini.
9. Admin/petugas dapat mencari, memfilter, dan melihat data terpaginasikan serta menghasilkan laporan operasional yang diizinkan.

### Kebutuhan Nonfungsional

- **Keamanan:** otorisasi wajib di backend; validasi server-side; proteksi CSRF pada form web; password di-hash; mass assignment dibatasi; anggota hanya dapat membaca datanya sendiri.
- **Integritas:** foreign key dan unique constraint dipakai untuk relasi/kode unik; perubahan status eksemplar dan transaksi pinjam-kembali atomik; histori tidak dihapus bersama data operasional.
- **Kompatibilitas:** skema dan query menggunakan SQLite; SQLite tidak memiliki tipe Boolean/ENUM khusus, sehingga status disimpan sebagai `TEXT` dengan nilai yang divalidasi (dan bila memungkinkan diberi `CHECK`), sementara Boolean menggunakan `INTEGER` 0/1.
- **Kinerja:** indeks untuk foreign key dan kolom pencarian/penyaringan yang benar-benar digunakan, seperti email, nomor anggota, ISBN, kode inventaris, tanggal/status transaksi.
- **Kemudahan pemeliharaan:** tanggung jawab dipisah melalui pola MVC, relasi Eloquent yang jelas, validasi konsisten, serta test PHPUnit dengan database pengujian terisolasi.
- **Ketersediaan data:** pencadangan file SQLite dan `storage` perlu menjadi prosedur operasional; SQLite mendukung banyak pembaca tetapi penulisan bersamaan tetap perlu dikelola.

### Use Case Utama

| Use case                            | Aktor                      | Ringkasan                                                                                                                                |
| ----------------------------------- | -------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Kelola akses                        | Admin                      | Mengatur akun, role, dan permission yang tersedia.                                                                                       |
| Kelola katalog dan eksemplar        | Admin, Petugas             | Membuat/memperbarui kategori dan buku, serta mencatat tiap eksemplar dengan kode inventaris unik.                                        |
| Kelola anggota                      | Admin, Petugas             | Memelihara profil anggota dan status keanggotaannya.                                                                                     |
| Proses peminjaman                   | Petugas                    | Memilih anggota dan eksemplar tersedia; sistem mencatat petugas/tanggal dan mengubah status eksemplar menjadi dipinjam.                  |
| Proses pengembalian                 | Petugas                    | Mencatat satu atau beberapa eksemplar yang dikembalikan, waktunya, dan kondisinya; status pinjaman diperbarui saat seluruh item selesai. |
| Lihat katalog dan transaksi sendiri | Anggota                    | Menjelajahi buku dan melihat transaksi milik sendiri, termasuk keterlambatan.                                                            |
| Lihat laporan                       | Admin, Petugas sesuai izin | Melihat rekap katalog, anggota, peminjaman, pengembalian, dan keterlambatan.                                                             |

## Rancangan Entitas dan Atribut

Notasi tipe di bawah mengikuti tipe deklaratif yang sesuai untuk SQLite. `INTEGER PK` berarti integer primary key; `INTEGER` dengan `FK` berarti foreign key. `VARCHAR(n)` dan `TEXT` disimpan dengan text affinity. `DATE`/`DATETIME` disimpan sebagai nilai tanggal/waktu yang dapat diproses Laravel. Kolom yang ditandai `NULL` boleh kosong; kolom lainnya wajib kecuali ada ketentuan lain.

### `roles`

| Kolom                  | Tipe        | Key / aturan                                                                  |
| ---------------------- | ----------- | ----------------------------------------------------------------------------- |
| id                     | INTEGER     | PK                                                                            |
| name                   | VARCHAR(50) | NOT NULL                                                                      |
| slug                   | VARCHAR(50) | NOT NULL, UNIQUE                                                              |
| description            | TEXT        | NULL                                                                          |
| is_system              | INTEGER     | NOT NULL, default 1, CHECK 0/1; melindungi role bawaan dari penghapusan biasa |
| created_at, updated_at | DATETIME    | Laravel timestamps                                                            |

Data awal role: `Admin`, `Petugas`, `Anggota`. Nama role bukan enum kolom; role tetap dikelola sebagai data.

### `permissions`

| Kolom                  | Tipe         | Key / aturan       |
| ---------------------- | ------------ | ------------------ |
| id                     | INTEGER      | PK                 |
| name                   | VARCHAR(100) | NOT NULL           |
| slug                   | VARCHAR(100) | NOT NULL, UNIQUE   |
| description            | TEXT         | NULL               |
| created_at, updated_at | DATETIME     | Laravel timestamps |

### `permission_role`

| Kolom         | Tipe    | Key / aturan                        |
| ------------- | ------- | ----------------------------------- |
| role_id       | INTEGER | PK komposit, FK ke `roles.id`       |
| permission_id | INTEGER | PK komposit, FK ke `permissions.id` |

Pasangan `(role_id, permission_id)` harus unik. Penghapusan role/permission boleh menghapus baris pivot terkait (`CASCADE`); tabel transaksi tidak memakai cascade yang menghilangkan histori.

### `users`

| Kolom                  | Tipe         | Key / aturan                     |
| ---------------------- | ------------ | -------------------------------- |
| id                     | INTEGER      | PK                               |
| role_id                | INTEGER      | NOT NULL, FK ke `roles.id`       |
| name                   | VARCHAR(150) | NOT NULL                         |
| email                  | VARCHAR(255) | NOT NULL, UNIQUE                 |
| email_verified_at      | DATETIME     | NULL                             |
| password               | VARCHAR(255) | NOT NULL, hashed by application  |
| is_active              | INTEGER      | NOT NULL, default 1, CHECK 0/1   |
| remember_token         | VARCHAR(100) | NULL, sesuai autentikasi Laravel |
| created_at, updated_at | DATETIME     | Laravel timestamps               |

Satu pengguna memiliki tepat satu role. Akun Petugas/Admin tidak memiliki profil `members`; akun Anggota harus memiliki satu profil `members` (aturan lintas tabel ditegakkan aplikasi).

### `members`

| Kolom                  | Tipe        | Key / aturan                                            |
| ---------------------- | ----------- | ------------------------------------------------------- |
| id                     | INTEGER     | PK                                                      |
| user_id                | INTEGER     | NOT NULL, FK ke `users.id`, UNIQUE                      |
| member_no              | VARCHAR(30) | NOT NULL, UNIQUE                                        |
| phone                  | VARCHAR(30) | NULL                                                    |
| address                | TEXT        | NULL                                                    |
| joined_at              | DATE        | NOT NULL                                                |
| status                 | VARCHAR(20) | NOT NULL, default `active`; nilai: `active`, `inactive` |
| created_at, updated_at | DATETIME    | Laravel timestamps                                      |

Nama dan email anggota berasal dari `users`, sehingga tidak diduplikasi.

### `categories`

| Kolom                  | Tipe         | Key / aturan       |
| ---------------------- | ------------ | ------------------ |
| id                     | INTEGER      | PK                 |
| name                   | VARCHAR(100) | NOT NULL, UNIQUE   |
| description            | TEXT         | NULL               |
| created_at, updated_at | DATETIME     | Laravel timestamps |

### `books`

| Kolom                  | Tipe         | Key / aturan                                              |
| ---------------------- | ------------ | --------------------------------------------------------- |
| id                     | INTEGER      | PK                                                        |
| category_id            | INTEGER      | NOT NULL, FK ke `categories.id`                           |
| isbn                   | VARCHAR(20)  | NULL, UNIQUE jika diisi                                   |
| title                  | VARCHAR(200) | NOT NULL                                                  |
| author                 | VARCHAR(150) | NOT NULL; rancangan awal mengasumsikan satu nilai penulis |
| publisher              | VARCHAR(150) | NULL                                                      |
| publication_year       | INTEGER      | NULL; validasi rentang tahun oleh aplikasi                |
| description            | TEXT         | NULL                                                      |
| cover_path             | VARCHAR(255) | NULL; path file, bukan konten gambar                      |
| is_active              | INTEGER      | NOT NULL, default 1, CHECK 0/1                            |
| created_at, updated_at | DATETIME     | Laravel timestamps                                        |

### `book_copies`

| Kolom                  | Tipe        | Key / aturan                                                              |
| ---------------------- | ----------- | ------------------------------------------------------------------------- |
| id                     | INTEGER     | PK                                                                        |
| book_id                | INTEGER     | NOT NULL, FK ke `books.id`                                                |
| inventory_code         | VARCHAR(50) | NOT NULL, UNIQUE                                                          |
| acquired_at            | DATE        | NULL                                                                      |
| status                 | VARCHAR(20) | NOT NULL; nilai: `available`, `on_loan`, `maintenance`, `lost`, `retired` |
| created_at, updated_at | DATETIME    | Laravel timestamps                                                        |

Jumlah tersedia dihitung dari eksemplar berstatus `available`; jumlah total dihitung dari semua eksemplar yang belum `retired`. Dengan demikian tidak ada `available_stock` tersimpan yang dapat berbeda dari detail eksemplar.

### `loans`

| Kolom                  | Tipe        | Key / aturan                                                                     |
| ---------------------- | ----------- | -------------------------------------------------------------------------------- |
| id                     | INTEGER     | PK                                                                               |
| member_id              | INTEGER     | NOT NULL, FK ke `members.id`                                                     |
| processed_by_user_id   | INTEGER     | NOT NULL, FK ke `users.id`; harus pengguna ber-role Petugas/Admin yang berwenang |
| loan_date              | DATE        | NOT NULL                                                                         |
| due_date               | DATE        | NOT NULL; harus sama atau setelah `loan_date`                                    |
| status                 | VARCHAR(20) | NOT NULL; nilai: `active`, `completed`                                           |
| notes                  | TEXT        | NULL                                                                             |
| created_at, updated_at | DATETIME    | Laravel timestamps                                                               |

Pembuatan pinjaman berarti buku telah diserahkan; tidak ada alur persetujuan terpisah dalam rancangan awal. Pinjaman tetap `active` sampai seluruh `loan_items` dikembalikan.

### `loan_items`

| Kolom                  | Tipe     | Key / aturan                     |
| ---------------------- | -------- | -------------------------------- |
| id                     | INTEGER  | PK                               |
| loan_id                | INTEGER  | NOT NULL, FK ke `loans.id`       |
| book_copy_id           | INTEGER  | NOT NULL, FK ke `book_copies.id` |
| created_at, updated_at | DATETIME | Laravel timestamps               |

UNIQUE `(loan_id, book_copy_id)` mencegah duplikasi eksemplar di satu transaksi. Satu copy dapat muncul kembali di histori pinjaman yang berbeda. Status copy harus diperiksa dan diubah dalam transaksi database saat peminjaman/pengembalian.

### `returns`

| Kolom                  | Tipe     | Key / aturan                                       |
| ---------------------- | -------- | -------------------------------------------------- |
| id                     | INTEGER  | PK                                                 |
| processed_by_user_id   | INTEGER  | NOT NULL, FK ke `users.id`; petugas yang memproses |
| returned_at            | DATETIME | NOT NULL; waktu kejadian pengembalian              |
| notes                  | TEXT     | NULL                                               |
| created_at, updated_at | DATETIME | Laravel timestamps                                 |

Satu pengembalian dapat berisi beberapa item. Pengembalian parsial dicatat sebagai transaksi `returns` baru, sehingga waktu setiap tahap pengembalian dapat ditelusuri.

### `return_items`

| Kolom                  | Tipe        | Key / aturan                                                                                |
| ---------------------- | ----------- | ------------------------------------------------------------------------------------------- |
| id                     | INTEGER     | PK                                                                                          |
| return_id              | INTEGER     | NOT NULL, FK ke `returns.id`                                                                |
| loan_item_id           | INTEGER     | NOT NULL, FK ke `loan_items.id`, UNIQUE; satu item pinjaman hanya dapat dikembalikan sekali |
| condition_on_return    | VARCHAR(20) | NOT NULL; nilai: `good`, `damaged`                                                          |
| notes                  | TEXT        | NULL                                                                                        |
| created_at, updated_at | DATETIME    | Laravel timestamps                                                                          |

Item kondisi `good` mengubah copy kembali menjadi `available`; kondisi `damaged` menjadi `maintenance`. Item pinjaman tanpa baris `return_items` masih belum dikembalikan.

## Hubungan dan Kardinalitas

| Relasi                        | Kardinalitas                               | Alasan                                                                                                        |
| ----------------------------- | ------------------------------------------ | ------------------------------------------------------------------------------------------------------------- |
| `roles` - `users`             | 1 ke banyak                                | Satu akun memiliki satu role; satu role dipakai banyak akun.                                                  |
| `roles` - `permissions`       | banyak ke banyak melalui `permission_role` | Satu role memiliki beberapa izin dan satu izin dapat dimiliki beberapa role.                                  |
| `users` - `members`           | 1 ke 0..1                                  | Setiap profil anggota terhubung ke tepat satu akun; akun nonanggota tidak wajib memiliki profil.              |
| `categories` - `books`        | 1 ke banyak                                | Satu kategori mengelompokkan banyak judul; setiap judul memiliki satu kategori.                               |
| `books` - `book_copies`       | 1 ke 0..banyak                             | Satu judul dapat memiliki banyak eksemplar fisik atau belum memiliki copy.                                    |
| `members` - `loans`           | 1 ke banyak                                | Anggota dapat memiliki histori banyak transaksi.                                                              |
| `users` - `loans` / `returns` | 1 ke banyak                                | Setiap transaksi mencatat petugas yang memprosesnya.                                                          |
| `loans` - `loan_items`        | 1 ke 1..banyak                             | Setiap pinjaman mencakup minimal satu eksemplar.                                                              |
| `book_copies` - `loan_items`  | 1 ke 0..banyak                             | Copy yang sama dapat muncul di histori transaksi berulang, tetapi hanya satu pinjaman aktif dalam satu waktu. |
| `returns` - `return_items`    | 1 ke 1..banyak                             | Satu proses pengembalian dapat mencatat satu atau banyak item.                                                |
| `loan_items` - `return_items` | 1 ke 0..1                                  | Item pinjaman belum tentu kembali; satu item hanya punya satu catatan pengembalian akhir.                     |

Foreign key transaksi sebaiknya memakai perilaku restrict/no-action agar akun, judul, copy, dan transaksi yang memiliki histori tidak terhapus tanpa sengaja. Penghapusan baris pivot `permission_role` dapat cascade karena bukan histori bisnis.

## Diagram Mermaid

Sumber Mermaid tersedia terpisah di [`ERD_SIPERPUS.mmd`](ERD_SIPERPUS.mmd), dan diagram vektor mandiri di [`ERD_SIPERPUS.svg`](ERD_SIPERPUS.svg). Markdown Preview pada VS Code menampilkan blok Mermaid bila dukungan Mermaid tersedia; SVG dapat dibuka langsung sebagai visual tanpa extension atau dependency tambahan.

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    ROLES ||--o{ PERMISSION_ROLE : grants
    PERMISSIONS ||--o{ PERMISSION_ROLE : includes
    USERS ||--o| MEMBERS : profile
    CATEGORIES ||--o{ BOOKS : classifies
    BOOKS ||--o{ BOOK_COPIES : has_copies
    MEMBERS ||--o{ LOANS : borrows
    USERS ||--o{ LOANS : processes
    LOANS ||--|{ LOAN_ITEMS : contains
    BOOK_COPIES ||--o{ LOAN_ITEMS : loan_history
    USERS ||--o{ RETURNS : processes
    RETURNS ||--|{ RETURN_ITEMS : contains
    LOAN_ITEMS ||--o| RETURN_ITEMS : settled_by

    ROLES {
        INTEGER id PK
        VARCHAR name UK
        VARCHAR slug UK
        TEXT description
        INTEGER is_system
        DATETIME created_at
        DATETIME updated_at
    }
    PERMISSIONS {
        INTEGER id PK
        VARCHAR name
        VARCHAR slug UK
        TEXT description
        DATETIME created_at
        DATETIME updated_at
    }
    PERMISSION_ROLE {
        INTEGER role_id PK, FK
        INTEGER permission_id PK, FK
    }
    USERS {
        INTEGER id PK
        INTEGER role_id FK
        VARCHAR name
        VARCHAR email UK
        DATETIME email_verified_at
        VARCHAR password
        INTEGER is_active
        VARCHAR remember_token
        DATETIME created_at
        DATETIME updated_at
    }
    MEMBERS {
        INTEGER id PK
        INTEGER user_id FK, UK
        VARCHAR member_no UK
        VARCHAR phone
        TEXT address
        DATE joined_at
        VARCHAR status
        DATETIME created_at
        DATETIME updated_at
    }
    CATEGORIES {
        INTEGER id PK
        VARCHAR name UK
        TEXT description
        DATETIME created_at
        DATETIME updated_at
    }
    BOOKS {
        INTEGER id PK
        INTEGER category_id FK
        VARCHAR isbn UK
        VARCHAR title
        VARCHAR author
        VARCHAR publisher
        INTEGER publication_year
        TEXT description
        VARCHAR cover_path
        INTEGER is_active
        DATETIME created_at
        DATETIME updated_at
    }
    BOOK_COPIES {
        INTEGER id PK
        INTEGER book_id FK
        VARCHAR inventory_code UK
        DATE acquired_at
        VARCHAR status
        DATETIME created_at
        DATETIME updated_at
    }
    LOANS {
        INTEGER id PK
        INTEGER member_id FK
        INTEGER processed_by_user_id FK
        DATE loan_date
        DATE due_date
        VARCHAR status
        TEXT notes
        DATETIME created_at
        DATETIME updated_at
    }
    LOAN_ITEMS {
        INTEGER id PK
        INTEGER loan_id FK
        INTEGER book_copy_id FK
        DATETIME created_at
        DATETIME updated_at
    }
    RETURNS {
        INTEGER id PK
        INTEGER processed_by_user_id FK
        DATETIME returned_at
        TEXT notes
        DATETIME created_at
        DATETIME updated_at
    }
    RETURN_ITEMS {
        INTEGER id PK
        INTEGER return_id FK
        INTEGER loan_item_id FK, UK
        VARCHAR condition_on_return
        TEXT notes
        DATETIME created_at
        DATETIME updated_at
    }
```

## Catatan Konsistensi dan Asumsi yang Perlu Disetujui

- Rancangan memilih satu role per pengguna. Jika satu akun perlu beberapa role sekaligus, `users.role_id` perlu diganti dengan relasi pivot user-role.
- Inventaris dimodelkan per copy fisik, bukan hanya angka stok agregat. Ini menambah tabel `book_copies`, tetapi membuat histori dan status setiap buku dapat dilacak.
- Izin dapat dikonfigurasi melalui `permissions` dan `permission_role`. Admin berwenang mengaturnya; Petugas tidak.
- Denda uang, batas maksimal buku, lama pinjam default, reservasi, dan banyak penulis per buku belum dimasukkan karena aturan bisnisnya belum ditentukan.
- Tabel infrastruktur Laravel seperti `migrations`, `sessions`, `password_reset_tokens`, `cache`, `jobs`, serta tabel API Sanctum (bila nanti dipilih) bukan entitas domain dalam ERD ini. Migration awal `users` yang sudah ada perlu diselaraskan dengan desain ini hanya setelah ERD disetujui dan riwayat migration/database diperiksa.
- Constraint foreign key menjaga bentuk relasi, tetapi aturan seperti “role Anggota wajib punya profil” dan “copy tidak boleh memiliki dua pinjaman aktif” perlu ditegakkan di aplikasi dalam transaksi database.

## Urutan Tahap Setelah Tinjauan

1. Tinjau entitas, aturan stok, role/permission, dan asumsi di atas; minta revisi bila perlu.
2. Setelah persetujuan eksplisit, selaraskan rancangan final dan periksa status migration/database yang ada.
3. Baru setelah itu buat migration SQLite dan model/relasi; lanjutkan autentikasi/RBAC, CRUD, dan verifikasi fase inti.
4. API, deployment, laporan, dan presentasi dilakukan pada fase berikutnya setelah persetujuan tahap sebelumnya.

Belum ada migration, model, controller, perubahan `.env`, atau dependency yang dibuat/diubah dalam tahap ini.
