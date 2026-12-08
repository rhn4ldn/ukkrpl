<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo (password: "password", di-hash otomatis oleh model User).
        User::create(['name' => 'Admin Rentify', 'email' => 'admin@rentify.test', 'password' => 'password', 'role' => 'admin', 'phone' => '081234567801']);
        User::create(['name' => 'Petugas Rentify', 'email' => 'petugas@rentify.test', 'password' => 'password', 'role' => 'petugas', 'phone' => '081234567802']);
        User::create(['name' => 'Budi Peminjam', 'email' => 'peminjam@rentify.test', 'password' => 'password', 'role' => 'peminjam', 'phone' => '081234567803']);

        $kategori = [];
        foreach (['Elektronik', 'Perkakas', 'Alat Ukur', 'Multimedia'] as $nama) {
            $kategori[$nama] = Category::create(['name' => $nama]);
        }

        $alat = [
            ['Elektronik', 'ALT-001', 'Laptop Asus', 'Laptop untuk praktik pemrograman', 10],
            ['Elektronik', 'ALT-002', 'Solder Listrik', 'Solder 40 watt', 8],
            ['Perkakas', 'ALT-003', 'Obeng Set', 'Satu set obeng presisi', 15],
            ['Perkakas', 'ALT-004', 'Tang Kombinasi', 'Tang potong dan jepit', 12],
            ['Alat Ukur', 'ALT-005', 'Multimeter Digital', 'Pengukur tegangan, arus, dan hambatan', 6],
            ['Alat Ukur', 'ALT-006', 'Jangka Sorong', 'Ketelitian 0,05 mm', 5],
            ['Multimedia', 'ALT-007', 'Proyektor', 'Proyektor 3500 lumens', 3],
            ['Multimedia', 'ALT-008', 'Kamera DSLR', 'Kamera untuk dokumentasi kegiatan', 2],
        ];

        foreach ($alat as [$kat, $kode, $nama, $deskripsi, $stok]) {
            Tool::create([
                'category_id' => $kategori[$kat]->id,
                'code' => $kode,
                'name' => $nama,
                'description' => $deskripsi,
                'total_stock' => $stok,
                'available_stock' => $stok,
                'condition' => 'baik',
            ]);
        }
    }
}
