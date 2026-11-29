<?php

namespace App\Filament\Resources\Informasis\Schemas;

use App\Enums\Kategori;
use App\Enums\StatusKonten;
use App\Filament\Support\Kolom;
use App\Models\Tag;
use App\Support\Youtube;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class InformasiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make()->schema([
                        Kolom::duaBahasa('Judul', fn (string $l) => TextInput::make("judul.{$l}")->maxLength(200), wajib: true),
                        Kolom::duaBahasa('Ringkasan', fn (string $l) => Textarea::make("ringkasan.{$l}")->rows(3)->maxLength(300)
                            ->helperText('Tampil di kartu daftar. Maks. 300 karakter.')),
                        Kolom::gambar('gambar', 'konten', 'Gambar utama'),
                    ]),
                    Section::make(fn (Get $get): string => self::kategoriAdalah($get, Kategori::Kajian) ? 'Waktu & tempat kajian (opsional)' : 'Detail agenda')
                        ->visible(fn (Get $get): bool => self::kategoriAdalah($get, Kategori::Agenda) || self::kategoriAdalah($get, Kategori::Kajian))
                        ->schema([
                            Kolom::duaBahasa('Jadwal rutin', fn (string $l) => TextInput::make("waktu_rutin.{$l}")
                                ->maxLength(120)
                                ->placeholder("Setiap Ahad, ba'da Subuh")
                                ->helperText('Untuk kajian pekanan/rutin. Ditampilkan apa adanya; tanggal tidak ditampilkan bila tidak diisi.'))
                                ->visible(fn (Get $get): bool => self::kategoriAdalah($get, Kategori::Kajian)),
                            Grid::make(2)->schema([
                                DateTimePicker::make('agenda_mulai')
                                    ->label(fn (Get $get): string => self::kategoriAdalah($get, Kategori::Kajian) ? 'Mulai (kajian sekali waktu)' : 'Mulai')
                                    ->seconds(false),
                                DateTimePicker::make('agenda_selesai')->label('Selesai')->seconds(false)
                                    ->afterOrEqual('agenda_mulai'),
                            ]),
                            Kolom::duaBahasa('Tempat', fn (string $l) => TextInput::make("agenda_tempat.{$l}")),
                            TextInput::make('agenda_tautan')->label('Tautan pendaftaran (opsional)')->url(),
                        ]),
                    Section::make('Video')
                        ->visible(fn (Get $get): bool => self::kategoriAdalah($get, Kategori::Video))
                        ->schema([
                            TextInput::make('youtube_url')
                                ->label('URL YouTube')
                                ->placeholder('https://www.youtube.com/watch?v=XXXXXXXXXXX')
                                ->required(fn (Get $get): bool => self::kategoriAdalah($get, Kategori::Video))
                                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (filled($value) && Youtube::parseId((string) $value) === null) {
                                        $fail('URL YouTube tidak dikenali.');
                                    }
                                }),
                        ]),
                    Section::make('Isi')->schema([
                        Kolom::duaBahasa('Isi', fn (string $l) => Kolom::editor("isi.{$l}", 'konten')),
                    ]),
                    Section::make('SEO (opsional)')
                        ->description('Judul & deskripsi yang tampil di Google. Bila kosong, memakai judul & ringkasan.')
                        ->collapsed()
                        ->schema([
                            TextInput::make('meta_judul')->label('Judul SEO')->maxLength(70),
                            Textarea::make('meta_deskripsi')->label('Deskripsi SEO')->rows(2)->maxLength(160),
                        ]),
                ]),
                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make()->schema([
                        Select::make('status')
                            ->options(StatusKonten::class)
                            ->default(StatusKonten::Draft)
                            ->required()
                            ->selectablePlaceholder(false)
                            ->helperText('Hanya konten "Terbit" yang tampil di website.'),
                        Toggle::make('tampil_beranda')
                            ->label('Tampilkan di beranda')
                            ->default(true)
                            ->helperText('Matikan bila konten ini tidak perlu muncul di beranda (tetap ada di halaman kategorinya).'),
                        Select::make('kategori')
                            ->options(Kategori::class)
                            ->required()
                            ->live()
                            // Kajian tidak diberi tanggal otomatis (bisa rutin pekanan); kategori lain kembali ke hari ini.
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                if (self::kategoriAdalah($get, Kategori::Kajian)) {
                                    $set('tanggal', null);
                                } elseif (blank($get('tanggal'))) {
                                    $set('tanggal', now()->toDateString());
                                }
                            }),
                        TextInput::make('sub_kategori')->label('Sub-kategori')
                            ->helperText('Opsional, mis. "Liputan Kegiatan".'),
                        DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->required(fn (Get $get): bool => ! self::kategoriAdalah($get, Kategori::Kajian))
                            ->default(now())
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->helperText(fn (Get $get): string => self::kategoriAdalah($get, Kategori::Kajian)
                                ? 'Opsional untuk kajian. Kosong = tanggal tidak ditampilkan (cocok untuk kajian pekanan; isi "Jadwal rutin").'
                                : 'Tanggal terbit (atau tanggal acara untuk agenda).'),
                        TextInput::make('slug')
                            ->label('Slug (alamat URL)')
                            ->helperText('Dikosongkan = dibuat otomatis dari judul.')
                            ->maxLength(120)
                            ->alphaDash(),
                        Select::make('tags')
                            ->label('Tag')
                            ->relationship('tags', 'slug')
                            ->getOptionLabelFromRecordUsing(fn (Tag $record): string => tr($record->nama, 'id') ?? $record->slug)
                            ->multiple()
                            ->preload(),
                    ]),
                ]),
            ]);
    }

    private static function kategoriAdalah(Get $get, Kategori $kategori): bool
    {
        $value = $get('kategori');

        return ($value instanceof Kategori ? $value : Kategori::tryFrom((string) $value)) === $kategori;
    }
}
