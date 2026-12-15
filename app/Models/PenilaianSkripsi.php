<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenilaianSkripsi extends Model
{
    use HasFactory;

    protected $table = 'penilaian_skripsi';

    protected $fillable = [
        'jadwal_skripsi_id',
        'dosen_id',
        'nama_dosen_penguji',
        'bobot',
        'nilai',
        'jumlah',
        'nilai_fenomena',
        'nilai_variabel',
        'nilai_teori_metode',
        'nilai_alat_ukur',
        'nilai_analisis',
        'nilai_simpulan_saran',
        'nilai_presentasi',
        'nilai_akhir',
        'catatan',
        'is_completed'
    ];

    protected $casts = [
        'is_completed' => 'boolean'
    ];

    public function jadwal()
    {
        return $this->belongsTo(JadwalSkripsi::class, 'jadwal_skripsi_id');
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function details()
    {
        return $this->hasMany(PenilaianSkripsiDetail::class, 'penilaian_skripsi_id');
    }

    public function hitungJumlah()
    {
        $details = $this->details()->with('aspek')->get();
        $total = 0;
        $totalBobot = 0;

        foreach ($details as $detail) {
            $bobot = $detail->aspek->bobot ?? 0;
            $jumlah = $detail->nilai * $bobot;
            $detail->jumlah = $jumlah;
            $detail->save();

            $total += $jumlah;
            $totalBobot += $bobot;
        }

        $this->jumlah = $total;
        $this->nilai_akhir = $totalBobot > 0 ? $total / $totalBobot : 0;

        return $this;
    }
}
