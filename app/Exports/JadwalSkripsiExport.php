<?php

namespace App\Exports;

use App\Models\JadwalSkripsi;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JadwalSkripsiExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    public function collection()
    {
        // Mengambil mahasiswa yang SUDAH terjadwal sidang
        return JadwalSkripsi::withoutGlobalScopes()
            ->with(['pendaftaran.mahasiswa.user'])
            ->orderBy('tanggal', 'asc')
            ->orderBy('waktu_mulai', 'asc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Hari',
            'Tanggal',
            'Waktu',
            'Periode Akademik',
            'Gelombang',
            'NPM',
            'Nama Mahasiswa',
            'Judul Skripsi',
            'Dosen Pembimbing',
            'Dosen Narasumber',
            'Dosen Penguji 1',
            'Dosen Penguji 2',
            'Dosen Penguji 3',
            'Ruang Sidang',
            'Keterangan',
        ];
    }

    public function map($jadwal): array
    {
        // Nomor urut otomatis
        static $no = 0;
        $no++;

        $pendaftaran = $jadwal->pendaftaran;

        $hari = $jadwal->tanggal ? $jadwal->tanggal->translatedFormat('l') : '-';
        $tanggal = $jadwal->tanggal ? $jadwal->tanggal->format('d/m/Y') : '-';
        $waktu = ($jadwal->waktu_mulai && $jadwal->waktu_selesai)
            ? $jadwal->waktu_mulai->format('H:i') . ' - ' . $jadwal->waktu_selesai->format('H:i')
            : '-';

        return [
            $no,
            $hari,
            $tanggal,
            $waktu,
            $pendaftaran->academicPeriod->name ?? '-',
            $pendaftaran->gelombang->name ?? '-',
            $pendaftaran->mahasiswa->npm ?? '',
            $pendaftaran->mahasiswa->user->name ?? '',
            $pendaftaran->judul_skripsi ?? '',
            $pendaftaran->dosen_pembimbing ?? '',
            $pendaftaran->narasumber ?? '',
            $jadwal->dosen_penguji_1 ?? '',
            $jadwal->dosen_penguji_2 ?? '',
            $jadwal->dosen_penguji_3 ?? '',
            $jadwal->ruang ?? '-',
            $jadwal->keterangan ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '198754']], // Warna hijau
            ],
        ];
    }
}
