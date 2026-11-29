<?php

namespace App\Filament\Pages;

use App\Enums\Kategori;
use App\Filament\Support\Kolom;
use App\Models\Setting;
use App\Support\Situs;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PengaturanSitus extends HalamanPengaturan
{
    protected static string $kunci = 'pengaturan';

    protected static ?string $title = 'Pengaturan Situs';

    protected static ?string $slug = 'pengaturan-situs';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    /**
     * Hanya admin: berisi identitas, kontak, dan tampilan beranda.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    /**
     * Saklar yang belum pernah disimpan dianggap "semua aktif", agar menyimpan form tidak mematikannya.
     */
    public function mount(): void
    {
        $this->form->fill([
            'bagian_beranda' => array_keys(Situs::BAGIAN_BERANDA),
            'kategori_aktif' => array_column(Kategori::cases(), 'value'),
            'halaman_aktif' => array_keys(Situs::HALAMAN),
            'jumlah_per_bagian' => 4,
            ...Setting::ambil(static::$kunci),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Pengaturan')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('Identitas')->schema([
                    TextInput::make('nama_masjid')->label('Nama masjid')->required()->default('Masjid Al-Anwar'),
                    Kolom::duaBahasa('Tagline', fn (string $l) => TextInput::make("tagline.{$l}")->maxLength(150)),
                    Kolom::duaBahasa('Deskripsi singkat', fn (string $l) => Textarea::make("deskripsi.{$l}")->rows(3)->maxLength(500)
                        ->helperText('Dipakai di beranda, footer, dan deskripsi di Google.')),
                    Grid::make(2)->schema([
                        Kolom::gambar('logo', 'situs', 'Logo (latar terang)')
                            ->helperText('Sebaiknya ikon persegi tanpa teks, ± 512×512 px.'),
                        Kolom::gambar('logo_putih', 'situs', 'Logo (latar gelap)'),
                    ]),
                ]),
                Tab::make('Beranda')->schema([
                    CheckboxList::make('bagian_beranda')
                        ->label('Bagian yang tampil di beranda')
                        ->options(Situs::BAGIAN_BERANDA)
                        ->columns(4)
                        ->bulkToggleable()
                        ->helperText('Hilangkan centang untuk menyembunyikan bagian. Konten tertentu bisa disembunyikan dari beranda lewat saklar "Tampilkan di beranda" di form konten.'),
                    Kolom::duaBahasa('Salam pembuka', fn (string $l) => TextInput::make("salam.{$l}")->maxLength(60)
                        ->placeholder("Assalamu'alaikum")
                        ->helperText('Teks kecil emas di atas judul hero. Kosong = "Assalamu\'alaikum".')),
                    Kolom::duaBahasa('Judul sambutan', fn (string $l) => TextInput::make("judul_sambutan.{$l}")->maxLength(120)
                        ->placeholder('Selamat Datang di Masjid Al-Anwar')
                        ->helperText('Judul besar hero bila slide tidak punya judul sendiri. Kosong = "Selamat Datang di" + nama masjid.')),
                    Repeater::make('hero_slides')
                        ->label('Slide hero (gambar besar di atas beranda)')
                        ->maxItems(6)
                        ->collapsible()
                        ->addActionLabel('Tambah slide')
                        ->schema([
                            Kolom::gambar('gambar', 'hero')->required()
                                ->helperText('Landscape, lebar minimal 1920 px.'),
                            Kolom::duaBahasa('Judul', fn (string $l) => TextInput::make("judul.{$l}")->maxLength(120)),
                            Kolom::duaBahasa('Subjudul', fn (string $l) => TextInput::make("subjudul.{$l}")->maxLength(200)),
                        ]),
                    TextInput::make('jumlah_per_bagian')
                        ->label('Jumlah konten per bagian di beranda')
                        ->helperText('Berlaku untuk setiap kategori yang dicentang di atas (4 = satu baris di layar laptop).')
                        ->numeric()->minValue(1)->maxValue(12)->default(4),
                ]),
                Tab::make('Kategori & Halaman')->schema([
                    CheckboxList::make('halaman_aktif')
                        ->label('Halaman yang aktif di website')
                        ->options(Situs::HALAMAN)
                        ->columns(2)
                        ->bulkToggleable()
                        ->helperText('Halaman tetap (bukan kategori). Yang tidak dicentang hilang dari menu, footer, dan sitemap; halamannya menjadi "tidak ditemukan". Isinya tetap tersimpan.'),
                    CheckboxList::make('kategori_aktif')
                        ->label('Kategori konten yang aktif di website')
                        ->options(Kategori::class)
                        ->columns(4)
                        ->bulkToggleable()
                        ->helperText('Kategori yang tidak dicentang hilang dari menu, footer, beranda, sitemap, dan slide Jam Digital; halamannya menjadi "tidak ditemukan". Kontennya tetap tersimpan dan bisa diaktifkan lagi.'),
                ]),
                Tab::make('Kontak')->schema([
                    Textarea::make('kontak.alamat')->label('Alamat')->rows(3),
                    Grid::make(3)->schema([
                        TextInput::make('kontak.telepon')->label('Telepon')->tel(),
                        TextInput::make('kontak.whatsapp')->label('WhatsApp')
                            ->helperText('Format internasional tanpa +, mis. 6281234567890')
                            ->regex('/^\d{8,15}$/'),
                        TextInput::make('kontak.email')->label('Email')->email(),
                    ]),
                    TextInput::make('maps_embed_url')
                        ->label('URL embed Google Maps')
                        ->helperText('Google Maps → Bagikan → Sematkan peta → salin nilai src pada iframe.')
                        ->regex('#^https://www\.google\.com/maps/embed\?#')
                        ->validationMessages(['regex' => 'Harus diawali https://www.google.com/maps/embed?']),
                    Repeater::make('sosial')
                        ->label('Media sosial')
                        ->addActionLabel('Tambah media sosial')
                        ->columns(2)
                        ->schema([
                            Select::make('platform')->required()->options([
                                'instagram' => 'Instagram',
                                'youtube' => 'YouTube',
                                'facebook' => 'Facebook',
                                'tiktok' => 'TikTok',
                                'x' => 'X (Twitter)',
                            ]),
                            TextInput::make('url')->label('URL')->url()->required(),
                        ]),
                ]),
                Tab::make('Banner')->schema([
                    Kolom::gambar('banner_default', 'banner', 'Banner default halaman')
                        ->helperText('Dipakai bila kategori/halaman tidak punya banner sendiri. Landscape ± 1920×500.'),
                    Repeater::make('banner_kategori')
                        ->label('Banner per kategori')
                        ->addActionLabel('Tambah banner kategori')
                        ->columns(2)
                        ->schema([
                            Select::make('kategori')->options(Kategori::class)->required(),
                            Kolom::gambar('gambar', 'banner')->required(),
                        ]),
                ]),
            ]),
        ]);
    }
}
