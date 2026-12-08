# Project Instructions

Aplikasi Peminjaman Alat — Laravel 13 + MySQL + Blade, tema Rentify statis (tanpa build frontend), Alpine.js + Livewire 4 untuk interaksi reaktif.

## Graph-first workflow

Graph pengetahuan project ada di `graphify-out/`:

- `GRAPH_REPORT.md` — arsitektur, god nodes, komunitas, knowledge gaps.
- `graph.json` — data graph untuk query.
- `graph.html` — visualisasi interaktif (buka di browser).

Sebelum menjelajahi kode:

1. Baca `graphify-out/GRAPH_REPORT.md` untuk konteks arsitektur.
2. Untuk pertanyaan spesifik, jalankan `graphify query "<pertanyaan>"`.
   Gunakan `graphify explain "<node>"` atau `graphify path "A" "B"` untuk relasi.
3. Baca file sumber hanya jika graph tidak memuat detail yang dibutuhkan, file tersebut baru/berubah, atau user meminta isi file.
4. Jangan scan seluruh repo atau membaca semua file hanya "untuk aman".

Graph dibuat 2026-12-02 dari 80 file kode + README: 414 node, 761 edge, 49 komunitas.
Aset template (`public/assets/css`, `fonts`, `images`, `libs`) dan runtime (`storage`, `bootstrap/cache`) dikecualikan lewat `.graphifyignore`.

## Refresh graph

- Setelah mengubah kode: `graphify update .` (AST-only, tanpa LLM).
- Setelah menambah/mengubah dokumen penting atau ingin rebuild penuh: minta agent menjalankan skill `graphify` pada project ini.
- Jika `graphify` belum dikenali di shell, pakai `C:\Users\DELL\.local\bin\graphify.exe` atau `uv tool run --from graphifyy graphify ...`.

## Project notes

- Role: `admin`, `petugas`, `peminjam`; dicek oleh `App\Http\Middleware\RoleMiddleware`.
- Alur: `pending` → `borrowed` (setujui, stok langsung berkurang) atau `rejected` (tolak, stok tetap) → `returned` (konfirmasi pengembalian). Status `approved` hanya untuk data lama dan dinormalisasi ke `borrowed` tanpa mengubah stok; stok dan denda ada di `Loan`, `Tool`, `LoanReturn`.
- Semua aksi penting dicatat lewat `ActivityLog::record()`.
