<?php

namespace App\Exports;

use App\Models\JadwalSkripsi;
use App\Models\PenilaianSkripsi;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NilaiSidangExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    public function collection()
    {
        return JadwalSkripsi::withoutGlobalScopes()
            ->with([
                'pendaftaran.mahasiswa.user',
                'pendaftaran.dosenPembimbing',
                'penguji1',
                'penguji2',
                'penguji3',
            ])
            ->orderBy('tanggal', 'asc')
            ->orderBy('waktu_mulai', 'asc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'NPM',
            'Nama Mahasiswa',
            'Nama Pembimbing',
            'Penguji',
            'Nilai Sidang',
            'Huruf Mutu',
        ];
    }

    public function map($jadwal): array
    {
        static $no = 0;
        $no++;

        $pendaftaran = $jadwal->pendaftaran;

        // ---- Nama Pembimbing ----
        $pembimbing = $pendaftaran->dosen_pembimbing
            ?? $pendaftaran->dosenPembimbing->name
            ?? $jadwal->dosen_penguji_1
            ?? $jadwal->penguji1->name
            ?? '-';

        // ---- Penguji 2 & 3 (string name, fallback dari relasi) ----
        $penguji2 = $jadwal->dosen_penguji_2 ?? $jadwal->penguji2->name ?? null;
        $penguji3 = $jadwal->dosen_penguji_3 ?? $jadwal->penguji3->name ?? null;

        $pengujiList = array_filter([$penguji2, $penguji3]);
        $pengujiText = $pengujiList ? implode(' | ', $pengujiList) : '-';

        // ---- Nilai Kumulatif (live dari penilaian yang completed) ----
        $nilai = $this->hitungNilaiKumulatif($jadwal);

        return [
            $no,
            $pendaftaran->mahasiswa->npm ?? '',
            $pendaftaran->mahasiswa->user->name ?? '',
            $pembimbing,
            $pengujiText,
            $nilai['ada_data'] ? number_format($nilai['total'], 2) : '-',
            $nilai['ada_data'] ? $nilai['huruf_mutu'] : '-',
        ];
    }

    /**
     * Hitung nilai kumulatif live dari penilaian yang is_completed=true.
     * Bobot: Pembimbing 40%, Penguji 2 30%, Penguji 3 30%.
     */
    private function hitungNilaiKumulatif($jadwal): array
    {
        $penilaians = PenilaianSkripsi::where('jadwal_skripsi_id', $jadwal->id)
            ->where('is_completed', true)
            ->get()
            ->keyBy('dosen_id');

        $pengujiList = [
            ['id' => $jadwal->dosen_penguji_1_id, 'bobot' => 40],
            ['id' => $jadwal->dosen_penguji_2_id, 'bobot' => 30],
            ['id' => $jadwal->dosen_penguji_3_id, 'bobot' => 30],
        ];

        $total = 0;
        $adaData = false;

        foreach ($pengujiList as $p) {
            if (!$p['id']) continue;

            $pn = $penilaians[$p['id']] ?? null;
            if ($pn) {
                $adaData = true;
                $total += ($pn->nilai_akhir ?? 0) * $p['bobot'] / 100;
            }
        }

        return [
            'total'      => round($total, 2),
            'huruf_mutu' => $adaData ? $this->hitungHurufMutu($total) : '-',
            'ada_data'   => $adaData,
        ];
    }

    private function hitungHurufMutu($nilai): string
    {
        if ($nilai <= 44.00) return 'E';
        if ($nilai <= 55.49) return 'D';
        if ($nilai <= 59.49) return 'C';
        if ($nilai <= 63.49) return 'C+';
        if ($nilai <= 67.49) return 'B-';
        if ($nilai <= 71.49) return 'B';
        if ($nilai <= 75.49) return 'B+';
        if ($nilai <= 79.50) return 'A-';
        return 'A';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '6F42C1']],
            ],
        ];
    }
}
