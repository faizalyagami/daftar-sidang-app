<?php

namespace App\Imports;

use App\Models\Dosen;
use App\Models\JadwalSkripsi;
use App\Models\PendaftaranSkripsi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class JadwalSkripsiImport implements ToCollection, WithHeadingRow
{
    public int $successCount = 0;
    public int $skipCount = 0;
    public array $errors = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // baris excel (header = baris 1)

            // Ambil NPM (support beberapa kemungkinan header)
            $npm = trim((string) ($row['npm'] ?? ''));
            if (!$npm) {
                continue; // baris kosong / bukan data
            }

            $pendaftaran = PendaftaranSkripsi::withoutGlobalScopes()
                ->with('mahasiswa.user')
                ->whereHas('mahasiswa', fn($q) => $q->where('npm', $npm))
                ->where('status', 'approved')
                ->first();

            if (!$pendaftaran) {
                $this->errors[] = "Baris {$rowNumber}: NPM {$npm} tidak ditemukan atau status belum approved.";
                $this->skipCount++;
                continue;
            }

            if ($pendaftaran->jadwal) {
                $this->errors[] = "Baris {$rowNumber}: Jadwal untuk NPM {$npm} sudah ada, dilewati.";
                $this->skipCount++;
                continue;
            }

            // ---------- Parse tanggal ----------
            $tanggalRaw = $row['tanggal_sidang_ddmmyyyy']
                ?? $row['tanggal_sidang']
                ?? $row['tanggal']
                ?? null;
            $tanggal = $this->parseDate($tanggalRaw);
            if (!$tanggal) {
                $this->errors[] = "Baris {$rowNumber}: Tanggal tidak valid ('{$tanggalRaw}'). Gunakan format dd/mm/yyyy.";
                $this->skipCount++;
                continue;
            }

            // ---------- Parse waktu ----------
            $waktuMulai   = $this->parseTime($row['waktu_mulai_hhmm']   ?? $row['waktu_mulai']   ?? null);
            $waktuSelesai = $this->parseTime($row['waktu_selesai_hhmm'] ?? $row['waktu_selesai'] ?? null);

            if (!$waktuMulai || !$waktuSelesai) {
                $this->errors[] = "Baris {$rowNumber}: Waktu tidak valid. Gunakan format HH:MM.";
                $this->skipCount++;
                continue;
            }
            if ($waktuSelesai <= $waktuMulai) {
                $this->errors[] = "Baris {$rowNumber}: Waktu selesai harus lebih besar dari waktu mulai.";
                $this->skipCount++;
                continue;
            }

            // ---------- Lookup dosen penguji 2 & 3 ----------
            $namaP2 = trim((string) ($row['dosen_penguji_2_nama'] ?? $row['dosen_penguji_2'] ?? ''));
            $namaP3 = trim((string) ($row['dosen_penguji_3_nama'] ?? $row['dosen_penguji_3'] ?? ''));

            $dosen2 = $namaP2 ? $this->findDosen($namaP2) : null;
            $dosen3 = $namaP3 ? $this->findDosen($namaP3) : null;

            if ($namaP2 && !$dosen2) {
                $this->errors[] = "Baris {$rowNumber}: Dosen penguji 2 '{$namaP2}' tidak ditemukan di database.";
                $this->skipCount++;
                continue;
            }
            if ($namaP3 && !$dosen3) {
                $this->errors[] = "Baris {$rowNumber}: Dosen penguji 3 '{$namaP3}' tidak ditemukan di database.";
                $this->skipCount++;
                continue;
            }
            if ($dosen2 && $dosen3 && $dosen2->id === $dosen3->id) {
                $this->errors[] = "Baris {$rowNumber}: Penguji 2 dan Penguji 3 tidak boleh dosen yang sama.";
                $this->skipCount++;
                continue;
            }

            // ---------- Dosen pembimbing = penguji 1 ----------
            $dosen1 = null;
            if ($pendaftaran->dosen_pembimbing_id) {
                $dosen1 = Dosen::find($pendaftaran->dosen_pembimbing_id);
            } elseif ($pendaftaran->dosen_pembimbing) {
                $dosen1 = $this->findDosen($pendaftaran->dosen_pembimbing);
            }

            // ---------- Simpan ----------
            JadwalSkripsi::create([
                'pendaftaran_id'     => $pendaftaran->id,
                'tanggal'            => $tanggal,
                'waktu_mulai'        => $waktuMulai,
                'waktu_selesai'      => $waktuSelesai,
                'ruang'              => $row['ruang_sidang'] ?? $row['ruang'] ?? null,

                'dosen_penguji_1_id' => $dosen1->id ?? null,
                'dosen_penguji_2_id' => $dosen2->id ?? null,
                'dosen_penguji_3_id' => $dosen3->id ?? null,

                'dosen_penguji_1'    => $dosen1->name ?? ($pendaftaran->dosen_pembimbing ?? null),
                'dosen_penguji_2'    => $dosen2->name ?? null,
                'dosen_penguji_3'    => $dosen3->name ?? null,

                'keterangan'         => $row['keterangan'] ?? null,
                'status'             => 'terjadwal',
            ]);

            $this->successCount++;
        }
    }

    private function findDosen(string $name): ?Dosen
    {
        $clean = preg_replace('/\s+/', ' ', trim($name));
        return Dosen::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($clean)])->first();
    }

    private function parseDate($value): ?string
    {
        if ($value === null || $value === '') return null;

        // Excel serial number
        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        $value = trim((string) $value);

        // dd/mm/yyyy
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        // yyyy-mm-dd
        if (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})$#', $value, $m)) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        // fallback
        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseTime($value): ?string
    {
        if ($value === null || $value === '') return null;

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('H:i:s');
            } catch (\Throwable $e) {
            }
        }

        $value = trim((string) $value);
        if (preg_match('#^(\d{1,2}):(\d{2})#', $value, $m)) {
            return sprintf('%02d:%02d:00', $m[1], $m[2]);
        }
        // Excel kadang baca sebagai "8.30" (titik)
        if (preg_match('#^(\d{1,2})\.(\d{2})$#', $value, $m)) {
            return sprintf('%02d:%02d:00', $m[1], $m[2]);
        }
        return null;
    }
}
