<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AspekPenilaianSkripsiSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $defaults = [
            ['kategori' => 'Skripsi',    'nama_aspek' => 'Fenomena',                               'bobot' => 2, 'urutan' => 1],
            ['kategori' => 'Skripsi',    'nama_aspek' => 'Variabel',                               'bobot' => 2, 'urutan' => 2],
            ['kategori' => 'Skripsi',    'nama_aspek' => 'Teori dan metode',                       'bobot' => 2, 'urutan' => 3],
            ['kategori' => 'Skripsi',    'nama_aspek' => 'Alat ukur',                              'bobot' => 1, 'urutan' => 4],
            ['kategori' => 'Skripsi',    'nama_aspek' => 'Analisis',                               'bobot' => 1, 'urutan' => 5],
            ['kategori' => 'Skripsi',    'nama_aspek' => 'Simpulan saran',                         'bobot' => 1, 'urutan' => 6],
            ['kategori' => 'Presentasi', 'nama_aspek' => 'Presentasi (Verbalisasi & Argumentasi)', 'bobot' => 1, 'urutan' => 7],
        ];

        foreach ($defaults as $row) {
            // idempotent — jangan sampai duplikat kalau seeder dijalankan ulang
            $exists = DB::table('aspek_penilaian_skripsis')
                ->where('kategori', $row['kategori'])
                ->where('nama_aspek', $row['nama_aspek'])
                ->exists();

            if (!$exists) {
                DB::table('aspek_penilaian_skripsis')->insert(array_merge($row, [
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }
}
