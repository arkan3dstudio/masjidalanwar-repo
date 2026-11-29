<?php

namespace App\Filament\Pages;

use App\Filament\Support\Kolom;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DonasiMasjid extends HalamanPengaturan
{
    protected static string $kunci = 'donasi';

    protected static ?string $title = 'Donasi';

    protected static ?string $slug = 'donasi';

    protected static string|UnitEnum|null $navigationGroup = 'Halaman';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 2;

    /**
     * Data rekening rawan disalahgunakan penipu: hanya admin yang boleh mengubah.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Kolom::duaBahasa('Judul', fn (string $l) => TextInput::make("judul.{$l}")->placeholder('Infak & Sedekah')),
            Kolom::duaBahasa('Deskripsi', fn (string $l) => Textarea::make("deskripsi.{$l}")->rows(3)),
            Kolom::gambar('qris', 'donasi', 'Gambar QRIS'),
            Repeater::make('rekening')
                ->label('Rekening bank')
                ->addActionLabel('Tambah rekening')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('bank')->required(),
                    TextInput::make('nomor')->label('Nomor rekening')->required(),
                    TextInput::make('atas_nama')->label('Atas nama')->required(),
                ]),
            Kolom::duaBahasa('Catatan', fn (string $l) => Textarea::make("catatan.{$l}")->rows(2)
                ->helperText('Mis. konfirmasi donasi via WhatsApp.')),
        ]);
    }
}
