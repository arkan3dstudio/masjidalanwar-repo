<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jadwal rutin teks bebas dua bahasa untuk kajian pekanan, mis. {"id": "Setiap Ahad, ba'da Subuh"}.
     */
    public function up(): void
    {
        Schema::table('informasi', function (Blueprint $table) {
            $table->json('waktu_rutin')->nullable()->after('agenda_tautan');
        });
    }

    public function down(): void
    {
        Schema::table('informasi', function (Blueprint $table) {
            $table->dropColumn('waktu_rutin');
        });
    }
};
