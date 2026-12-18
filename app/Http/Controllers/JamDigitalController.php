<?php

namespace App\Http\Controllers;

use App\Enums\Kategori;
use App\Models\Informasi;
use App\Models\Setting;
use App\Support\JadwalSholat;
use App\Support\LaporanKas;
use App\Support\Situs;
use App\Support\TampilanJam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Layar Jam Digital untuk TV masjid. Semua data disisipkan ke halaman (tanpa API),
 * sehingga jam tetap berjalan meski koneksi internet terputus.
 */
class JamDigitalController extends Controller
{
    /** @var list<Kategori> Kategori konten yang boleh dipilih admin sebagai slide. */
    public const KATEGORI_SLIDE = [Kategori::Pengumuman, Kategori::Agenda, Kategori::Kajian, Kategori::Berita, Kategori::Artikel, Kategori::Buletin];

    public function __invoke(Request $request): View
    {
        abort_unless(Situs::halamanTampil('jam_digital'), 404);

        $pratinjau = $this->pratinjau($request);
        $layar = $this->dataLayar($pratinjau);

        return view('jam-digital', [
            ...$layar,
            'versi' => $this->versiDari($layar),
            'asetOffline' => $this->asetOffline($layar),
            'pratinjau' => $pratinjau !== [],
        ]);
    }

    /**
     * Pratinjau tanpa menyimpan: ?gaya=desain_5&font=orbitron&tema=marun menimpa pengaturan hanya untuk
     * tampilan ini (sinkron otomatis dimatikan agar tidak memuat ulang). Nilai tak dikenal diabaikan.
     *
     * @return array<string, string>
     */
    private function pratinjau(Request $request): array
    {
        $pilihan = [
            'gaya_tampilan' => [$request->query('gaya'), array_keys(TampilanJam::pilihanGaya())],
            'font_jam' => [$request->query('font'), array_keys(TampilanJam::FONT)],
            'tema_warna' => [$request->query('tema'), array_keys(TampilanJam::TEMA)],
        ];

        return array_map(
            fn (array $p): string => $p[0],
            array_filter($pilihan, fn (array $p): bool => is_string($p[0]) && in_array($p[0], $p[1], true)),
        );
    }

