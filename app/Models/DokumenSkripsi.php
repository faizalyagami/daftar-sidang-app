<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DokumenSkripsi extends Model
{
    use HasFactory;

    protected $table = 'dokumen_skripsi';

    protected $fillable = ['pendaftaran_id', 'jenis_dokumen', 'file_path', 'link_url'];

    public function pendaftaran()
    {
        return $this->belongsTo(PendaftaranSkripsi::class, 'pendaftaran_id');
    }

    public function getUrlAttribute(): ?string
    {
        if (!empty($this->link_url)) {
            return $this->link_url;
        }
        if (!empty($this->file_path)) {
            return Storage::url($this->file_path);
        }
        return null;
    }

    public function getSumberAttribute(): string
    {
        if (!empty($this->link_url)) return 'gdrive';
        if (!empty($this->file_path)) return 'upload';
        return 'kosong';
    }

    public function isGdrive(): bool
    {
        return !empty($this->link_url);
    }
}
