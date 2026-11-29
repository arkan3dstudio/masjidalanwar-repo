<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanggal boleh kosong (dipakai kajian tanpa tanggal tertentu). Urutan memakai created_at bila kosong.
     */
    public function up(): void
    {
        Schema::table('informasi', function (Blueprint $table) {
            $table->dateTime('tanggal')->nullable()->change();
        });
    }

    /**
     * Kembalikan ke wajib; baris kosong diisi tanggal dibuat agar tidak gagal.
     */
    public function down(): void
    {
        DB::table('informasi')->whereNull('tanggal')->update(['tanggal' => DB::raw('created_at')]);

        Schema::table('informasi', function (Blueprint $table) {
            $table->dateTime('tanggal')->nullable(false)->change();
        });
    }
};
