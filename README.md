# Aplikasi Peminjaman Alat (UKK RPL)

Aplikasi web untuk **mengelola peminjaman alat** di sekolah/laboratorium: siapa meminjam apa, berapa jumlahnya, kapan harus kembali, berapa dendanya, dan siapa petugas yang menyetujui.

Proyek ini dibuat sebagai **bahan belajar**: seluruh kode ditulis dengan pola yang rapi, memakai Laravel + MySQL + Blade, tanpa build frontend (tanpa Node/Vite), sehingga mudah dibaca oleh pemula.

> Dokumentasi ini menjelaskan **apa isi proyek, teknologi yang dipakai, cara kerja tiap fitur, alur data, struktur folder, sampai cara menjalankan dan mengujinya**. Bagian akhir merangkum hasil analisis graph pengetahuan (`graphify-out/`) sebagai peta arsitektur.

---

## Daftar Isi

1. [Ringkasan Proyek](#1-ringkasan-proyek)
2. [Teknologi yang Dipakai](#2-teknologi-yang-dipakai)
3. [Peran Pengguna](#3-peran-pengguna)
4. [Fitur Lengkap](#4-fitur-lengkap)
5. [Cara Menjalankan](#5-cara-menjalankan)
6. [Akun Demo](#6-akun-demo)
7. [Alur Kerja Sistem (Penting)](#7-alur-kerja-sistem-penting)
8. [Penjelasan Kode per Lapisan](#8-penjelasan-kode-per-lapisan)
9. [Struktur Folder](#9-struktur-folder)
10. [Database dan ERD](#10-database-dan-erd)
11. [Daftar Route dan Hak Akses](#11-daftar-route-dan-hak-akses)
12. [Aturan Bisnis dan Validasi](#12-aturan-bisnis-dan-validasi)
13. [Upload Foto](#13-upload-foto)
14. [Log Aktivitas](#14-log-aktivitas)
15. [Pengujian Otomatis](#15-pengujian-otomatis)
16. [Keamanan](#16-keamanan)
17. [Peta Arsitektur dari Graphify](#17-peta-arsitektur-dari-graphify)
18. [Troubleshooting](#18-troubleshooting)
19. [Istilah Laravel untuk Pemula](#19-istilah-laravel-untuk-pemula)

---

## 1. Ringkasan Proyek

| Item | Keterangan |
|---|---|
| Nama | Aplikasi Peminjaman Alat |
| Jenis | Aplikasi web CRUD + alur persetujuan (approval workflow) |
| Bahasa | PHP 8.3+ |
| Framework | Laravel 13.8 |
| Database | MySQL (produksi/lokal), SQLite in-memory (saat tes otomatis) |
| Tampilan | Blade + Bootstrap 5 + tema Rentify (aset statis) |
| Autentikasi | Login manual (`AuthController`) + middleware role |
| Build frontend | **Tidak ada** — CSS/JS sudah tersedia di `public/assets` |
| Pengujian | PHPUnit 12, 45 method tes fitur |

Inti masalah yang diselesaikan:

- Mencatat **stok alat** dan memastikan stok tidak pernah minus.
- Mengatur **alur pengajuan → persetujuan → penyerahan → pengembalian**.
- Menghitung **denda keterlambatan** otomatis.
- Membatasi **hak akses** tiap peran (admin, petugas, peminjam).
- Merekam **jejak audit** semua aksi penting.

---

## 2. Teknologi yang Dipakai

### Backend

| Teknologi | Fungsi dalam proyek |
|---|---|
| **PHP 8.3** | Bahasa pemrograman utama. |
| **Laravel 13.8** | Framework MVC: routing, validasi, ORM, session, otorisasi. |
| **Eloquent ORM** | Menghubungkan class PHP (`Loan`, `Tool`, dll.) dengan tabel database. |
| **Blade** | Template engine untuk membuat halaman HTML dari data PHP. |
| **MySQL** | Menyimpan data permanen (user, alat, peminjaman, pengembalian, log). |
| **PHPUnit 12** | Menjalankan tes otomatis fitur. |
| **Composer** | Manajer dependensi PHP (`vendor/`). |
| **Carbon** | Library tanggal/waktu bawaan Laravel (dipakai untuk denda & keterlambatan). |

### Frontend

| Teknologi | Fungsi |
|---|---|
| **Bootstrap 5** | Grid, tombol, form, modal, badge. |
| **Tema Rentify** | Template admin statis di `public/assets/css` dan `public/assets/js`. |
| **jQuery + DataTables** | Tabel dengan pencarian, urutan, dan pagination otomatis (halaman non-Livewire). |
| **Alpine.js** | Interaksi ringan: modal `data-fill`, validasi form, switch tema, alert otomatis. Alpine dibundel oleh Livewire. |
| **Livewire 4** | Tabel data peminjaman reaktif: setujui / tolak tanpa reload halaman. |
| **Material Icons / Feather** | Ikon antarmuka. |
| **Nunito** | Font dari fonts.bunny.net. |
| **JavaScript vanilla** | `public/assets/js/peminjaman.js` untuk inisialisasi DataTables dan feather. |

> Tidak ada `npm install`, Vite, React, atau Vue. Semua aset tampilan berupa file statis; Alpine.js ikut terpasang lewat Livewire. Ini membuat proyek ringan dan cocok untuk pembelajaran.

### Pendukung

| Teknologi | Fungsi |
|---|---|
| **Laragon** | Lingkungan lokal (Apache/Nginx + MySQL + PHP) yang biasa dipakai di Windows. |
| **Graphify** | Membuat graph pengetahuan proyek di `graphify-out/` (dijelaskan di bagian 17). |
| **Faker** | Data palsu untuk factory saat pengujian. |

---

## 3. Peran Pengguna

Ada tiga peran yang disimpan di kolom `users.role`:

| Peran | Singkatan | Tugas utama |
|---|---|---|
| **Admin** | `admin` | Mengelola semua data master: alat, kategori, pengguna. Bisa membuat/mengubah/menghapus peminjaman & pengembalian, melihat laporan dan log aktivitas. |
| **Petugas** | `petugas` | Memproses pengajuan: menyetujui, menolak, mengonfirmasi pengembalian, mencetak laporan. Bisa mengubah foto alat. |
| **Peminjam** | `peminjam` | Melihat daftar alat, mengajukan peminjaman, mengajukan pengembalian, dan hanya melihat data miliknya sendiri. |

Pengecekan peran dilakukan oleh `App\Http\Middleware\RoleMiddleware`:

```php
// routes/web.php
Route::middleware('role:admin,petugas')->group(function () {
    Route::post('/peminjaman/{loan}/setujui', [LoanController::class, 'approve']);
    // ...
});
```

Jika role tidak cocok, aplikasi mengembalikan **HTTP 403** dengan pesan “Anda tidak memiliki hak akses ke halaman ini.”

---

## 4. Fitur Lengkap

### 4.1 Autentikasi

- Halaman login (`/login`) dengan email + password.
- “Ingat saya” (remember me).
- Tombol tampil/sembunyi password.
- Logout aman (session dihapus + token CSRF diperbarui).
- Pembatasan percobaan login: `throttle:20,1` (maksimal 20 percobaan per menit).
- Login dan logout dicatat ke log aktivitas.
- Tamu yang membuka halaman terproteksi otomatis diarahkan ke `/login`.

### 4.2 Dashboard

Dashboard menyesuaikan isi berdasarkan peran:

- **Kartu statistik**: total alat, alat tersedia, alat sedang dipinjam, pengajuan menunggu, total peminjaman, pengembalian.
- **Peringatan merah** untuk peminjaman yang melewati batas waktu (`isOverdue()`).
- **Daftar pengajuan menunggu** (khusus admin & petugas).
- **Peminjaman terbaru**.
- **Log aktivitas terbaru** (khusus admin).
- Peminjam hanya melihat statistik dan riwayat miliknya sendiri.

### 4.3 Data Alat

- Grid kartu responsif (1–4 kolom) dengan foto, kode, nama, kategori, stok, dan kondisi.
- Pencarian server-side berdasarkan **nama atau kode**.
- Filter berdasarkan **kategori**.
- Pagination 12 alat per halaman; filter tetap terbawa (`withQueryString()`).
- Admin: tambah, ubah, hapus alat.
- Admin & petugas: unggah/ganti/hapus **foto alat** (dengan pratinjau sebelum simpan).
- Peminjam: hanya melihat.
- Alat yang memiliki riwayat peminjaman **tidak boleh dihapus**.
- Total stok tidak boleh lebih kecil dari jumlah yang sedang dipinjam.
- Alat tanpa foto otomatis memakai `assets/images/tool-placeholder.svg`.

### 4.4 Kategori

- Halaman `/kategori` khusus admin.
- Tambah, ubah, hapus kategori.
- Kategori yang masih dipakai alat tidak boleh dihapus.
- Menampilkan jumlah alat per kategori (`withCount('tools')`).

### 4.5 Pengguna

- Halaman `/pengguna` khusus admin.
- Tambah, ubah, hapus pengguna.
- Role: admin, petugas, peminjam.
- Admin tidak bisa mengubah role akunnya sendiri.
- Admin tidak bisa menghapus akunnya sendiri.
- Pengguna yang punya riwayat peminjaman tidak bisa dihapus.
- Password minimal 6 karakter; kosong saat edit berarti tidak diganti.

### 4.6 Peminjaman

- Peminjam mengajukan lewat modal “Ajukan Peminjaman”.
- Admin bisa menambah peminjaman untuk peminjam mana pun, bahkan langsung berstatus `borrowed`.
- Filter status: Menunggu Persetujuan, Sedang Dipinjam, Ditolak, Selesai.
- Peminjam hanya melihat peminjamannya sendiri.
- Aksi admin/petugas:
  - **Setujui** → status langsung `borrowed`, stok berkurang. Tidak ada tahap penyerahan alat terpisah.
  - **Tolak** → status `rejected`, stok tetap.
- Admin bisa mengubah dan menghapus peminjaman.
  - Alat, jumlah, dan peminjam hanya bisa diubah saat status masih `pending`.
  - Menghapus peminjaman yang masih memegang stok akan mengembalikan stok.
- Badge merah jika melewati tenggat.

### 4.7 Pengembalian

- Peminjam mengajukan pengembalian → status pengembalian `requested`, menunggu konfirmasi.
- Petugas/admin mengonfirmasi → status pengembalian `confirmed`, peminjaman `returned`, stok kembali.
- Denda dihitung otomatis: **Rp5.000 × jumlah hari terlambat**.
- Kondisi alat saat kembali: `baik`, `rusak_ringan`, `rusak_berat`.
- Peminjam hanya bisa mengembalikan peminjaman miliknya sendiri.
- Pengembalian hanya bisa untuk peminjaman berstatus `borrowed` (peminjam). Admin tetap dapat memproses record `approved` lama yang belum sempat dimigrasikan.
- Satu peminjaman hanya boleh punya satu catatan pengembalian.
- Admin bisa mengubah dan menghapus pengembalian.
  - Menghapus pengembalian yang sudah `confirmed` akan mengembalikan peminjaman ke `borrowed` dan mengurangi stok lagi.

### 4.8 Laporan

- Halaman `/laporan` untuk admin & petugas.
- Filter: tanggal pinjam awal, tanggal pinjam akhir, dan status.
- Validasi: `end_date` tidak boleh sebelum `start_date`.
- Tombol **Cetak Laporan** memakai `window.print()`.
- CSS `@media print` menyembunyikan sidebar, topbar, footer, filter, dan tombol.

### 4.9 Log Aktivitas

- Halaman `/log-aktivitas` khusus admin.
- Mencatat: login, logout, tambah/ubah/hapus data, approve, reject, return request, return confirm.
- Bisa dicari berdasarkan nama pengguna, modul, atau deskripsi.
- Pagination 20 baris.
- Menyimpan `user_name` juga, sehingga log tetap terbaca walau akun dihapus.

### 4.10 Profil

- Semua peran bisa membuka `/profil`.
- Ubah nama, email, nomor telepon.
- Ubah password (wajib memasukkan password lama).
- Unggah/hapus foto profil.
- Menampilkan 5 aktivitas terakhir milik pengguna.

### 4.11 Tampilan

- Tema gelap/cerah dengan tombol switch.
- Pilihan tema disimpan di `localStorage` (`rentify-theme`; nilai `alton-theme` lama dimigrasikan otomatis).
- Sidebar berbeda per peran.
- Modal hapus bersama (`partials/delete-modal.blade.php`).
- Komponen Blade: `alert`, `stat-card`, `status-badge`.
- Halaman error kustom: 403, 404, 429, 500, 503.
- Bahasa Indonesia (`APP_LOCALE=id`, file `lang/id`).

---

## 5. Cara Menjalankan

### Prasyarat

- PHP **8.3+** dengan ekstensi umum Laravel (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`).
- Composer.
- MySQL/MariaDB (Laragon/ XAMPP/DBngin).
- Tidak perlu Node.js.

### Langkah manual

```bash
# 1. Install dependensi PHP
composer install

# 2. Buat file konfigurasi
copy .env.example .env      # Windows
# cp .env.example .env      # Linux/macOS

# 3. Buat application key
php artisan key:generate

# 4. Buat database MySQL kosong bernama: peminjaman_alat
#    (sesuaikan DB_USERNAME / DB_PASSWORD di .env)

# 5. Buat tabel + data demo
php artisan migrate --seed

# 6. Tautkan folder penyimpanan publik (foto)
php artisan storage:link

# 7. Jalankan server
php artisan serve
```

Buka **http://127.0.0.1:8000**.

### Cara cepat (composer script)

```bash
composer run setup
```

Script ini menjalankan install, menyalin `.env`, generate key, migrate + seed, dan storage link sekaligus.

### Konfigurasi penting `.env`

```env
APP_NAME="Rentify"
APP_LOCALE=id
DB_CONNECTION=mysql
DB_DATABASE=peminjaman_alat
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
```

### Melihat data

- Database: buka HeidiSQL/phpMyAdmin → database `peminjaman_alat`.
- Foto: tersimpan di `storage/app/public/tools` dan `storage/app/public/profile-photos`.
- URL foto diakses lewat `public/storage/...` (hasil `storage:link`).

---

## 6. Akun Demo

Dibuat oleh `DatabaseSeeder`, password semuanya **`password`**:

| Role | Email |
|---|---|
| Admin | `admin@rentify.test` |
| Petugas | `petugas@rentify.test` |
| Peminjam | `peminjam@rentify.test` |

Data contoh lain yang ikut dibuat:

- 4 kategori: Elektronik, Perkakas, Alat Ukur, Multimedia.
- 8 alat: Laptop Asus, Solder Listrik, Obeng Set, Tang Kombinasi, Multimeter Digital, Jangka Sorong, Proyektor, Kamera DSLR.

---

## 7. Alur Kerja Sistem (Penting)

### 7.1 Alur utama peminjaman

```mermaid
flowchart LR
    A[Peminjam mengajukan] -->|status: pending| B{Petugas / Admin}
    B -->|Setujui| C[borrowed<br/>stok berkurang<br/>langsung aktif]
    B -->|Tolak| D[rejected<br/>stok tetap]
    C -->|Peminjam ajukan kembali| F[return requested]
    F -->|Petugas konfirmasi| G[returned<br/>stok kembali + denda]
```

Urutan status pada tabel `loans`:

| Status | Arti | Stok |
|---|---|---|
| `pending` | Menunggu persetujuan | Belum berkurang |
| `rejected` | Ditolak | Tetap |
| `borrowed` | Sedang dipinjam / langsung aktif setelah disetujui | **Berkurang** |
| `returned` | Sudah kembali & dikonfirmasi | **Kembali** |

Kunci penting: **stok hanya berkurang saat `borrowed`** (`Loan::holdsStock()`). Status `approved` hanya dipertahankan untuk record lama yang sudah terlanjur memotong stok; record tersebut dinormalisasi ke `borrowed` oleh migrasi tanpa mengubah stok.

### 7.2 Alur request di dalam Laravel

```mermaid
sequenceDiagram
    participant B as Browser
    participant R as routes/web.php
    participant M as Middleware (auth/role)
    participant C as Controller
    participant Mo as Model (Eloquent)
    participant DB as MySQL
    participant V as Blade View

    B->>R: HTTP request (mis. POST /peminjaman/5/setujui)
    R->>M: cek login & role
    M-->>B: 403 jika tidak berhak
    M->>C: lanjutkan request
    C->>C: validasi input (Request::validate)
    C->>DB: mulai transaksi
    C->>Mo: lockForUpdate + reserve stok
    Mo->>DB: UPDATE tools SET available_stock = ...
    C->>DB: UPDATE loans SET status = borrowed
    C->>DB: commit
    C->>DB: ActivityLog::record(...)
    C->>V: redirect + flash message
    V-->>B: halaman dengan pesan sukses
```

### 7.3 Contoh perhitungan denda

```php
// app/Models/LoanReturn.php
public const FINE_PER_DAY = 5000;

public static function calculateFine(Loan $loan, Carbon $returnDate): int
{
    $lateDays = (int) $loan->due_date->copy()->startOfDay()
        ->diffInDays($returnDate->copy()->startOfDay(), false);

    return max(0, $lateDays) * self::FINE_PER_DAY;
}
```

Contoh: tenggat 1 Desember, dikembalikan 4 Desember → terlambat 3 hari → denda **Rp15.000**.

### 7.4 Kenapa memakai transaksi dan `lockForUpdate()`?

Bayangkan dua petugas menekan “Setujui” hampir bersamaan untuk alat yang stoknya tinggal 1. Tanpa penguncian, keduanya bisa lolos dan stok menjadi minus.

Solusi di proyek ini:

```php
DB::transaction(function () use ($loan) {
    $loan = Loan::lockForUpdate()->findOrFail($loan->id);
    // stok dikunci & diperiksa ulang
    Tool::lockForUpdate()->findOrFail($loan->tool_id)->reserve($loan->quantity);
    $loan->update(['status' => Loan::BORROWED, 'approved_by' => auth()->id()]);
});
```

- `DB::transaction` membungkus beberapa perubahan agar **semua berhasil atau semua dibatalkan**.
- `lockForUpdate()` mengunci baris sampai transaksi selesai.
- `Tool::reserve()` melempar `ValidationException` jika stok tidak cukup.

---

## 8. Penjelasan Kode per Lapisan

### 8.1 `routes/web.php` — peta URL

Semua URL didaftarkan di sini, dikelompokkan berdasarkan middleware:

1. `guest` → hanya untuk yang belum login (login).
2. `auth` → wajib login.
3. `role:admin,peminjam` → ajukan peminjaman/pengembalian.
4. `role:admin,petugas` → proses persetujuan, konfirmasi, foto alat, laporan.
5. `role:admin` → CRUD master data, log aktivitas.

### 8.2 Controller — otak tiap halaman

| Controller | Tanggung jawab |
|---|---|
| `AuthController` | Login, logout, mencatat aktivitas autentikasi. |
| `DashboardController` | Menyusun statistik sesuai peran. |
| `ToolController` | Daftar/cari/filter alat, CRUD alat, upload & hapus foto. |
| `CategoryController` | CRUD kategori. |
| `UserController` | CRUD pengguna (admin). |
| `LoanController` | Pengajuan, approval, reject, CRUD peminjaman. |
| `ReturnController` | Pengajuan kembali, konfirmasi, CRUD pengembalian. |
| `ReportController` | Laporan dengan filter tanggal & status. |
| `ActivityLogController` | Daftar log + pencarian. |
| `ProfileController` | Profil, password, foto profil. |

Pola umum sebuah method controller:

```php
public function store(Request $request)
{
    $data = $request->validate([...]);          // 1. validasi
    $model = Model::create($data);              // 2. simpan
    ActivityLog::record(...);                   // 3. catat audit
    return back()->with('success', '...');      // 4. redirect + pesan
}
```

### 8.3 Model — representasi tabel

| Model | Tabel | Relasi penting |
|---|---|---|
| `User` | `users` | `hasMany(Loan)`, `hasMany(ActivityLog)` |
| `Category` | `categories` | `hasMany(Tool)` |
| `Tool` | `tools` | `belongsTo(Category)`, `hasMany(Loan)` |
| `Loan` | `loans` | `belongsTo(User)`, `belongsTo(Tool)`, `belongsTo(User, 'approved_by')`, `hasOne(LoanReturn)` |
| `LoanReturn` | `returns` | `belongsTo(Loan)`, `belongsTo(User, 'confirmed_by')` |
| `ActivityLog` | `activity_logs` | `belongsTo(User)` |

Method bantu penting:

- `Loan::statusLabel()` → label Indonesia.
- `Loan::holdsStock()` → apakah stok sedang dipakai.
- `Loan::isOverdue()` → apakah melewati tenggat.
- `Tool::reserve($qty)` → kurangi stok dengan pengecekan.
- `Tool::release($qty)` → kembalikan stok tanpa melebihi total.
- `Tool::borrowedCount()` → total − tersedia.
- `Tool::photo_url` → accessor URL foto/placeholder.
- `LoanReturn::calculateFine()` → denda otomatis.
- `ActivityLog::record()` → helper pencatatan log.

### 8.4 View — tampilan Blade

- `layouts/app.blade.php` → kerangka utama: topbar, sidebar per peran, tema, aset JS/CSS.
- `layouts/auth.blade.php` → kerangka halaman login.
- `partials/` → potongan yang dipakai ulang (flash message, modal hapus, modal pengajuan, tabel log).
- `components/` → komponen `<x-status-badge>`, `<x-stat-card>`, `<x-alert>`.
- Halaman fitur: `dashboard`, `tools/index`, `loans/index`, `loans/form`, `returns/index`, `returns/form`, `categories/index`, `users/index`, `reports/index`, `profile`, `activity-logs`, `auth/login`.
- `errors/` → tampilan 403/404/429/500/503.

### 8.5 Migration — skema database

Migration adalah file PHP untuk membuat/mengubah tabel. Urutannya penting karena foreign key:

1. `users`
2. `categories`
3. `tools`
4. `loans`
5. `returns`
6. `activity_logs`
7. `add_photo_to_tools_table` (menambah kolom foto)

### 8.6 Seeder & Factory

- `DatabaseSeeder` → akun demo, kategori, alat.
- `UserFactory` → user acak untuk pengujian.

### 8.7 JavaScript kustom

`public/assets/js/peminjaman.js` menangani:

- Switch tema gelap/cerah + simpan ke `localStorage`.
- Inisialisasi DataTables (bahasa Indonesia).
- Toggle password di halaman login.
- Modal serbaguna: mengisi `action` form, method (`PUT`), judul, dan nilai input dari atribut `data-*`.
- Pratinjau foto alat sebelum diunggah (`URL.createObjectURL`).

---

## 9. Struktur Folder

```
peminjaman-alat/
├── app/
│   ├── Http/
│   │   ├── Controllers/        # 10 controller fitur
│   │   └── Middleware/         # RoleMiddleware
│   ├── Models/                 # 6 model Eloquent
│   └── Providers/              # AppServiceProvider
├── bootstrap/app.php           # konfigurasi routing, middleware, exception
├── config/                     # konfigurasi Laravel (app, auth, db, session, ...)
├── database/
│   ├── factories/              # UserFactory
│   ├── migrations/             # 7 migration
│   └── seeders/                # DatabaseSeeder
├── design/                     # referensi desain dashboard (PNG/SVG/HTML)
├── graphify-out/               # graph pengetahuan proyek (hasil Graphify)
├── lang/id/                    # terjemahan validasi & auth
├── public/
│   └── assets/                 # tema Rentify: css, js, fonts, images, libs
├── resources/views/            # semua halaman Blade
├── routes/web.php              # daftar URL
├── storage/app/public/         # foto alat & profil (setelah storage:link)
├── tests/
│   ├── Feature/                # 5 file tes fitur (45 tes)
│   └── TestCase.php            # helper makeUser/makeTool/makeLoan
├── .env.example                # contoh konfigurasi
├── composer.json               # dependensi PHP + script
├── phpunit.xml                 # konfigurasi tes (SQLite in-memory)
└── artisan                     # CLI Laravel
```

Yang **tidak** ada di repo (sengaja di-ignore): `vendor/`, `.env`, `storage/*.key`, `public/storage`, `graphify-out/` (hasil generate).

---

## 10. Database dan ERD

### 10.1 Diagram relasi

```mermaid
erDiagram
    USERS ||--o{ LOANS : "meminjam"
    USERS ||--o{ LOANS : "menyetujui (approved_by)"
    USERS ||--o{ RETURNS : "mengonfirmasi (confirmed_by)"
    USERS ||--o{ ACTIVITY_LOGS : "melakukan"
    CATEGORIES ||--o{ TOOLS : "memiliki"
    TOOLS ||--o{ LOANS : "dipinjam"
    LOANS ||--o| RETURNS : "dikembalikan"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin|petugas|peminjam"
        string phone
        string profile_photo
    }

    CATEGORIES {
        bigint id PK
        string name UK
    }

    TOOLS {
        bigint id PK
        bigint category_id FK
        string code UK
        string name
        text description
        int total_stock
        int available_stock
        enum condition "baik|rusak_ringan|rusak_berat"
        string photo
    }

    LOANS {
        bigint id PK
        bigint user_id FK
        bigint tool_id FK
        int quantity
        date loan_date
        date due_date
        enum status "pending|rejected|borrowed|returned (approved legacy)"
        bigint approved_by FK
        text note
    }

    RETURNS {
        bigint id PK
        bigint loan_id FK_UK
        date return_date
        enum condition "baik|rusak_ringan|rusak_berat"
        int fine
        text note
        enum status "requested|confirmed"
        bigint confirmed_by FK
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string user_name
        string action
        string module
        text description
    }
```

### 10.2 Ringkasan tabel

| Tabel | Isi | Catatan |
|---|---|---|
| `users` | Akun pengguna | `email` unik, `role` enum, password otomatis di-hash |
| `categories` | Kategori alat | `name` unik |
| `tools` | Master alat | `code` unik, `total_stock` vs `available_stock`, `photo` opsional |
| `loans` | Transaksi peminjaman | 4 status alur + `approved` legacy, `approved_by` nullable |
| `returns` | Pengembalian | 1 baris per peminjaman (`loan_id` unik) |
| `activity_logs` | Jejak audit | `user_id` nullable (`nullOnDelete`) |

### 10.3 Aturan foreign key

- `loans.user_id` dan `loans.tool_id` → **RESTRICT** (tidak bisa hapus user/alat yang punya riwayat).
- `loans.approved_by` → **SET NULL** jika user dihapus.
- `returns.loan_id` → **CASCADE** (hapus peminjaman, hapus pengembalian).
- `returns.confirmed_by` → **SET NULL**.
- `activity_logs.user_id` → **SET NULL**.
- `tools.category_id` → **RESTRICT**.

---

## 11. Daftar Route dan Hak Akses

| Method | URL | Nama Route | Akses | Fungsi |
|---|---|---|---|---|
| GET | `/` | — | Semua | Redirect ke dashboard |
| GET | `/login` | `login` | Tamu | Form login |
| POST | `/login` | — | Tamu | Proses login |
| POST | `/logout` | `logout` | Login | Logout |
| GET | `/dashboard` | `dashboard` | Semua | Dashboard |
| GET/PUT | `/profil` | `profile` | Semua | Lihat/ubah profil |
| PUT | `/profil/password` | `profile.password.update` | Semua | Ubah password |
| POST/DELETE | `/profil/foto` | `profile.photo.*` | Semua | Foto profil |
| GET | `/alat` | `tools.index` | Semua | Daftar alat |
| POST | `/alat` | `tools.store` | Admin | Tambah alat |
| PUT | `/alat/{tool}` | `tools.update` | Admin | Ubah alat |
| DELETE | `/alat/{tool}` | `tools.destroy` | Admin | Hapus alat |
| POST/DELETE | `/alat/{tool}/foto` | `tools.photo.*` | Admin, Petugas | Foto alat |
| GET | `/peminjaman` | `loans.index` | Semua | Daftar peminjaman |
| POST | `/peminjaman` | `loans.store` | Admin, Peminjam | Ajukan pinjam |
| GET | `/peminjaman/tambah` | `loans.create` | Admin | Form tambah |
| GET/PUT/DELETE | `/peminjaman/{loan}` | `loans.edit/update/destroy` | Admin | Kelola peminjaman |
| POST | `/peminjaman/{loan}/setujui` | `loans.approve` | Admin, Petugas | Setujui |
| POST | `/peminjaman/{loan}/tolak` | `loans.reject` | Admin, Petugas | Tolak |
| GET | `/pengembalian` | `returns.index` | Semua | Daftar pengembalian |
| POST | `/pengembalian` | `returns.store` | Admin, Peminjam | Ajukan/catat kembali |
| POST | `/pengembalian/{loanReturn}/konfirmasi` | `returns.confirm` | Admin, Petugas | Konfirmasi |
| GET/PUT/DELETE | `/pengembalian/{loanReturn}` | `returns.edit/update/destroy` | Admin | Kelola pengembalian |
| GET | `/laporan` | `reports.index` | Admin, Petugas | Laporan + cetak |
| GET | `/kategori` | `categories.index` | Admin | Kategori |
| POST/PUT/DELETE | `/kategori/...` | `categories.*` | Admin | CRUD kategori |
| GET | `/pengguna` | `users.index` | Admin | Pengguna |
| POST/PUT/DELETE | `/pengguna/...` | `users.*` | Admin | CRUD pengguna |
| GET | `/log-aktivitas` | `activity-logs` | Admin | Log audit |

---

## 12. Aturan Bisnis dan Validasi

### Peminjaman

| Aturan | Implementasi |
|---|---|
| Alat harus ada | `exists:tools,id` |
| Jumlah minimal 1 | `integer,min:1` |
| Tanggal pinjam tidak boleh masa lalu (peminjam) | `after_or_equal:today` |
| Tenggat tidak sebelum tanggal pinjam | `after_or_equal:loan_date` |
| Jumlah ≤ stok tersedia | Dicek di dalam transaksi |
| Peminjam tidak bisa memaksa status/user lain | Hanya admin yang boleh mengisi `status` & `user_id` |
| Stok tidak pernah negatif | `Tool::reserve()` + `lockForUpdate()` |
| Approve hanya dari `pending` | `mustBe($loan, Loan::PENDING)` |
| Approve langsung mengaktifkan peminjaman | Status diubah ke `borrowed` + `reserve()` dalam satu transaksi |
| Hapus peminjaman mengembalikan stok | `release()` di dalam transaksi |

### Pengembalian

| Aturan | Implementasi |
|---|---|
| Peminjaman harus ada | `exists:loans,id` |
| Kondisi valid | `in:baik,rusak_ringan,rusak_berat` |
| Peminjam hanya miliknya | `abort_unless(..., 403)` |
| Peminjam hanya boleh `borrowed` | Pengecekan status |
| Satu peminjaman satu pengembalian | `loan_id` unik + `whereDoesntHave('loanReturn')` |
| Tanggal kembali tidak boleh masa depan (konfirmasi) | `before_or_equal:today` |
| Denda otomatis | `calculateFine()` jika admin tidak mengisi |
| Konfirmasi ganda dicegah | `isConfirmed()` |

### Master data

| Aturan | Implementasi |
|---|---|
| Kode alat unik | `Rule::unique('tools','code')` |
| Email unik | `Rule::unique('users','email')` |
| Nama kategori unik | `unique:categories,name` |
| Stok total ≥ stok dipinjam | Validasi di `ToolController@update` |
| Alat dengan riwayat tidak bisa dihapus | `$tool->loans()->exists()` |
| Kategori terpakai tidak bisa dihapus | `$category->tools()->exists()` |
| User dengan riwayat tidak bisa dihapus | `$user->loans()->exists()` |
| Admin tidak bisa hapus/ubah role diri sendiri | Pengecekan `auth()->id()` |

---

## 13. Upload Foto

Ada dua jenis foto:

| Jenis | Kolom | Lokasi | Akses |
|---|---|---|---|
| Foto alat | `tools.photo` | `storage/app/public/tools` | Admin & petugas |
| Foto profil | `users.profile_photo` | `storage/app/public/profile-photos` | Semua user |

Aturan file:

- Format: **JPG, JPEG, PNG, WEBP**.
- Maksimal **2 MB** (`max:2048`).
- Wajib berupa gambar (`image`).
- Foto lama otomatis dihapus saat diganti/dihapus.
- `php artisan storage:link` wajib dijalankan agar bisa diakses dari browser.
- Alat tanpa foto memakai placeholder `assets/images/tool-placeholder.svg`.

Alur unggah foto alat:

1. User membuka modal foto.
2. JavaScript menampilkan pratinjau lokal sebelum upload.
3. Form dikirim ke `POST /alat/{tool}/foto`.
4. Controller memvalidasi, menyimpan ke disk `public`, menghapus foto lama.
5. Path disimpan di kolom `photo`; accessor `photo_url` mengubahnya menjadi URL penuh.

---

## 14. Log Aktivitas

Semua aksi penting memanggil:

```php
ActivityLog::record('APPROVE', 'Peminjaman', 'Menyetujui peminjaman #12 (...)');
```

Yang dicatat:

| Aksi | Modul | Contoh |
|---|---|---|
| `LOGIN` / `LOGOUT` | Autentikasi | Login ke aplikasi |
| `CREATE` | Peminjaman/Pengembalian/Alat/Kategori/Pengguna | Menambah alat ... |
| `UPDATE` | Semua modul | Mengubah profil |
| `DELETE` | Semua modul | Menghapus kategori ... |
| `APPROVE` | Peminjaman | Menyetujui peminjaman ... |
| `REJECT` | Peminjaman | Menolak peminjaman ... |
| `BORROW` | Peminjaman | Menyerahkan alat ... |
| `RETURN_REQUEST` | Pengembalian | Peminjam mengajukan kembali |
| `RETURN` | Pengembalian | Petugas mengonfirmasi |

Desain tabel menyimpan `user_name` agar log tetap informatif meskipun akun pengguna dihapus.

---

## 15. Pengujian Otomatis

Jalankan:

```bash
php artisan test
# atau
composer test
```

Konfigurasi tes (`phpunit.xml`):

- Database: **SQLite in-memory** (`:memory:`) → cepat dan tidak mengganggu database MySQL.
- `RefreshDatabase` → tabel dibuat ulang tiap tes.
- `BCRYPT_ROUNDS=4` → hash password lebih cepat saat tes.
- Session & cache memakai array.

### Cakupan tes (45 method)

| File | Jumlah | Fokus |
|---|---|---|
| `AuthTest.php` | 6 | Login valid/salah, guest redirect, logout, log aktivitas. |
| `ToolTest.php` | 18 | CRUD alat, validasi, stok, kategori, pengguna, foto alat, hak akses foto. |
| `LoanFlowTest.php` | 14 | Pengajuan, approval, stok, reject, alur lengkap, denda, CRUD admin, laporan, dashboard. |
| `AccessControlTest.php` | 5 | Matriks hak akses per role, data terpisah per peminjam. |
| `ProfileTest.php` | 2 | Ubah profil/password, upload/hapus foto profil. |

Helper di `tests/TestCase.php`:

```php
$this->makeUser('petugas');   // buat user dengan role tertentu
$this->makeTool(5);           // buat alat dengan stok 5
$this->makeLoan($user, $tool, 'borrowed', 2);
```

### Skenario uji utama

| # | Kasus | Hasil yang diharapkan |
|---|---|---|
| 1 | Login valid / password salah / email tidak terdaftar | Valid masuk dashboard; salah gagal + pesan error |
| 2 | Admin menambah alat (+ validasi form) | Tersimpan di DB; input salah ditolak |
| 3 | Peminjam mengajukan pinjam | Status `pending`, stok belum berubah |
| 4 | Petugas setujui; stok kurang | Stok berkurang; stok tidak pernah negatif |
| 5 | Pengembalian tepat waktu / terlambat | Status `returned`, stok kembali, denda otomatis |
| 6 | Cek hak akses tiap role | Akses ilegal → 403 / redirect login |
| 7 | Foto alat: unggah, ganti, hapus, validasi | Foto tersimpan; peminjam/tamu ditolak; foto lama terhapus |

---

## 16. Keamanan

| Aspek | Penerapan |
|---|---|
| **Password** | Di-hash otomatis lewat cast `'password' => 'hashed'` (bcrypt). |
| **CSRF** | Semua form memakai `@csrf`; token disimpan di meta tag layout. |
| **SQL Injection** | Query memakai Eloquent/query builder dengan binding. |
| **XSS** | Output Blade otomatis di-escape (`{{ }}`). |
| **Mass assignment** | Setiap model mendefinisikan `$fillable`. |
| **Otorisasi** | Middleware `auth` + `role`, plus pengecekan kepemilikan data. |
| **Brute force** | `throttle:20,1` pada login. |
| **Session fixation** | `session()->regenerate()` setelah login. |
| **Race condition stok** | `DB::transaction` + `lockForUpdate()`. |
| **Upload berbahaya** | Validasi `image`, mimes terbatas, ukuran maksimal 2 MB. |
| **Audit** | Semua aksi penting dicatat di `activity_logs`. |

Catatan untuk produksi:

- Set `APP_DEBUG=false` dan `APP_ENV=production`.
- Ganti password akun demo.
- Gunakan user database MySQL khusus, bukan `root`.
- Aktifkan HTTPS.
- Batasi akses ke folder `storage` dan `vendor`.

---

## 17. Peta Arsitektur dari Graphify

Proyek ini memakai **Graphify** untuk memetakan keterkaitan file, class, dan konsep. Hasil analisis ada di `graphify-out/`:

| File | Isi |
|---|---|
| `GRAPH_REPORT.md` | Ringkasan arsitektur, god nodes, komunitas, knowledge gaps. |
| `graph.json` | Data graph untuk query. |
| `graph.html` | Visualisasi interaktif (buka di browser). |
| `manifest.json` | Metadata hasil build. |

### Angka hasil build (2026-12-03)

- **421 node** dan **778 edge**.
- **50 komunitas** (kelompok kode yang saling terkait).
- **98% hubungan EXTRACTED** (terlihat langsung di kode), **2% INFERRED**.
- **Tidak ada import cycle** → arsitektur bersih, tidak ada ketergantungan melingkar.

### God nodes (simpul paling terhubung)

| Node | Edge | Arti |
|---|---|---|
| `Loan` | 38 | Pusat alur transaksi; menghubungkan user, alat, pengembalian, log. |
| `Tool` | 25 | Master data yang dipakai peminjaman, kategori, dan stok. |
| `User` | 20 | Menghubungkan role, peminjaman, log, dan persetujuan. |
| `LoanReturn` | 18 | Menutup siklus peminjaman + denda. |
| `ActivityLog` | 13 | Mencatat semua aksi. |
| `LoanController` | 14 | Orkestrator alur approval. |

### Komunitas utama

| Komunitas | Isi |
|---|---|
| Feature Test Suite | 45 tes fitur dan helper `TestCase`. |
| Auth & Master Data Controllers | Auth, dashboard, alat, kategori, pengguna, laporan, profil. |
| Loan Controller Approval Flow | Alur setujui/tolak langsung ke status borrowed. |
| Return Controller Flow | Alur pengembalian dan denda. |
| Database Migrations | Definisi skema. |
| ActivityLog | Pencatatan audit. |
| Project Overview & Domain Rules | Dokumentasi konsep di README/AGENTS. |
| Shared Layout & Partials | Kerangka tampilan. |

### Cara memakai graph

```bash
graphify query "bagaimana alur peminjaman dan pengembalian serta stok"
graphify explain "Loan"
graphify path "Loan" "ActivityLog"
```

Jika `graphify` tidak dikenali:

```powershell
C:\Users\DELL\.local\bin\graphify.exe query "..."
# atau
uv tool run --from graphifyy graphify query "..."
```

Setelah mengubah kode, perbarui graph tanpa biaya LLM:

```bash
graphify update .
```

### Insight dari graph

- `Loan` dan `Tool` adalah **jembatan antar-komunitas** (betweenness tinggi). Perubahan pada keduanya berdampak luas, jadi harus hati-hati.
- Komunitas controller dan tes memiliki kohesi rendah → wajar karena masing-masing controller menangani banyak fitur; bukan masalah, tetapi bisa dipecah bila proyek membesar.
- Beberapa node view (`layouts.app`, `partials.log-table`) hanya punya satu koneksi → dokumentasi tampilan bisa ditingkatkan.

---

## 18. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `could not find driver` | Ekstensi `pdo_mysql` mati | Aktifkan di `php.ini`, restart Laragon. |
| `Access denied for user` | Kredensial `.env` salah | Sesuaikan `DB_USERNAME`/`DB_PASSWORD`. |
| `Unknown database 'peminjaman_alat'` | Database belum dibuat | Buat database kosong, lalu `php artisan migrate --seed`. |
| Foto tidak muncul (404) | `storage:link` belum dijalankan | `php artisan storage:link`. |
| Foto lama masih terlihat | Cache browser | Hard refresh (Ctrl+F5). |
| 403 saat buka halaman | Role tidak sesuai | Login dengan akun yang benar. |
| 419 Page Expired | Token CSRF hilang/kedaluwarsa | Muat ulang form, pastikan `@csrf` ada. |
| Perubahan `.env` tidak terbaca | Config ter-cache | `php artisan config:clear`. |
| Tampilan tanpa CSS | Aset `public/assets` hilang | Pastikan folder aset ada; tidak perlu build. |
| Tes gagal karena database | Konfigurasi tes berubah | Pastikan `phpunit.xml` memakai SQLite `:memory:`. |

Perintah pembersihan yang sering berguna:

```bash
php artisan optimize:clear   # bersihkan cache config, route, view
php artisan migrate:fresh --seed
composer dump-autoload
```

---

## 19. Istilah Laravel untuk Pemula

| Istilah | Penjelasan sederhana |
|---|---|
| **MVC** | Model (data), View (tampilan), Controller (logika) dipisahkan agar rapi. |
| **Route** | Daftar “URL ini dijalankan oleh kode mana”. |
| **Middleware** | Penjaga di antara request dan controller (cek login, cek role). |
| **Controller** | Kode yang mengatur alur satu halaman/aksi. |
| **Model / Eloquent** | Class yang mewakili tabel dan relasinya. |
| **Migration** | “Resep” membuat tabel database lewat kode, bukan klik manual. |
| **Seeder** | Pengisi data awal/contoh. |
| **Factory** | Pembuat data palsu untuk tes. |
| **Blade** | Template HTML dengan sintaks `@if`, `@foreach`, `{{ }}`. |
| **Composer** | Pengunduh library PHP. |
| **Artisan** | Perintah CLI Laravel (`php artisan ...`). |
| **CSRF** | Token pengaman agar form tidak dikirim dari situs lain. |
| **Mass assignment** | Pengisian banyak kolom sekaligus; dibatasi `$fillable`. |
| **Transaksi** | Sekumpulan query yang harus berhasil semua atau batal semua. |
| **`lockForUpdate`** | Mengunci baris database agar tidak diubah bersamaan. |
| **Accessor** | Method yang mengubah cara membaca atribut (contoh `photo_url`). |
| **`abort_unless`** | Menghentikan request dengan kode error bila syarat gagal. |

---

## Lisensi

Proyek pembelajaran (UKK RPL). Bebas dipakai dan dimodifikasi untuk keperluan belajar.

---

> **Tips belajar:** mulai dari `routes/web.php` → pilih satu fitur → baca controller → baca model → buka view. Setelah paham satu fitur (misalnya “Setujui Peminjaman”), fitur lain mengikuti pola yang sama.
