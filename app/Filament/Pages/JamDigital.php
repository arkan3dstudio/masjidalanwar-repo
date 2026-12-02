<?php

namespace App\Filament\Pages;

use App\Enums\Kategori;
use App\Filament\Support\Kolom;
use App\Http\Controllers\JamDigitalController;
use App\Support\JadwalSholat;
use App\Support\TampilanJam;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Pengaturan Jam Digital masjid: jadwal sholat tahunan (format JS_TIMES), iqamah,
 * teks berjalan, pesan, dan slide. Ditampilkan di layar TV (/id/jam-digital) dan beranda.
 */
class JamDigital extends HalamanPengaturan
{
    protected static string $kunci = JadwalSholat::KUNCI;

    protected static ?string $title = 'Jam Digital';

    protected static ?string $slug = 'jam-digital';

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 5;

    public function mount(): void
    {
        $this->form->fill(JadwalSholat::pengaturan());
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buka_layar')
                ->label('Buka layar TV')
                ->icon(Heroicon::OutlinedTv)
                ->url(fn (): string => route('jam-digital', ['lang' => 'id']))
                ->openUrlInNewTab(),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Jam Digital')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('Jadwal sholat')->schema([
                    Textarea::make('jadwal_teks')
                        ->label('Jadwal tahunan (format JS_TIMES)')
                        ->rows(14)
                        ->live(onBlur: true)
                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                        ->helperText('Tempel isi file jadwal, mis. wtimes-id.medan.js. Setiap baris: "01-01~~~~~05:09|06:28|12:32|15:55|18:29|19:41" (Subuh|Terbit|Dzuhur|Ashar|Maghrib|Isya).')
                        ->rules([
                            fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && JadwalSholat::urai((string) $value) === []) {
                                    $fail('Format jadwal tidak dikenali. Pastikan setiap baris seperti "01-01~~~~~05:09|06:28|12:32|15:55|18:29|19:41".');
                                }
                            },
                        ]),
                    Text::make(fn (Get $get): string => $this->ringkasanJadwal((string) $get('jadwal_teks')))
                        ->color('neutral'),
                    TextInput::make('imsak_menit')->label('Imsak (menit sebelum Subuh)')->numeric()->minValue(0)->maxValue(30)->required(),
                ]),

                Tab::make('Iqamah & durasi')->schema([
                    Text::make('Iqamah dihitung dalam menit setelah waktu adzan. Setelah iqamah, layar meredup selama sholat berlangsung.')
                        ->color('neutral'),
                    Grid::make(5)->schema(array_map(
                        fn (string $waktu): TextInput => TextInput::make("iqamah.{$waktu}")
                            ->label('Iqamah '.ucfirst($waktu))
                            ->suffix('menit')
                            ->numeric()->minValue(0)->maxValue(60)->required(),
                        JadwalSholat::WAKTU_SHOLAT,
                    )),
                    Grid::make(2)->schema([
                        TextInput::make('durasi_adzan')->label('Lama tampilan "Waktu Adzan"')->suffix('menit')
                            ->numeric()->minValue(1)->maxValue(15)->required()
                            ->helperText('Setelah ini, hitung mundur iqamah dimulai.'),
                        TextInput::make('durasi_sholat')->label('Lama layar redup saat sholat')->suffix('menit')
                            ->numeric()->minValue(0)->maxValue(60)->required(),
                    ]),
                ]),

                Tab::make('Tampilan')->schema([
                    Grid::make(2)->schema([
                        Toggle::make('format_24_jam')->label('Format 24 jam'),
                        Toggle::make('jaga_layar')->label('Video pengaman screen saver (Smart TV)')
                            ->helperText('Video tak terlihat agar TV tidak masuk screen saver. Matikan bila tampilan TV bermasalah. Coba tanpa video: tambahkan ?jagalayar=0 di alamat layar.'),
                        Toggle::make('slide_konten')->label('Tampilkan konten terbaru (pengumuman, agenda, berita) sebagai slide'),
                    ]),
                    CheckboxList::make('kategori_slide')
                        ->label('Kategori konten di slide')
                        ->options(collect(JamDigitalController::KATEGORI_SLIDE)
                            ->mapWithKeys(fn (Kategori $kategori): array => [$kategori->value => $kategori->label()])
                            ->all())
                        ->columns(6)
                        ->helperText('Kajian dan agenda ikut menampilkan tanggal, jam, dan tempat. Kategori yang dinonaktifkan di Pengaturan Situs tidak ikut tampil. Jadwal sholat di beranda diatur di Pengaturan Situs → Beranda.'),
                    Grid::make(4)->schema([
                        TextInput::make('jumlah_slide')->label('Jumlah konten di slide')->numeric()->minValue(1)->maxValue(20)->required(),
                        TextInput::make('durasi_slide')->label('Durasi per slide')->suffix('detik')->numeric()->minValue(5)->maxValue(120)->required(),
                        Select::make('koreksi_hijriah')->label('Koreksi tanggal Hijriah')
                            ->options(['-2' => '−2 hari', '-1' => '−1 hari', '0' => 'Tanpa koreksi', '1' => '+1 hari', '2' => '+2 hari'])
                            ->helperText('Tanggal Hijriah berganti otomatis saat waktu Maghrib.')
                            ->required(),
                        TextInput::make('muat_ulang_jam')->label('Layar TV memuat ulang tiap')->suffix('jam')
                            ->numeric()->minValue(1)->maxValue(24)->required()
                            ->helperText('Untuk mengambil konten & pengaturan terbaru.'),
                    ]),
                ]),

                Tab::make('Font & warna')->schema([
                    Select::make('gaya_tampilan')->label('Gaya tampilan layar')
                        ->options(TampilanJam::pilihanGaya())->required()->live()
                        ->helperText('Klasik = desain awal. Desain 1–10 = tata letak dari mockup; semua fitur Klasik tetap (slide poster & pesan, tema warna, font, latar sebagai foto masjid). Otomatis menyesuaikan TV tegak (portrait).'),
                    Grid::make(2)->schema([
                        Kolom::duaBahasa('Subjudul di bawah nama masjid', fn (string $l) => TextInput::make("subjudul.{$l}")
                            ->placeholder('Mis. Tegal Sari Mandala III, Medan')->maxLength(80)),
                        TextInput::make('label_zona')->label('Label zona waktu')->maxLength(6)
                            ->placeholder('WIB')->helperText('Tampil di samping jam. Kosongkan untuk menyembunyikan.')
                            ->dehydrateStateUsing(fn (?string $state): string => trim((string) $state)),
                    ])->visible(fn (Get $get): bool => $get('gaya_tampilan') !== 'klasik'),
                    Toggle::make('slide_qris')->label('Tampilkan gambar QRIS Infak & Donasi sebagai slide')
                        ->helperText('Gambar QRIS diambil dari menu Donasi. Berlaku untuk semua gaya tampilan.'),
                    Grid::make(2)->schema([
                        Select::make('font_teks')->label('Font teks')
                            ->options(TampilanJam::pilihanFont())->required()
                            ->helperText('Nama masjid, tanggal, nama waktu sholat, slide, teks berjalan.'),
                        Select::make('font_jam')->label('Font angka jam')
                            ->options(TampilanJam::pilihanFont())->required()
                            ->helperText('Jam besar, hitung mundur, waktu sholat, timer iqamah.'),
                    ]),
                    Grid::make(3)->schema([
                        Select::make('tema_warna')->label('Tema warna')
                            ->options(TampilanJam::pilihanTema())->required()->live(),
                        ColorPicker::make('warna_utama')->label('Warna utama (latar)')
                            ->regex('/^#[0-9a-fA-F]{6}$/')
                            ->visible(fn (Get $get): bool => $get('tema_warna') === 'kustom'),
                        ColorPicker::make('warna_aksen')->label('Warna aksen (sorotan)')
                            ->regex('/^#[0-9a-fA-F]{6}$/')
                            ->visible(fn (Get $get): bool => $get('tema_warna') === 'kustom'),
                    ]),
                    Toggle::make('tema_situs')->label('Website ikut tema warna ini')
                        ->helperText('Warna seluruh halaman website (beranda, berita, donasi, dll.) ikut tema di atas. Mati = website tetap hijau zamrud.'),
                    Text::make('Semua font gratis (SIL Open Font License) dan tersimpan di server sendiri, jadi tetap tampil saat offline. Warna gelap untuk layar adzan/iqamah dan warna muda untuk angka hitung mundur dibuat otomatis dari tema. Setelah menyimpan, layar TV ikut berubah dalam ± 5 menit (atau muat ulang layar).'),
                ]),

                Tab::make('Suara')->schema([
                    Toggle::make('bunyi_beep')->label('Bunyikan beep di layar TV')->live(),
                    Grid::make(3)->schema([
                        TextInput::make('beep_volume')->label('Volume beep')->suffix('%')
                            ->numeric()->minValue(10)->maxValue(100)->required()
                            ->helperText('Kekerasan bunyi dari browser. Atur juga volume TV/speaker.'),
                        TextInput::make('beep_lama')->label('Lama beep panjang')->suffix('detik')
                            ->numeric()->minValue(1)->maxValue(10)->required()
                            ->helperText('Bunyi panjang saat masuk waktu adzan dan saat iqamah tiba.'),
                        TextInput::make('beep_hitung_mundur')->label('Hitung mundur berbunyi')->suffix('detik')
                            ->numeric()->minValue(0)->maxValue(30)->required()
                            ->helperText('Bunyi "tik" tiap detik pada detik-detik terakhir sebelum adzan dan sebelum iqamah. 0 = mati.'),
                    ])->visible(fn (Get $get): bool => (bool) $get('bunyi_beep')),
                    Text::make('Urutan bunyi: tik tiap detik (hitung mundur) → beep panjang saat adzan → … → tik tiap detik menjelang iqamah → beep panjang saat iqamah. Hari Jumat: beep panjang 3× saat masuk waktu. Suara hanya di layar TV (bukan widget beranda). Browser TV biasanya butuh satu kali tekan tombol remote/klik agar suara aktif. Uji: buka layar TV dengan ?uji=2026-11-30T18:13:45 (15 detik sebelum Maghrib).'),
                ]),

                Tab::make('Latar')->schema([
                    Kolom::gambar('latar', 'jam-digital', 'Gambar latar layar TV')
                        ->multiple()
                        ->reorderable()
                        ->maxFiles(50)
                        ->panelLayout('grid')
                        ->columnSpanFull()
                        ->helperText('Hingga 50 gambar, berganti otomatis sesuai urutan (seret untuk mengurutkan). Ideal 1920×1080 px (landscape), JPG/WebP di bawah 1 MB. Kosongkan untuk latar ornamen hijau.'),
                    Grid::make(2)->schema([
                        TextInput::make('ganti_latar')->label('Ganti gambar latar tiap')->suffix('detik')
                            ->numeric()->minValue(10)->maxValue(3600)->required(),
                        Select::make('gelap_latar')->label('Kepekatan lapisan di atas gambar')
                            ->options(['0' => 'Tanpa (0%)', '15' => 'Sangat tipis (15%)', '30' => 'Tipis (30%)', '45' => 'Sedang (45%)', '60' => 'Pekat (60%)', '75' => 'Sangat pekat (75%)', '90' => 'Hampir penuh (90%)'])
                            ->helperText('Agar jam dan tulisan tetap mudah dibaca.')
                            ->required(),
                        Select::make('buram_latar')->label('Buramkan gambar')
                            ->options(['0' => 'Tidak', '2' => 'Sedikit', '4' => 'Sedang', '8' => 'Buram', '14' => 'Sangat buram'])
                            ->helperText('Gambar dibuat buram agar tulisan menonjol. TV lama bisa terasa lebih berat.')
                            ->required(),
                        Select::make('lapisan_latar')->label('Warna lapisan (Desain 1–10)')
                            ->options(['gelap' => 'Gelap / kehitaman seperti Klasik (tulisan putih)', 'desain' => 'Warna latar desain (desain terang tetap terang)'])
                            ->helperText('Klasik selalu memakai lapisan gelap.')
                            ->required(),
                    ]),
                ]),

                Tab::make('Teks berjalan')->schema([
                    Repeater::make('teks_berjalan')
                        ->label('Teks berjalan (bagian bawah layar)')
                        ->addActionLabel('Tambah teks')
                        ->reorderable()
                        ->columnSpanFull()
                        ->schema([
                            Kolom::duaBahasa('Teks', fn (string $l) => TextInput::make("teks.{$l}")->maxLength(300), wajib: true),
                        ]),
                ]),

                Tab::make('Pesan')->schema([
                    Repeater::make('pesan')
                        ->label('Pesan slide (mis. ayat, hadits, imbauan matikan HP)')
                        ->addActionLabel('Tambah pesan')
                        ->reorderable()
                        ->collapsible()
                        ->columnSpanFull()
                        ->schema([
                            Kolom::duaBahasa('Judul', fn (string $l) => TextInput::make("judul.{$l}")->maxLength(100)),
                            Kolom::duaBahasa('Isi', fn (string $l) => Textarea::make("isi.{$l}")->rows(3)->maxLength(600), wajib: true),
                        ]),
                ]),

                Tab::make('Sholat Jumat')->schema([
                    Text::make('Pada hari Jumat, kolom Dzuhur menjadi "Jumat". Saat masuk waktunya: alarm berbunyi dan layar menampilkan "Waktu Sholat Jumat", lalu layar masuk mode siaga (redup + pesan khutbah) sampai rangkaian khutbah & sholat selesai, kemudian kembali normal.')
                        ->color('neutral'),
                    Grid::make(2)->schema([
                        Toggle::make('jumat_aktif')->label('Aktifkan mode Sholat Jumat'),
                        Toggle::make('jumat_tanpa_iqamah')->label('Lewati hitung mundur iqamah saat Jumat')
                            ->helperText('Bila dimatikan, Jumat memakai alur adzan → iqamah biasa.'),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('jumat_durasi_penanda')->label('Lama tampilan "Waktu Sholat Jumat" + alarm')
                            ->suffix('menit')->numeric()->minValue(1)->maxValue(15)->required(),
                        TextInput::make('jumat_durasi_khutbah')->label('Lama mode siaga (khutbah + sholat), dihitung dari masuk waktu')
                            ->suffix('menit')->numeric()->minValue(5)->maxValue(120)->required(),
                    ]),
                    Kolom::duaBahasa('Pesan saat khutbah', fn (string $l) => Textarea::make("jumat_pesan_khutbah.{$l}")->rows(2)->maxLength(200)),

                    Text::make('Petugas bawaan — dipakai bila tanggal Jumat tidak ada di jadwal petugas di bawah.')
                        ->color('neutral'),
                    Grid::make(4)->schema([
                        TextInput::make('jumat_petugas.khatib')->label('Khatib')->maxLength(80),
                        TextInput::make('jumat_petugas.imam')->label('Imam')->maxLength(80),
                        TextInput::make('jumat_petugas.muadzin')->label('Muadzin')->maxLength(80),
                        TextInput::make('jumat_petugas.tema')->label('Tema khutbah')->maxLength(150),
                    ]),

                    Repeater::make('jumat_jadwal')
                        ->label('Jadwal petugas per tanggal Jumat')
                        ->addActionLabel('Tambah jadwal Jumat')
                        ->reorderable()
                        ->collapsible()
                        ->columnSpanFull()
                        ->itemLabel(fn (array $state): ?string => filled($state['tanggal'] ?? null)
                            ? Carbon::parse($state['tanggal'])->locale('id')->translatedFormat('j F Y').(filled($state['khatib'] ?? null) ? ' — '.$state['khatib'] : '')
                            : null)
                        ->schema([
                            Grid::make(5)->schema([
                                DatePicker::make('tanggal')->label('Tanggal (Jumat)')->native(false)->displayFormat('d M Y')->required()
                                    ->rules([
                                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                            if (filled($value) && ! Carbon::parse($value)->isFriday()) {
                                                $fail('Tanggal harus hari Jumat.');
                                            }
                                        },
                                    ]),
                                TextInput::make('khatib')->label('Khatib')->maxLength(80),
                                TextInput::make('imam')->label('Imam')->maxLength(80),
                                TextInput::make('muadzin')->label('Muadzin')->maxLength(80),
                                TextInput::make('tema')->label('Tema khutbah')->maxLength(150),
                            ]),
                        ]),
                ]),
            ]),
        ]);
    }

    private function ringkasanJadwal(string $teks): string
    {
        $jadwal = JadwalSholat::urai($teks);

        if ($jadwal === []) {
            return 'Belum ada jadwal yang terbaca. Layar TV dan beranda tidak menampilkan waktu sholat sampai jadwal diisi.';
        }

        $hariIni = $jadwal[now()->format('m-d')] ?? null;
        $keterangan = implode(' · ', array_slice(JadwalSholat::keterangan($teks), 0, 2));

        return trim(count($jadwal).' hari terbaca.'
            .($hariIni ? ' Hari ini: '.implode(' | ', $hariIni).' (Subuh–Isya).' : ' Tanggal hari ini tidak ada di jadwal.')
            .($keterangan ? ' Sumber: '.$keterangan : ''));
    }
}
