<?php

namespace Tests\Feature;

use App\Enums\Kategori;
use App\Enums\StatusKonten;
use App\Filament\Resources\Informasis\Pages\CreateInformasi;
use App\Models\Informasi;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class KajianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::lupakan();
    }

    public function test_kajian_without_date_shows_on_home_list_and_detail(): void
    {
        $kajian = Informasi::factory()->kategori(Kategori::Kajian)->create([
            'judul' => ['id' => 'Kajian Rutin Tanpa Tanggal'],
            'tanggal' => null,
            'gambar' => 'konten/poster-kajian.jpg',
            'agenda_tempat' => ['id' => 'Serambi Masjid'],
        ]);

        $this->get('/id')
            ->assertOk()
            ->assertSee('Kajian Rutin Tanpa Tanggal')
            ->assertSee('Serambi Masjid')
            ->assertSee('poster-kajian.jpg" alt="Kajian Rutin Tanpa Tanggal" loading="lazy" decoding="async" class="block h-auto w-full', false);

        $this->get('/id/informasi/kajian')->assertOk()->assertSee('Kajian Rutin Tanpa Tanggal');
        $this->get($kajian->url('id'))->assertOk()->assertSee('Kajian Rutin Tanpa Tanggal');
    }

    public function test_weekly_kajian_shows_routine_schedule_and_never_a_date(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 09:00'));
        $kajian = Informasi::factory()->kategori(Kategori::Kajian)->create([
            'judul' => ['id' => 'Kajian Tafsir Pekanan'],
            'tanggal' => null,
            'waktu_rutin' => ['id' => "Setiap Ahad, ba'da Subuh"],
            'agenda_tempat' => ['id' => 'Serambi Masjid'],
        ]);

        foreach (['/id', '/id/informasi/kajian', $kajian->url('id')] as $halaman) {
            $this->get($halaman)
                ->assertOk()
                ->assertSee("Setiap Ahad, ba'da Subuh")
                ->assertDontSee('30 November 2026');
        }

        $this->assertSame("Setiap Ahad, ba'da Subuh · Serambi Masjid", $kajian->keteranganWaktu());
    }

    public function test_choosing_kajian_in_form_clears_the_automatic_date(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo(Carbon::parse('2026-11-30 09:00'));

        Livewire::test(CreateInformasi::class)
            ->assertSet('data.tanggal', fn (mixed $tanggal): bool => filled($tanggal))
            ->set('data.kategori', Kategori::Kajian->value)
            ->assertSet('data.tanggal', null)
            ->set('data.kategori', Kategori::Berita->value)
            ->assertSet('data.tanggal', fn (mixed $tanggal): bool => str_starts_with((string) $tanggal, '2026-11-30'));
    }

    public function test_content_without_date_is_ordered_by_creation_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20'));
        Informasi::factory()->kategori(Kategori::Kajian)->create(['judul' => ['id' => 'Lama'], 'tanggal' => Carbon::parse('2026-11-01')]);
        $this->travelTo(Carbon::parse('2026-11-25'));
        Informasi::factory()->kategori(Kategori::Kajian)->create(['judul' => ['id' => 'Baru Tanpa Tanggal'], 'tanggal' => null]);

        $urutan = Informasi::query()->urutTerbaru()->get()->map(fn (Informasi $item): ?string => tr($item->judul))->all();

        $this->assertSame(['Baru Tanpa Tanggal', 'Lama'], $urutan);
    }

    public function test_home_kajian_section_can_be_switched_off(): void
    {
        Informasi::factory()->kategori(Kategori::Kajian)->create(['judul' => ['id' => 'Kajian Disembunyikan']]);
        Setting::simpan('pengaturan', ['bagian_beranda' => ['berita']]);

        $this->get('/id')->assertOk()->assertDontSee('Kajian Disembunyikan');
    }

    public function test_time_and_place_text_skips_missing_parts(): void
    {
        $hanyaTempat = new Informasi(['agenda_tempat' => ['id' => 'Aula']]);
        $lengkap = new Informasi(['agenda_mulai' => Carbon::parse('2026-12-06 06:00'), 'agenda_tempat' => ['id' => 'Aula']]);

        $this->assertSame('Aula', $hanyaTempat->keteranganWaktu());
        $this->assertSame('Ahad, 6 Desember 2026 · 06:00 · Aula', $lengkap->keteranganWaktu());
        $this->assertNull((new Informasi)->keteranganWaktu());
    }

    public function test_admin_can_save_kajian_without_date_but_not_other_categories(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateInformasi::class)
            ->fillForm([
                'judul' => ['id' => 'Kajian Admin Tanpa Tanggal'],
                'kategori' => Kategori::Kajian->value,
                'status' => StatusKonten::Published->value,
                'tanggal' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(Informasi::query()->where('slug', 'kajian-admin-tanpa-tanggal')->value('tanggal'));

        Livewire::test(CreateInformasi::class)
            ->fillForm([
                'judul' => ['id' => 'Berita Tanpa Tanggal'],
                'kategori' => Kategori::Berita->value,
                'status' => StatusKonten::Published->value,
                'tanggal' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['tanggal' => 'required']);
    }
}
