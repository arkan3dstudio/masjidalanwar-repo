<?php

namespace Tests\Feature;

use App\Enums\Kategori;
use App\Enums\Peran;
use App\Filament\Pages\JamDigital;
use App\Models\Informasi;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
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
        ]);

        $data = JadwalSholat::dataTampilan();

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
