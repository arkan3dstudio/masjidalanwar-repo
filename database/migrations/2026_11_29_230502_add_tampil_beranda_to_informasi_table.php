<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saklar per konten: tampil di beranda atau tidak (default tampil).
     */
    public function up(): void
    {
        Schema::table('informasi', function (Blueprint $table) {
            $table->boolean('tampil_beranda')->default(true)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('informasi', function (Blueprint $table) {
            $table->dropColumn('tampil_beranda');
        });
    }
};
