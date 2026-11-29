<?php

namespace App\Filament\Support;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Pembuat kolom form yang dipakai berulang di admin.
 */
class Kolom
{
    /**
     * Kolom dua bahasa: tab "Indonesia" dan "English".
     * Nilai disimpan sebagai {"id": "...", "en": "..."} pada kolom JSON.
     * Versi Inggris boleh kosong → situs memakai versi Indonesia.
     *
     * @param  Closure(string $locale): Field  $buatField  menerima 'id' atau 'en', mengembalikan field bernama "{nama}.{locale}"
     */
    public static function duaBahasa(string $label, Closure $buatField, bool $wajib = false): Tabs
    {
        $id = $buatField('id')->label($label)->required($wajib);
        $en = $buatField('en')->label($label.' (English)')
            ->helperText('Opsional. Bila kosong, versi Indonesia yang ditampilkan.');

        return Tabs::make($label)
            ->tabs([
                Tab::make('Indonesia')->schema([$id]),
                Tab::make('English')->schema([$en]),
            ])
            ->columnSpanFull();
    }

    /**
     * Upload gambar ke folder public/uploads/{direktori}.
     */
    public static function gambar(string $nama, string $direktori, ?string $label = null): FileUpload
    {
        return FileUpload::make($nama)
            ->label($label ?? 'Gambar')
            ->image()
            ->imageEditor()
            ->disk('uploads')
            ->directory($direktori)
            ->visibility('public')
            ->maxSize(4096)
            ->helperText('JPG/PNG/WebP, maks. 4 MB. Kompres foto besar dulu agar situs tetap cepat.');
    }

    /**
     * Editor teks kaya (HTML). Gambar di dalam isi ikut tersimpan di public/uploads/{direktori}.
     */
    public static function editor(string $nama, string $direktori): RichEditor
    {
        return RichEditor::make($nama)
            ->fileAttachmentsDisk('uploads')
            ->fileAttachmentsDirectory($direktori)
            ->fileAttachmentsVisibility('public');
    }
}
