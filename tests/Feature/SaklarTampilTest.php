<?php

namespace Tests\Feature;

use App\Enums\Kategori;
use App\Filament\Pages\PengaturanSitus;
use App\Models\Informasi;
use App\Models\Setting;
use App\Models\User;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SaklarTampilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::lupakan();
    }

    public function test_content_hidden_from_home_still_appears_in_its_category_page(): void
    {
        Informasi::factory()->create(['judul' => ['id' => 'Berita Tampil di Beranda']]);
        Informasi::factory()->create(['judul' => ['id' => 'Berita Khusus Halaman Kategori'], 'tampil_beranda' => false]);

        $this->get('/id')
            ->assertSee('Berita Tampil di Beranda')
            ->assertDontSee('Berita Khusus Halaman Kategori');

        $this->get('/id/informasi/berita')->assertSee('Berita Khusus Halaman Kategori');
    }

    public function test_disabled_category_disappears_from_menu_pages_home_and_sitemap(): void
    {
        $berita = Informasi::factory()->create(['judul' => ['id' => 'Berita Kategori Mati']]);
        Setting::simpan('pengaturan', ['kategori_aktif' => ['agenda', 'kajian']]);

        $this->get('/id')
            ->assertOk()
            ->assertDontSee('Berita Kategori Mati')
            ->assertDontSee('/id/informasi/berita', false)
            ->assertSee('/id/informasi/kajian', false);

        $this->get('/id/informasi/berita')->assertNotFound();
        $this->get($berita->url('id'))->assertNotFound();
        $this->get('/id/informasi/kajian')->assertOk();
        $this->get('/sitemap.xml')->assertDontSee('/informasi/berita', false);
    }

    public function test_home_sections_can_be_switched_off(): void
    {
        Informasi::factory()->create(['judul' => ['id' => 'Berita Bagian Mati']]);
        Setting::simpan('pengaturan', ['bagian_beranda' => ['agenda']]);

        $this->get('/id')
            ->assertOk()
            ->assertDontSee('Berita Bagian Mati')
            ->assertDontSee('<section id="konten"', false)
            ->assertSee('<div id="konten"', false);
    }

    public function test_disabled_fixed_pages_return_404_and_leave_menu_and_sitemap(): void
    {
        Setting::simpan('pengaturan', ['halaman_aktif' => ['kepengurusan']]);

        $this->get('/id/profil')->assertNotFound();
        $this->get('/id/donasi')->assertNotFound();
        $this->get('/id/jam-digital')->assertNotFound();
        $this->get('/id/profil/kepengurusan')->assertOk();

        $this->get('/id')
            ->assertOk()
            ->assertDontSee('href="'.url('/id/profil').'"', false)
            ->assertDontSee('href="'.url('/id/donasi').'"', false)
            ->assertSee('href="'.url('/id/profil/kepengurusan').'"', false);

        $this->get('/sitemap.xml')
            ->assertDontSee('/id/donasi', false)
            ->assertSee('/id/profil/kepengurusan', false);
    }

    public function test_every_category_shows_on_home_as_posters_only_when_checked(): void
    {
        foreach ([Kategori::Pengumuman, Kategori::Buletin, Kategori::Artikel, Kategori::Layanan] as $kategori) {
            Informasi::factory()->kategori($kategori)->create(['judul' => ['id' => 'Contoh '.$kategori->value]]);
        }

        $this->get('/id')
            ->assertSee('Contoh pengumuman')
            ->assertSee('Contoh buletin')
            ->assertSee('Contoh artikel')
            ->assertSee('Contoh layanan')
            ->assertSee('break-inside-avoid', false);

        Setting::lupakan();
        Setting::simpan('pengaturan', ['bagian_beranda' => ['pengumuman', 'buletin']]);

        $this->get('/id')
            ->assertSee('Contoh pengumuman')
            ->assertSee('Contoh buletin')
            ->assertDontSee('Contoh artikel')
            ->assertDontSee('Contoh layanan')
            ->assertSeeInOrder(['Pengumuman', 'Contoh pengumuman', 'Buletin', 'Contoh buletin']);
    }

    public function test_items_per_section_follow_setting(): void
    {
        Informasi::factory()->count(3)->kategori(Kategori::Pengumuman)->create();
        Setting::simpan('pengaturan', ['bagian_beranda' => ['pengumuman'], 'jumlah_per_bagian' => 2]);

        $this->assertSame(2, substr_count($this->get('/id')->getContent(), 'break-inside-avoid'));
    }

    public function test_hero_greeting_and_title_are_editable_with_defaults(): void
    {
        $this->get('/id')->assertSee("Assalamu'alaikum")->assertSee('Selamat Datang di Masjid Al-Anwar');

        Setting::lupakan();
        Setting::simpan('pengaturan', [
            'salam' => ['id' => 'Ahlan wa Sahlan'],
            'judul_sambutan' => ['id' => 'Rumah Ibadah Warga Medan'],
        ]);

        $this->get('/id')->assertSee('Ahlan wa Sahlan')->assertSee('Rumah Ibadah Warga Medan');
    }

    public function test_unset_switches_mean_everything_is_shown(): void
    {
        $this->assertSame(Kategori::cases(), Situs::kategoriAktif());
        $this->assertTrue(Situs::bagianBerandaTampil('video'));
        $this->assertTrue(Situs::halamanTampil('donasi'));
    }

    public function test_settings_form_starts_with_all_switches_on_when_never_saved(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->assertSet('data.kategori_aktif', array_column(Kategori::cases(), 'value'))
            ->assertSet('data.bagian_beranda', array_keys(Situs::BAGIAN_BERANDA))
            ->assertSet('data.halaman_aktif', array_keys(Situs::HALAMAN));
    }
}
