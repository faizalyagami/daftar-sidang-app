
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pendaftaran_skripsi', 'gelombang_id')) {
            Schema::table('pendaftaran_skripsi', function (Blueprint $table) {
                $table->foreignId('gelombang_id')
                    ->nullable()
                    ->constrained('gelombangs')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pendaftaran_skripsi', 'gelombang_id')) {
            Schema::table('pendaftaran_skripsi', function (Blueprint $table) {
                $table->dropForeign(['gelombang_id']);
                $table->dropColumn('gelombang_id');
            });
        }
    }
};
