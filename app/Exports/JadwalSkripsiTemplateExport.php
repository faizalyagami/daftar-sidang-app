<?php

namespace App\Exports;

use App\Models\PendaftaranSkripsi;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Override;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JadwalSkripsiTemplateExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return PendaftaranSkripsi::withoutGlobalScopes()
            ->with(['mahasiswa.user'])
            ->where('status', 'approved')
            ->whereDoesntHave('jadwal')
            ->get();
    }

    public function headings(): array
    {
        return [
            'NPM',
            'Nama',
            'Periode Akademik',
            'Gelombang',
            'Judul Skripsi',
            'Dosen Pembimbing',
            'Dosen Narasumber',
            'Tanggal Sidang (dd/mm/yyyy)',
            'Waktu Mulai (HH:MM)',
            'Waktu Selesai (HH:MM)',
            'Ruang Sidang',
            'Dosen Penguji 2 (Nama)',
            'Dosen Penguji 3 (Nama)',
            'Keterangan',
        ];
    }

    public function map($item): array
    {
        return [
            $item->mahasiswa->npm ?? '',
            $item->mahasiswa->user->name ?? '',
            $item->academicPeriod->name ?? '',
            $item->gelombang->name ?? '',
            $item->judul_skripsi ?? '',
            $item->dosen_pembimbing ?? '',
            $item->narasumber ?? '',
            '',
            '',
            '',
            '',
            '',
            '',
            ''
        ];
    }

    #[Override]
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '667EEA']]],
        ];
    }
}
