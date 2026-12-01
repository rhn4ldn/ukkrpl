# Aplikasi Peminjaman Alat (UKK RPL)

Laravel 13 + MySQL + Blade. Tampilan memakai tema Alton (aset statis di `public/assets`, tanpa build frontend).

## Menjalankan
```bash
composer install
cp .env.example .env && php artisan key:generate
# buat database MySQL kosong bernama peminjaman_alat, lalu:
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

## Akun demo (password: `password`)
| Role | Email |
|---|---|
| Admin | admin@alton.test |
| Petugas | petugas@alton.test |
| Peminjam | peminjam@alton.test |

## Alur
peminjam mengajukan (`pending`) -> petugas setujui (`approved`, stok berkurang) / tolak (`rejected`) -> alat diserahkan (`borrowed`) -> peminjam ajukan pengembalian -> petugas konfirmasi (`returned`, stok kembali, denda bila terlambat). Semua aksi tercatat di Log Aktivitas.

## Foto alat
- Setiap alat punya foto opsional (`tools.photo`). Alat tanpa foto otomatis memakai template `public/assets/images/tool-placeholder.svg` (termasuk data seeder).
- **Admin & petugas** boleh mengunggah, mengganti, dan menghapus foto alat lewat tombol di kartu halaman `/alat` (dengan pratinjau sebelum simpan). **Peminjam hanya melihat** foto.
- Hanya **admin** yang boleh menambah/mengubah data alat lain (kode, nama, kategori, stok, kondisi) atau menghapus alat. Admin juga dapat mengunggah foto dari form tambah/ubah alat.
- Format JPG/JPEG/PNG/WEBP, maksimal 2 MB. Foto disimpan di `storage/app/public/tools` (jalankan `php artisan storage:link`). Halaman `/alat` menampilkan grid kartu responsif dengan pencarian nama/kode dan filter kategori.

## ERD
`users` 1:N `loans` <-> `categories` 1:N `tools` <-> `tools` 1:N `loans` <-> `loans` 1:N `returns` <-> `users` 1:N `activity_logs`

## Skenario uji (otomatis: `php artisan test`)
| # | Kasus | Hasil yang diharapkan | Berkas tes |
|---|---|---|---|
| 1 | Login akun valid / password salah / email tidak terdaftar | Valid masuk dashboard; salah gagal + pesan error | AuthTest |
| 2 | Admin menambah alat (+ validasi form) | Tersimpan di DB; input salah ditolak | ToolTest |
| 3 | Peminjam mengajukan pinjam | Status `pending`, stok belum berubah | LoanFlowTest |
| 4 | Petugas setujui; stok kurang | Stok berkurang; stok tidak pernah negatif | LoanFlowTest |
| 5 | Pengembalian (tepat waktu / terlambat) | Status `returned`, stok kembali, denda otomatis | LoanFlowTest |
| 6 | Cek hak akses tiap role | Akses ilegal -> 403 / redirect login | AccessControlTest |
| 7 | Foto alat: admin/petugas unggah, ganti, hapus; peminjam/tamu ditolak; validasi file; foto lama ikut terhapus | Foto tersimpan, URL template untuk alat tanpa foto, hak akses & validasi sesuai aturan | ToolTest |
