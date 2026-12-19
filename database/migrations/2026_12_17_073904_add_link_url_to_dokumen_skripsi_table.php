<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumen_skripsi', function (Blueprint $table) {
            if (!Schema::hasColumn('dokumen_skripsi', 'link_url')) {
                $table->string('link_url', 500)->nullable()->after('file_path');
            }
            // file_path harus nullable karena mode gdrive tidak mengisi ini
            $table->string('file_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('dokumen_skripsi', function (Blueprint $table) {
            if (Schema::hasColumn('dokumen_skripsi', 'link_url')) {
                $table->dropColumn('link_url');
            }
        });
    }
};
