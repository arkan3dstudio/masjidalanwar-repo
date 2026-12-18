<?php

namespace Tests\Feature;

use App\Enums\Kategori;
use App\Enums\Peran;
use App\Filament\Pages\JamDigital;
use App\Models\Informasi;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
use App\Support\LaporanKas;
use App\Support\TampilanJam;
use Database\Seeders\JamDigitalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class JamDigitalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::lupakan();
    }

    public function test_tv_screen_embeds_todays_schedule_from_seeded_timetable(): void
    {
        $this->seed(JamDigitalSeeder::class);
        $this->travelTo(Carbon::parse('2026-11-29 10:00'));

        $this->get('/id/jam-digital')
            ->assertOk()
            ->assertSee('Jam Digital')
            ->assertSee('04:55', false)
            ->assertSee('Mohon nonaktifkan');
    }

    public function test_tv_screen_shows_message_when_no_timetable(): void
    {
        $this->get('/en/jam-digital')
            ->assertOk()
            ->assertSee('Prayer times have not been set');
    }

    public function test_home_page_shows_prayer_widget_only_when_enabled(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $this->get('/id')->assertOk()->assertSee('Jadwal Sholat Hari Ini');

        Setting::simpan('pengaturan', ['bagian_beranda' => ['tentang', 'agenda', 'berita']]);

        $this->get('/id')->assertOk()->assertDontSee('Jadwal Sholat Hari Ini');
    }

    public function test_home_widget_includes_tomorrow_across_new_year(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $data = JadwalSholat::dataTampilan(Carbon::parse('2026-12-31'));

        $this->assertArrayHasKey('12-31', $data['jadwal']);
        $this->assertArrayHasKey('01-01', $data['jadwal']);
        $this->assertLessThanOrEqual(3, count($data['jadwal']));
    }

    public function test_schedule_for_date_adds_imsak_and_falls_back_on_leap_day(): void
    {
        Setting::simpan(JadwalSholat::KUNCI, [
            'jadwal_teks' => '"02-28~~~~~05:21|06:33|12:41|15:57|18:42|19:48"',
            'imsak_menit' => 10,
        ]);

        $jadwal = JadwalSholat::untukTanggal(Carbon::parse('2028-02-29'));

        $this->assertSame('05:11', $jadwal['imsak']);
        $this->assertSame('05:21', $jadwal['subuh']);
        $this->assertNull(JadwalSholat::untukTanggal(Carbon::parse('2028-03-01')));
    }

    public function test_seeder_does_not_overwrite_existing_timetable(): void
    {
        Setting::simpan(JadwalSholat::KUNCI, ['jadwal_teks' => '"01-01~~~~~05:00|06:00|12:00|15:00|18:00|19:00"']);

        $this->seed(JamDigitalSeeder::class);

        $this->assertCount(1, JadwalSholat::urai(Setting::ambil(JadwalSholat::KUNCI)['jadwal_teks']));
    }

    public function test_kajian_slide_shows_time_and_place(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Informasi::factory()->kategori(Kategori::Kajian)->create([
            'judul' => ['id' => 'Kajian Tafsir Ahad Pagi'],
            'agenda_mulai' => Carbon::parse('2026-12-06 06:00'),
            'agenda_tempat' => ['id' => 'Ruang Utama Masjid'],
        ]);

        $this->get('/id/jam-digital')
            ->assertOk()
            ->assertSee('Kajian Tafsir Ahad Pagi')
            ->assertSee('Ahad, 6 Desember 2026 · 06:00 · Ruang Utama Masjid');

        $data = JadwalSholat::dataTampilan();
        $this->assertSame(['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], $data['hari']);
        $this->assertCount(12, $data['bulanHijriah']);
        $this->assertSame(['Muharram', 'Jumada al-Akhirah', 'Dzulhijjah'], [$data['bulanHijriah'][0], $data['bulanHijriah'][5], $data['bulanHijriah'][11]]);
    }

    public function test_any_content_with_image_becomes_image_only_poster_slide(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Informasi::factory()->kategori(Kategori::Kajian)->create(['judul' => ['id' => 'Poster Kajian'], 'gambar' => 'konten/poster.jpg']);
        Informasi::factory()->kategori(Kategori::Kajian)->create(['judul' => ['id' => 'Kajian Tanpa Gambar'], 'gambar' => null]);
        Informasi::factory()->kategori(Kategori::Berita)->create(['judul' => ['id' => 'Berita Bergambar'], 'gambar' => 'konten/foto.jpg']);

        $slides = collect($this->get('/id/jam-digital')->assertOk()->viewData('slides'))->keyBy('judul');

        $this->assertTrue($slides['Poster Kajian']['poster']);
        $this->assertFalse($slides['Kajian Tanpa Gambar']['poster']);
        $this->assertTrue($slides['Berita Bergambar']['poster']);
        $this->assertFalse($slides->firstWhere('jenis', 'pesan')['poster']);
    }

    public function test_slide_only_uses_selected_categories(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'kategori_slide' => ['berita']]);
        Informasi::factory()->kategori(Kategori::Kajian)->create(['judul' => ['id' => 'Kajian Tidak Dipilih']]);
        Informasi::factory()->kategori(Kategori::Berita)->create(['judul' => ['id' => 'Berita Dipilih']]);

        $this->get('/id/jam-digital')
            ->assertSee('Berita Dipilih')
            ->assertDontSee('Kajian Tidak Dipilih');
    }

    public function test_uploaded_backgrounds_are_embedded_with_overlay(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Setting::simpan(JadwalSholat::KUNCI, [
            ...Setting::ambil(JadwalSholat::KUNCI),
            'latar' => ['jam-digital/latar-1.jpg', 'jam-digital/latar-2.jpg'],
            'gelap_latar' => '45',
            'buram_latar' => '99',
        ]);

        $data = JadwalSholat::dataTampilan();
        $this->assertSame(20, $data['buramLatar']);

        $this->assertSame([media_url('jam-digital/latar-1.jpg'), media_url('jam-digital/latar-2.jpg')], $data['latar']);
        $this->assertSame(45, $data['gelapLatar']);
        $this->get('/id/jam-digital')->assertOk()->assertSee('latar-1.jpg');
    }

    public function test_sound_settings_have_defaults_and_are_clamped(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $bawaan = JadwalSholat::dataTampilan();
        $this->assertSame(0.8, $bawaan['volumeBeep']);
        $this->assertSame(3, $bawaan['lamaBeep']);
        $this->assertSame(10, $bawaan['hitungMundurBeep']);

        Setting::simpan(JadwalSholat::KUNCI, [
            ...Setting::ambil(JadwalSholat::KUNCI),
            'beep_volume' => '250',
            'beep_lama' => '0',
            'beep_hitung_mundur' => '99',
        ]);

        $data = JadwalSholat::dataTampilan();
        $this->assertSame(1.0, $data['volumeBeep']);
        $this->assertSame(1, $data['lamaBeep']);
        $this->assertSame(30, $data['hitungMundurBeep']);
    }

    public function test_keep_awake_video_is_on_by_default_and_can_be_disabled(): void
    {
        $this->seed(JamDigitalSeeder::class);
        $this->assertTrue(JadwalSholat::dataTampilan()['jagaLayar']);

        Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'jaga_layar' => false]);

        $this->assertFalse(JadwalSholat::dataTampilan()['jagaLayar']);
    }

    public function test_screen_uses_default_font_and_emerald_theme(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $this->get('/id/jam-digital')->assertOk()
            ->assertSee('--color-brand-800:#0a4f3c', false)
            ->assertSee('font-jam', false)
            ->assertDontSee('@font-face', false);
    }

    public function test_chosen_fonts_and_preset_theme_are_embedded_and_cached_offline(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Setting::simpan(JadwalSholat::KUNCI, [
            ...Setting::ambil(JadwalSholat::KUNCI),
            'font_teks' => 'poppins',
            'font_jam' => 'orbitron',
            'tema_warna' => 'biru_malam',
        ]);

        $respons = $this->get('/id/jam-digital')->assertOk()
            ->assertSee("font-family:'Poppins'", false)
            ->assertSee("--font-jam: 'Orbitron', sans-serif", false)
            ->assertSee('--color-brand-800:#1e2f5c', false)
            ->assertSee('<meta name="theme-color" content="#1e2f5c">', false);

        $this->assertContains(asset('fonts/jam/orbitron-700.woff2'), $respons->viewData('asetOffline'));
    }

    public function test_custom_theme_derives_shades_and_rejects_invalid_colors(): void
    {
        $warna = TampilanJam::warna(['tema_warna' => 'kustom', 'warna_utama' => '#FF0000', 'warna_aksen' => '#000000']);
        $this->assertSame(['utama' => '#ff0000', 'gelap' => '#b30000', 'aksen' => '#000000', 'aksen_muda' => '#737373'], $warna);

        $aman = TampilanJam::warna(['tema_warna' => 'kustom', 'warna_utama' => 'red;}body{display:none', 'warna_aksen' => null]);
        $this->assertSame(TampilanJam::TEMA['zamrud']['utama'], $aman['utama']);
        $this->assertSame(TampilanJam::TEMA['zamrud']['aksen'], $aman['aksen']);

        $this->assertSame(TampilanJam::TEMA['zamrud']['utama'], TampilanJam::warna(['tema_warna' => 'tidak-ada'])['utama']);
    }

    public function test_classic_style_is_default_and_unchanged(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $this->get('/id/jam-digital')->assertOk()
            ->assertSee('class="h-screen overflow-hidden pattern-islamic text-white"', false)
            ->assertSee('teks-berjalan', false)
            ->assertDontSee('--jam-latar', false)
            ->assertDontSee('Info Masjid');
    }

    public function test_modern_design_shows_subtitle_zone_and_ticker_label(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Setting::simpan(JadwalSholat::KUNCI, [
            ...Setting::ambil(JadwalSholat::KUNCI),
            'gaya_tampilan' => 'desain_4',
            'subjudul' => ['id' => 'Tegal Sari Mandala III', 'en' => ''],
            'label_zona' => 'WIB',
        ]);

        $respons = $this->get('/id/jam-digital')->assertOk()
            ->assertSee('--jam-latar:linear-gradient', false)
            ->assertSee('--color-brand-800:#0a4f3c', false)
            ->assertSee('Tegal Sari Mandala III')
            ->assertSee('Info Masjid');

        $this->assertSame('desain_4', $respons->viewData('gaya')['gaya']);
    }

    public function test_imsak_and_sunrise_can_be_hidden_from_schedule(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $this->assertSame(['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'], JadwalSholat::dataTampilan()['waktuTampil']);

        Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'tampil_imsak' => false, 'tampil_terbit' => false]);

        $this->assertSame(['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'], JadwalSholat::dataTampilan()['waktuTampil']);
        $this->get('/id/jam-digital')->assertOk()->assertSee('--n-jadwal', false);
    }

    public function test_ramadhan_and_dim_schedule_settings_are_sanitized(): void
    {
        Setting::simpan(JadwalSholat::KUNCI, [
            'ramadhan_mode' => 'aneh',
            'ramadhan_sahur_menit' => 999,
            'ramadhan_tarawih' => ['id' => "Ba'da Isya · 11 rakaat"],
            'redup_jadwal' => [
                ['mulai' => '22:00', 'selesai' => '03:30', 'tingkat' => 100, 'hari' => ['5', '9']],
                ['mulai' => '13:00:00', 'selesai' => '14:30:00', 'tingkat' => 10, 'hari' => []],
                ['mulai' => '25:00', 'selesai' => '03:00'],
                ['mulai' => '08:00', 'selesai' => '08:00'],
            ],
        ]);

        $data = JadwalSholat::dataTampilan();

        $this->assertSame(['mode' => 'otomatis', 'sahurMenit' => 180, 'beepImsak' => true, 'tarawih' => "Ba'da Isya · 11 rakaat"], $data['ramadhan']);
        $this->assertSame([
            ['mulai' => 1320, 'selesai' => 210, 'tingkat' => 100, 'hari' => [5]],
            ['mulai' => 780, 'selesai' => 870, 'tingkat' => 30, 'hari' => []],
        ], $data['redup']);
        $this->assertSame('Berbuka', $data['label']['berbuka']);
    }

    public function test_cash_report_slide_totals_and_groups_extra_rows(): void
    {
        $this->seed(JamDigitalSeeder::class);
        $this->get('/id/jam-digital')->assertOk()->assertDontSee('Laporan Kas Masjid');

        Setting::simpan(JadwalSholat::KUNCI, [
            ...Setting::ambil(JadwalSholat::KUNCI),
            'kas_aktif' => true,
            'kas_periode' => 'Jumat, 18 Desember 2026',
            'kas_saldo_awal' => 1000000,
            'kas_pemasukan' => [
                ['keterangan' => 'Kotak Jumat', 'jumlah' => 2500000],
                ['keterangan' => 'Transfer', 'jumlah' => '300.000'],
                ['keterangan' => 'Infaq A', 'jumlah' => 100000],
                ['keterangan' => 'Infaq B', 'jumlah' => 50000],
                ['keterangan' => 'Infaq C', 'jumlah' => 25000],
                ['keterangan' => 'Kosong', 'jumlah' => 0],
            ],
            'kas_pengeluaran' => [['keterangan' => 'Listrik', 'jumlah' => 450000]],
        ]);

        $respons = $this->get('/id/jam-digital')->assertOk();
        $kas = collect($respons->viewData('slides'))->firstWhere('jenis', 'kas');

        $this->assertSame('Laporan Kas Masjid', $kas['judul']);
        $this->assertSame('Jumat, 18 Desember 2026', $kas['keterangan']);
        $this->assertSame('Rp 2.975.000', $kas['kas']['totalMasuk']);
        $this->assertSame('Rp 3.525.000', $kas['kas']['saldoAkhir']);
        $this->assertCount(4, $kas['kas']['pemasukan']);
        $this->assertSame(['keterangan' => 'Lainnya', 'jumlah' => 'Rp 75.000'], $kas['kas']['pemasukan'][3]);
        $this->assertSame('-Rp 50.000', LaporanKas::rupiah(-50000));
    }

    public function test_emptied_zone_label_stays_hidden_instead_of_default(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'gaya_tampilan' => 'desain_1', 'label_zona' => null]);

        $this->assertSame('', JadwalSholat::pengaturan()['label_zona']);
        $this->assertSame('', $this->get('/id/jam-digital')->assertOk()->viewData('labelZona'));
    }

    public function test_background_overlay_is_dark_by_default_and_can_follow_design(): void
    {
        $dasar = ['gaya_tampilan' => 'desain_1', 'latar' => ['jam-digital/a.jpg']];

        $gelap = TampilanJam::gaya($dasar);
        $this->assertTrue($gelap['desain']['gelap']);
        $this->assertSame('#000', $gelap['lapisan']);

        $ikutDesain = TampilanJam::gaya([...$dasar, 'lapisan_latar' => 'desain']);
        $this->assertFalse($ikutDesain['desain']['gelap']);
        $this->assertSame('var(--jam-latar)', $ikutDesain['lapisan']);

        $this->assertFalse(TampilanJam::gaya(['gaya_tampilan' => 'desain_1'])['desain']['gelap']);
    }

    public function test_url_preview_overrides_style_without_saving(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $respons = $this->get('/id/jam-digital?gaya=desain_5&font=orbitron&tema=marun')->assertOk()
            ->assertSee('--skala-jam:0.8', false)
            ->assertSee('--color-brand-800:#6b1f2a', false);

        $this->assertTrue($respons->viewData('pratinjau'));
        $this->assertSame('desain_5', $respons->viewData('gaya')['gaya']);
        $this->assertSame('klasik', JadwalSholat::pengaturan()['gaya_tampilan']);
        $this->assertFalse($this->get('/id/jam-digital?gaya=aneh')->viewData('pratinjau'));
    }

    public function test_clock_scale_follows_font_width(): void
    {
        $this->assertStringContainsString('--skala-jam:1;', TampilanJam::gaya([])['variabel'].';');
        $this->assertStringContainsString('--skala-jam:1.15', TampilanJam::gaya(['font_jam' => 'bebas-neue'])['variabel']);
        $this->assertStringContainsString('--skala-jam:0.8', TampilanJam::gaya(['font_jam' => 'orbitron'])['variabel']);
    }

    public function test_website_follows_clock_theme_only_when_enabled(): void
    {
        $this->get('/id')->assertOk()->assertDontSee('--color-brand-50:', false);

        Setting::simpan(JadwalSholat::KUNCI, ['tema_situs' => true, 'tema_warna' => 'marun']);
        $this->get('/id')->assertOk()
            ->assertSee('--color-brand-800:#6b1f2a', false)
            ->assertSee('--color-gold-500:#d8a44a', false)
            ->assertSee('--color-brand-50:', false);

        $this->assertNull(TampilanJam::temaSitus(['tema_situs' => true, 'tema_warna' => 'zamrud']));
        $this->assertNull(TampilanJam::temaSitus(['tema_situs' => false, 'tema_warna' => 'marun']));
    }

    public function test_website_palette_keeps_light_and_dark_shades_in_order(): void
    {
        $variabel = TampilanJam::temaSitus(['tema_situs' => true, 'tema_warna' => 'biru_malam'])['variabel'];
        preg_match_all('/--color-brand-(\d+):#([0-9a-f]{6})/', $variabel, $cocok, PREG_SET_ORDER);

        $terang = array_map(fn (array $c): int => array_sum(sscanf($c[2], '%02x%02x%02x')), $cocok);
        $urutTurun = $terang;
        rsort($urutTurun);

        $this->assertCount(9, $cocok);
        $this->assertSame($urutTurun, $terang, 'brand-50 paling terang, brand-900 paling gelap');
    }

    public function test_unknown_style_falls_back_to_classic(): void
    {
        $this->assertSame('klasik', TampilanJam::gaya(['gaya_tampilan' => 'aneh'])['gaya']);
        $this->assertSame('desain_7', TampilanJam::gaya(['gaya_tampilan' => 'modern_gelap'])['gaya']);
        $this->assertCount(10, TampilanJam::DESAIN);
    }

    public function test_every_design_renders_and_can_use_admin_theme_instead(): void
    {
        $this->seed(JamDigitalSeeder::class);

        foreach (array_keys(TampilanJam::DESAIN) as $desain) {
            Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'gaya_tampilan' => $desain]);
            $this->get('/id/jam-digital')->assertOk()->assertSee('Info Masjid');
        }

        // Warna & font desain selalu mengikuti pengaturan Klasik (Tema warna, Font)
        $tema = TampilanJam::gaya(['gaya_tampilan' => 'desain_3', 'tema_warna' => 'marun', 'font_jam' => 'oswald']);
        $this->assertStringContainsString('--color-brand-800:#6b1f2a', $tema['variabel']);
        $this->assertStringContainsString('Oswald', $tema['fontJam']);
    }

    public function test_qris_becomes_poster_slide_only_when_enabled_and_image_exists(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Setting::simpan('donasi', ['qris' => 'donasi/qris.png']);

        $qris = fn (): array => array_values(array_filter($this->get('/id/jam-digital')->viewData('slides'), fn (array $s): bool => $s['jenis'] === 'qris'));

        $this->assertSame([], $qris());

        Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'slide_qris' => true]);

        $slide = $qris()[0];
        $this->assertTrue($slide['poster']);
        $this->assertSame(media_url('donasi/qris.png'), $slide['gambar']);
        $this->assertContains(media_url('donasi/qris.png'), $this->get('/id/jam-digital')->viewData('asetOffline'));
    }

    public function test_every_font_option_has_its_files(): void
    {
        foreach (TampilanJam::FONT as $kunci => $font) {
            foreach ($font['bobot'] as $bobot) {
                $this->assertFileExists(public_path("fonts/jam/{$kunci}-{$bobot}.woff2"));
            }
        }
    }

    public function test_friday_data_uses_dated_officers_then_defaults(): void
    {
        Setting::simpan(JadwalSholat::KUNCI, [
            'jumat_petugas' => ['khatib' => 'Ustadz Bawaan', 'imam' => 'Imam Bawaan', 'muadzin' => '', 'tema' => null],
            'jumat_jadwal' => [
                ['tanggal' => '2026-12-04', 'khatib' => ' Ustadz Ali ', 'imam' => 'Ustadz Budi', 'muadzin' => 'Pak Cahyo', 'tema' => 'Keutamaan Sabar'],
            ],
            'jumat_pesan_khutbah' => ['id' => '', 'en' => null],
        ]);

        $jumat = JadwalSholat::dataTampilan()['jumat'];

        $this->assertTrue($jumat['aktif']);
        $this->assertTrue($jumat['tanpaIqamah']);
        $this->assertSame(45, $jumat['durasiKhutbah']);
        $this->assertSame(['khatib' => 'Ustadz Ali', 'imam' => 'Ustadz Budi', 'muadzin' => 'Pak Cahyo', 'tema' => 'Keutamaan Sabar'], $jumat['jadwal']['2026-12-04']);
        $this->assertSame(['khatib' => 'Ustadz Bawaan', 'imam' => 'Imam Bawaan', 'muadzin' => null, 'tema' => null], $jumat['petugas']);
        $this->assertStringStartsWith('Khutbah Jumat sedang berlangsung', $jumat['pesanKhutbah']);
    }

    public function test_friday_officer_schedule_only_accepts_fridays(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(JamDigital::class)
            ->set('data.jumat_jadwal', [['tanggal' => '2026-12-03', 'khatib' => 'Ustadz Kamis']])
            ->call('simpan')
            ->assertHasFormErrors();

        Livewire::test(JamDigital::class)
            ->set('data.jumat_jadwal', [['tanggal' => '2026-12-04', 'khatib' => 'Ustadz Jumat']])
            ->call('simpan')
            ->assertHasNoFormErrors();

        Setting::lupakan();
        $this->assertSame('Ustadz Jumat', JadwalSholat::dataTampilan()['jumat']['jadwal']['2026-12-04']['khatib']);
    }

    public function test_admin_saves_dim_schedule_and_cash_rows(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(JamDigital::class)
            ->set('data.redup_jadwal', [['mulai' => '22:00', 'selesai' => '03:30', 'tingkat' => 85, 'hari' => []]])
            ->set('data.kas_aktif', true)
            ->set('data.kas_pemasukan', [['keterangan' => 'Kotak Jumat', 'jumlah' => 500000]])
            ->call('simpan')
            ->assertHasNoFormErrors();

        Setting::lupakan();
        $this->assertSame([['mulai' => 1320, 'selesai' => 210, 'tingkat' => 85, 'hari' => []]], JadwalSholat::dataTampilan()['redup']);
        $this->assertSame('Rp 500.000', LaporanKas::slide(JadwalSholat::pengaturan())['kas']['totalMasuk']);
    }

    public function test_version_endpoint_matches_page_and_changes_when_content_changes(): void
    {
        $this->seed(JamDigitalSeeder::class);

        $versiHalaman = $this->get('/id/jam-digital')->assertOk()->viewData('versi');
        $versiApi = $this->getJson('/id/jam-digital/versi')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->json('versi');

        $this->assertSame($versiHalaman, $versiApi);
        $this->assertSame(16, strlen($versiApi));

        Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'iqamah' => ['subuh' => 20]]);

        $this->assertNotSame($versiApi, $this->getJson('/id/jam-digital/versi')->json('versi'));
    }

    public function test_tv_page_is_installable_and_lists_offline_assets(): void
    {
        $this->seed(JamDigitalSeeder::class);
        Setting::simpan(JadwalSholat::KUNCI, [...Setting::ambil(JadwalSholat::KUNCI), 'latar' => ['jam-digital/latar-1.jpg']]);

        $respons = $this->get('/id/jam-digital')
            ->assertOk()
            ->assertSee('manifest-jam.webmanifest', false)
            ->assertSee('sw-jam.js', false);

        $this->assertContains(media_url('jam-digital/latar-1.jpg'), $respons->viewData('asetOffline'));
        $this->assertFileExists(public_path('sw-jam.js'));
        $this->assertJson((string) file_get_contents(public_path('manifest-jam.webmanifest')));
    }

    public function test_version_endpoint_is_hidden_when_page_is_disabled(): void
    {
        Setting::simpan('pengaturan', ['halaman_aktif' => ['donasi']]);

        $this->getJson('/id/jam-digital/versi')->assertNotFound();
    }

    public function test_admin_page_requires_login(): void
    {
        $this->get('/admin/jam-digital')->assertRedirect('/admin/login');
    }

    public function test_admin_and_editor_can_open_admin_page(): void
    {
        $admin = User::factory()->create();
        $editor = User::factory()->create(['role' => Peran::Editor]);

        $this->actingAs($admin)->get('/admin/jam-digital')->assertOk()->assertSee('Jam Digital');
        $this->actingAs($editor)->get('/admin/jam-digital')->assertOk();
    }
}
