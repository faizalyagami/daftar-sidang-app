<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AspekPenilaianSkripsi extends Model
{
    use HasFactory;

    protected $table = 'aspek_penilaian_skripsis';
    protected $fillable = ['kategori', 'nama_aspek', 'bobot', 'urutan', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function details()
    {
        return $this->hasMany(PenilaianSkripsiDetail::class, 'aspek_penilaian_skripsi_id');
    }
}
