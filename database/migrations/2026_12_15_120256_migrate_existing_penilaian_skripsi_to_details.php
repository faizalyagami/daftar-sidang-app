<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Kalau tabel aspek sudah punya data, kita mapping berdasarkan nama aspek
        $aspects = DB::table('aspek_penilaian_skripsis')->get();
        if ($aspects->isEmpty()) {
            return; // belum di-seed, skip
        }

        $aspectMap = [];
        foreach ($aspects as $a) {
            $aspectMap[$a->nama_aspek] = $a->id;
        }

        $mapping = [
            'Fenomena'                             => 'nilai_fenomena',
            'Variabel'                             => 'nilai_variabel',
            'Teori dan metode'                     => 'nilai_teori_metode',
            'Alat ukur'                            => 'nilai_alat_ukur',
            'Analisis'                             => 'nilai_analisis',
            'Simpulan saran'                       => 'nilai_simpulan_saran',
            'Presentasi (Verbalisasi & Argumentasi)' => 'nilai_presentasi',
        ];

        $now = now();
        $penilaians = DB::table('penilaian_skripsi')->get();

        foreach ($penilaians as $p) {
            foreach ($mapping as $namaAspek => $kolom) {
                if (!isset($aspectMap[$namaAspek])) {
                    continue;
                }

                $nilai = $p->$kolom ?? 0;
                $bobot = DB::table('aspek_penilaian_skripsis')
                    ->where('id', $aspectMap[$namaAspek])
                    ->value('bobot') ?? 0;
                $jumlah = $nilai * $bobot;

                DB::table('penilaian_skripsi_details')->updateOrInsert(
                    [
                        'penilaian_skripsi_id'       => $p->id,
                        'aspek_penilaian_skripsi_id' => $aspectMap[$namaAspek],
                    ],
                    [
                        'nilai'      => $nilai,
                        'jumlah'     => $jumlah,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        DB::table('penilaian_skripsi_details')->truncate();
    }
};
