<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('gelombangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->onDelete('cascade');
            $table->string('name'); // Contoh: Term 1, Term 2, Term 3
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('pendaftaran_skripsi', function (Blueprint $table) {
            $table->foreignId('gelombang_id')->nullable()->constrained('gelombangs')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gelombangs');
    }
};