    /**
     * Versi data layar (JSON kecil). Layar TV mengeceknya berkala; bila berbeda dari versi
     * yang sedang tampil, layar memuat ulang untuk mengambil data terbaru (sinkron otomatis).
     */
    public function versi(): JsonResponse
    {
        abort_unless(Situs::halamanTampil('jam_digital'), 404);

        return response()
            ->json(['versi' => $this->versiDari($this->dataLayar())])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * @param  array<string, string>  $timpa  pengaturan tampilan sementara (pratinjau)
     * @return array{namaMasjid: string, logo: ?string, data: array<string, mixed>, gaya: array<string, mixed>, subjudul: ?string, labelZona: string, slides: list<array<string, mixed>>, teksBerjalan: list<string>}
     */
    private function dataLayar(array $timpa = []): array
    {
        $pengaturan = [...JadwalSholat::pengaturan(), ...$timpa];

        return [
            'namaMasjid' => Situs::namaMasjid(),
            'logo' => media_url(Situs::pengaturan()['logo'] ?? null),
            'data' => JadwalSholat::dataTampilan(),
            'gaya' => TampilanJam::gaya($pengaturan),
            'subjudul' => tr($pengaturan['subjudul'] ?? null),
            'labelZona' => (string) ($pengaturan['label_zona'] ?? ''),
            'slides' => array_values(array_filter([
                ...$this->slidePesan($pengaturan),
                ...$this->slideKonten($pengaturan),
                ...$this->slideQris($pengaturan),
                LaporanKas::slide($pengaturan),
            ])),
            'teksBerjalan' => collect($pengaturan['teks_berjalan'])
                ->map(fn (array $baris): ?string => tr($baris['teks'] ?? null))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /**
     * Sidik jari isi layar + versi aset build (agar pembaruan tampilan/JS juga ikut tersinkron).
     *
     * @param  array<string, mixed>  $layar
     */
    private function versiDari(array $layar): string
    {
        $manifest = public_path('build/manifest.json');

        return substr(md5(json_encode($layar).'|'.(is_file($manifest) ? filemtime($manifest) : '')), 0, 16);
    }

    /**
     * Gambar & font yang disimpan service worker agar layar tetap lengkap saat offline.
     *
     * @param  array<string, mixed>  $layar
     * @return list<string>
     */
    private function asetOffline(array $layar): array
    {
        return array_values(array_unique(array_filter([
            $layar['logo'],
            ...$layar['data']['latar'],
            ...array_column($layar['slides'], 'gambar'),
            ...$layar['gaya']['fileFont'],
            Situs::asetBerversi('favicon.ico'),
            Situs::asetBerversi('favicon-96.png'),
        ])));
    }

    /**
     * Gambar QRIS dari menu Donasi sebagai slide poster (tampil di area slide, semua gaya).
     * Hanya bila diaktifkan di Jam Digital dan gambar QRIS sudah diupload.
     *
     * @param  array<string, mixed>  $pengaturan
     * @return list<array{jenis: string, label: ?string, judul: ?string, keterangan: ?string, isi: ?string, gambar: ?string, poster: bool}>
     */
    private function slideQris(array $pengaturan): array
    {
        $donasi = Setting::ambil('donasi');
        $gambar = media_url($donasi['qris'] ?? null);

        if (! ($pengaturan['slide_qris'] ?? false) || $gambar === null) {
            return [];
        }

        return [[
            'jenis' => 'qris',
            'label' => null,
            'judul' => tr($donasi['judul'] ?? null) ?: __('situs.jam.infak'),
            'keterangan' => null,
            'isi' => null,
            'gambar' => $gambar,
            'poster' => true,
        ]];
    }

    /**
     * @param  array<string, mixed>  $pengaturan
     * @return list<array{jenis: string, label: ?string, judul: ?string, keterangan: ?string, isi: ?string, gambar: ?string, poster: bool}>
     */
    private function slidePesan(array $pengaturan): array
    {
        return collect($pengaturan['pesan'])
            ->filter(fn (array $pesan): bool => filled(tr($pesan['isi'] ?? null)))
            ->map(fn (array $pesan): array => [
                'jenis' => 'pesan',
                'label' => null,
                'judul' => tr($pesan['judul'] ?? null),
                'keterangan' => null,
                'isi' => tr($pesan['isi']),
                'gambar' => null,
                'poster' => false,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $pengaturan
     * @return list<array{jenis: string, label: ?string, judul: ?string, keterangan: ?string, isi: ?string, gambar: ?string, poster: bool}>
     */
    private function slideKonten(array $pengaturan): array
    {
        $kategori = array_values(array_intersect(
            (array) $pengaturan['kategori_slide'],
            array_column(self::KATEGORI_SLIDE, 'value'),
            array_column(Situs::kategoriAktif(), 'value'),
        ));

        if (! $pengaturan['slide_konten'] || $kategori === []) {
            return [];
        }

        return Informasi::query()->terbit()
            ->whereIn('kategori', $kategori)
            ->urutTerbaru()
            ->limit((int) $pengaturan['jumlah_slide'])
            ->get()
            ->map(fn (Informasi $item): array => [
                'jenis' => 'konten',
                'label' => $item->kategori->label(),
                'judul' => tr($item->judul),
                'keterangan' => $item->keteranganWaktu(),
                'isi' => Str::limit(trim(strip_tags((string) tr($item->ringkasan))), 260),
                'gambar' => $item->gambarUrl(),
                // Konten bergambar tampil sebagai poster saja (utuh, tanpa teks) di layar TV.
                'poster' => $item->gambarUrl() !== null,
            ])
            ->all();
    }
}
