<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gelombang extends Model
{
    use HasFactory;

    protected $fillable = ['academic_period_id', 'name', 'is_active'];

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class);
    }
}
