<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenilaianSkripsiDetail extends Model
{
    use HasFactory;

    protected $table = 'penilaian_skripsi_details';
    protected $fillable = ['penilaian_skripsi_id', 'aspek_penilaian_skripsi_id', 'nilai', 'jumlah'];

    public function penilaian()
    {
        return $this->belongsTo(PenilaianSkripsi::class, 'penilaian_skripsi_id');
    }

    public function aspek()
    {
        return $this->belongsTo(AspekPenilaianSkripsi::class, 'aspek_penilaian_skripsi_id');
    }
}
