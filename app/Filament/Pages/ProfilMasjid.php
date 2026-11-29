<?php

namespace App\Filament\Pages;

use App\Filament\Support\Kolom;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ProfilMasjid extends HalamanPengaturan
{
    protected static string $kunci = 'profil';

    protected static ?string $title = 'Profil Masjid';

    protected static ?string $slug = 'profil-masjid';

    protected static string|UnitEnum|null $navigationGroup = 'Halaman';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 1;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Profil')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('Sejarah')->schema([
                    Kolom::gambar('gambar_sejarah', 'profil', 'Foto masjid')
                        ->helperText('Tampil di beranda (bagian Tentang Kami) dan halaman profil.'),
                    Kolom::duaBahasa('Sejarah', fn (string $l) => Kolom::editor("sejarah.{$l}", 'profil')),
                ]),
                Tab::make('Visi & Misi')->schema([
                    Kolom::duaBahasa('Visi', fn (string $l) => Textarea::make("visi.{$l}")->rows(3)),
                    Repeater::make('misi')
                        ->label('Misi')
                        ->addActionLabel('Tambah butir misi')
                        ->reorderableWithButtons()
                        ->schema([
                            Kolom::duaBahasa('Butir misi', fn (string $l) => TextInput::make("butir.{$l}"), wajib: true),
                        ]),
                ]),
                Tab::make('Kepengurusan')->schema([
                    TextInput::make('periode')->label('Periode')->helperText('Mis. 2026–2030'),
                    Repeater::make('kepengurusan')
                        ->label('Pengurus')
                        ->helperText('Disimpan sebagai data (bukan gambar) agar selalu tampil rapi. Pengurus dengan kelompok yang sama ditampilkan bersama.')
                        ->addActionLabel('Tambah pengurus')
                        ->reorderableWithButtons()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['nama'] ?? null)
                        ->schema([
                            TextInput::make('nama')->label('Nama')->required(),
                            Kolom::duaBahasa('Jabatan', fn (string $l) => TextInput::make("jabatan.{$l}"), wajib: true),
                            Kolom::duaBahasa('Kelompok', fn (string $l) => TextInput::make("kelompok.{$l}")
                                ->helperText('Mis. Pembina, Pengurus Harian, Bidang Dakwah')),
                            Kolom::gambar('foto', 'pengurus', 'Foto')->helperText('Persegi, wajah di tengah.'),
                        ]),
                ]),
            ]),
        ]);
    }
}
