<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use Illuminate\Database\Seeder;

class AcademicPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $periods = [
            [
                'semester' => 'Ganjil',
                'tahun_akademik' => '2026/2027',
                'start_date' => '2026-09-21',
                'end_date' => '2027-01-23',
                'is_active' => false,
                'skripsi_open' => true,
                'metodologi_open' => true,
                'description' => 'Periode Ganjil 2026/2027',
            ],
            [
                'semester' => 'Genap',
                'tahun_akademik' => '2026/2027',
                'start_date' => '2027-02-08',
                'end_date' => '2027-06-30',
                'is_active' => false,
                'skripsi_open' => true,
                'metodologi_open' => true,
                'description' => 'Periode Genap 2026/2027',
            ],
        ];

        foreach ($periods as $period) {
            AcademicPeriod::updateOrCreate(
                ['semester' => $period['semester'], 'tahun_akademik' => $period['tahun_akademik']],
                $period
            );
        }
    }
}
