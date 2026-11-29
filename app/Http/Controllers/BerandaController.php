<?php

namespace App\Http\Controllers;

use App\Enums\Kategori;
use App\Models\Informasi;
use App\Models\Setting;
use App\Support\JadwalSholat;
use App\Support\Situs;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/**
 * Beranda. Setiap bagian bisa dimatikan admin (Pengaturan Situs → Beranda), kategori yang
 * dinonaktifkan ikut tersembunyi, dan konten dengan "Tampilkan di beranda" mati tidak diambil.
 * Bagian kategori yang tidak punya konten tidak dirender.
 */
class BerandaController extends Controller
{
    public function __invoke(): View
    {
        $pengaturan = Situs::pengaturan();

        $slides = collect($pengaturan['hero_slides'] ?? [])
            ->filter(fn (array $slide): bool => filled($slide['gambar'] ?? null))
            ->map(fn (array $slide): array => [
                'src' => media_url($slide['gambar']),
                'judul' => tr($slide['judul'] ?? null),
                'subjudul' => tr($slide['subjudul'] ?? null),
            ])
            ->values();

        return view('beranda', [
            'pengaturan' => $pengaturan,
            'profil' => Setting::ambil('profil'),
            'tampilTentang' => Situs::bagianBerandaTampil('tentang'),
            'slides' => $slides,
            'seksi' => $this->seksiKonten(max(1, (int) ($pengaturan['jumlah_per_bagian'] ?? 4))),
            'jamSholat' => $this->jamSholat(),
        ]);
    }

    /**
     * Bagian konten per kategori, urut sesuai Situs::BAGIAN_BERANDA.
     *
     * @return list<array{kategori: Kategori, item: Collection<int, Informasi>}>
     */
    private function seksiKonten(int $jumlah): array
    {
        $seksi = [];

        foreach (array_keys(Situs::BAGIAN_BERANDA) as $bagian) {
            $kategori = Kategori::tryFrom($bagian);

            if ($kategori === null || ! Situs::bagianBerandaTampil($bagian) || ! Situs::kategoriTampil($kategori)) {
                continue;
            }

            $item = $kategori === Kategori::Agenda ? $this->agendaMendatang($jumlah) : $this->terbaru($kategori, $jumlah);

            if ($item->isNotEmpty()) {
                $seksi[] = ['kategori' => $kategori, 'item' => $item];
            }
        }

        return $seksi;
    }

    /**
     * Data widget jadwal sholat (hari ini & besok), atau null bila dimatikan / jadwal belum diisi.
     *
     * @return array<string, mixed>|null
     */
    private function jamSholat(): ?array
    {
        if (! Situs::bagianBerandaTampil('jadwal_sholat')) {
            return null;
        }

        $data = JadwalSholat::dataTampilan(today());

        return $data['jadwal'] === [] ? null : $data;
    }

    /**
     * @return Collection<int, Informasi>
     */
    private function terbaru(Kategori $kategori, int $jumlah): Collection
    {
        return Informasi::query()->terbit()->diBeranda()->dalamKategori($kategori)
            ->urutTerbaru()->limit($jumlah)->get();
    }

    /**
     * Agenda yang akan datang (urut terdekat); bila tidak ada, agenda terbaru.
     *
     * @return Collection<int, Informasi>
     */
    private function agendaMendatang(int $jumlah): Collection
    {
        $mendatang = Informasi::query()->terbit()->diBeranda()->dalamKategori(Kategori::Agenda)
            ->where('tanggal', '>=', today())
            ->oldest('tanggal')->limit($jumlah)->get();

        return $mendatang->isNotEmpty() ? $mendatang : $this->terbaru(Kategori::Agenda, $jumlah);
    }
}
