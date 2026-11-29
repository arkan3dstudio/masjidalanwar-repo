<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu tabel untuk semua jenis konten (berita, agenda, artikel, kajian, video, layanan, ...).
     * Kolom bertipe json menyimpan teks dua bahasa: {"id": "...", "en": "..."}.
     */
    public function up(): void
    {
        Schema::create('informasi', function (Blueprint $table) {
            $table->id();
            $table->json('judul');
            $table->string('slug')->unique();
            $table->string('kategori')->index();
            $table->string('sub_kategori')->nullable();
            $table->dateTime('tanggal')->index();
            $table->string('gambar')->nullable();
            $table->json('ringkasan')->nullable();
            $table->json('isi')->nullable();
            $table->dateTime('agenda_mulai')->nullable();
            $table->dateTime('agenda_selesai')->nullable();
            $table->json('agenda_tempat')->nullable();
            $table->string('agenda_tautan')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('meta_judul')->nullable();
            $table->string('meta_deskripsi', 300)->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamps();

            $table->index(['kategori', 'status', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('informasi');
    }
};
