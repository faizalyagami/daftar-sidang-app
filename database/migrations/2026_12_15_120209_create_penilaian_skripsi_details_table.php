<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian_skripsi_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penilaian_skripsi_id')
                ->constrained('penilaian_skripsi')
                ->onDelete('cascade');
            $table->foreignId('aspek_penilaian_skripsi_id')
                ->constrained('aspek_penilaian_skripsis')
                ->onDelete('cascade');
            $table->decimal('nilai', 8, 2)->default(0);
            $table->decimal('jumlah', 8, 2)->default(0);
            $table->timestamps();

            $table->unique(
                ['penilaian_skripsi_id', 'aspek_penilaian_skripsi_id'],
                'penilaian_aspek_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_skripsi_details');
    }
};
