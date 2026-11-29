<?php

use App\Enums\Kategori;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DonasiController;
use App\Http\Controllers\InformasiController;
use App\Http\Controllers\JamDigitalController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\SetBahasa;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/id');

Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::prefix('{lang}')
    ->whereIn('lang', ['id', 'en'])
    ->middleware(SetBahasa::class)
    ->group(function (): void {
        Route::get('/', BerandaController::class)->name('beranda');
        Route::get('profil', [ProfilController::class, 'index'])->name('profil');
        Route::get('profil/kepengurusan', [ProfilController::class, 'kepengurusan'])->name('profil.kepengurusan');
        Route::get('donasi', DonasiController::class)->name('donasi');
        Route::get('jam-digital', JamDigitalController::class)->name('jam-digital');
        Route::get('jam-digital/versi', [JamDigitalController::class, 'versi'])->name('jam-digital.versi');

        Route::get('informasi/{kategori}', [InformasiController::class, 'index'])
            ->whereIn('kategori', array_column(Kategori::cases(), 'value'))
            ->name('informasi.index');
        Route::get('informasi/{kategori}/{slug}', [InformasiController::class, 'show'])
            ->whereIn('kategori', array_column(Kategori::cases(), 'value'))
            ->name('informasi.show');
    });
