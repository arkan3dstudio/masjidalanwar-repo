<?php

namespace App\Support;

use App\Enums\Kategori;
use App\Models\Setting;
use Carbon\CarbonInterface;

/**
 * Fungsi bantu untuk tampilan website publik.
 */
class Situs
{
    /** @var list<string> */
    public const BAHASA = ['id', 'en'];

    /**
     * @return array<string, mixed>
     */
    public static function pengaturan(): array
    {
        return Setting::ambil('pengaturan');
    }

    /**
     * Bagian beranda yang bisa dinyalakan/dimatikan admin, dalam urutan tampil.
     * Kunci yang sama dengan nilai Kategori = bagian konten kategori itu (format kartu poster).
     *
     * @var array<string, string>
     */
    public const BAGIAN_BERANDA = [
        'jadwal_sholat' => 'Jadwal sholat',
        'tentang' => 'Tentang & visi misi',
        'agenda' => 'Agenda',
        'kajian' => 'Kajian',
        'pengumuman' => 'Pengumuman',
        'berita' => 'Berita',
        'artikel' => 'Artikel',
        'buletin' => 'Buletin',
        'video' => 'Video',
        'layanan' => 'Layanan',
    ];

    /** @var array<string, string> Halaman tetap (bukan kategori konten) yang bisa dinyalakan/dimatikan admin. */
    public const HALAMAN = [
        'profil' => 'Profil (tentang, sejarah, visi misi)',
        'kepengurusan' => 'Kepengurusan',
        'donasi' => 'Donasi',
        'jam_digital' => 'Jam Digital (layar TV)',
    ];

    /**
     * Apakah halaman tetap (kunci HALAMAN) aktif. Belum pernah diatur = aktif.
     */
    public static function halamanTampil(string $halaman): bool
    {
        $aktif = self::pengaturan()['halaman_aktif'] ?? null;

        return ! is_array($aktif) || in_array($halaman, $aktif, true);
    }

    /**
     * Kategori yang aktif di website. Belum pernah diatur = semua aktif.
     *
     * @return list<Kategori>
     */
    public static function kategoriAktif(): array
    {
        $aktif = self::pengaturan()['kategori_aktif'] ?? null;

        if (! is_array($aktif)) {
            return Kategori::cases();
        }

        return array_values(array_filter(Kategori::cases(), fn (Kategori $kategori): bool => in_array($kategori->value, $aktif, true)));
    }

    public static function kategoriTampil(Kategori $kategori): bool
    {
        return in_array($kategori, self::kategoriAktif(), true);
    }

    /**
     * Apakah bagian beranda (kunci BAGIAN_BERANDA) ditampilkan. Belum pernah diatur = tampil.
     */
    public static function bagianBerandaTampil(string $bagian): bool
    {
        $tampil = self::pengaturan()['bagian_beranda'] ?? null;

        return ! is_array($tampil) || in_array($bagian, $tampil, true);
    }

    /**
     * URL file di public/ dengan penanda versi (waktu ubah file), agar browser tidak memakai
     * salinan lama dari cache — penting untuk favicon yang di-cache sangat lama oleh browser.
     */
    public static function asetBerversi(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }

    public static function namaMasjid(): string
    {
        return self::pengaturan()['nama_masjid'] ?? 'Masjid Al-Anwar';
    }

    /**
     * Banner halaman: banner khusus kategori bila ada, selain itu banner default.
     */
    public static function banner(?Kategori $kategori = null): ?string
    {
        $pengaturan = self::pengaturan();

        if ($kategori) {
            foreach ($pengaturan['banner_kategori'] ?? [] as $banner) {
                if (($banner['kategori'] ?? null) === $kategori->value && filled($banner['gambar'] ?? null)) {
                    return media_url($banner['gambar']);
                }
            }
        }

        return media_url($pengaturan['banner_default'] ?? null);
    }

    /**
     * URL halaman yang sama dalam bahasa lain (mis. /id/profil → /en/profil).
     */
    public static function urlBahasa(string $bahasa): string
    {
        $path = preg_replace('#^(id|en)(?=/|$)#', $bahasa, request()->path()) ?? $bahasa;
        $query = request()->getQueryString();

        return url($path).($query ? '?'.$query : '');
    }

    /**
     * Apakah tautan menu sedang aktif (beranda harus sama persis, lainnya boleh sub-halaman).
     */
    public static function aktif(string $url): bool
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $sekarang = trim(request()->path(), '/');

        if (in_array($path, self::BAHASA, true)) {
            return $sekarang === $path;
        }

        return $sekarang === $path || str_starts_with($sekarang, $path.'/');
    }

    public static function tanggal(?CarbonInterface $tanggal): ?string
    {
        return $tanggal?->locale(app()->getLocale())->translatedFormat('j F Y');
    }

    public static function jam(?CarbonInterface $tanggal): ?string
    {
        return $tanggal?->format('H:i');
    }

    /**
     * Menu utama header.
     *
     * @return list<array{label: string, url?: string, anak?: list<array{label: string, url: string}>}>
     */
    public static function menu(): array
    {
        $kategori = fn (Kategori $k): array => ['label' => $k->label(), 'url' => route('informasi.index', ['kategori' => $k->value])];
        $aktif = fn (array $daftar): array => array_values(array_filter($daftar, self::kategoriTampil(...)));
        $subMenu = array_map($kategori, $aktif([
            Kategori::Artikel, Kategori::Kajian, Kategori::Pengumuman,
            Kategori::Buletin, Kategori::Video, Kategori::Layanan,
        ]));

        $profil = [
            ...(self::halamanTampil('profil') ? [
                ['label' => __('situs.nav.tentang'), 'url' => route('profil')],
                ['label' => __('situs.nav.sejarah'), 'url' => route('profil').'#sejarah'],
                ['label' => __('situs.nav.visi_misi'), 'url' => route('profil').'#visi-misi'],
            ] : []),
            ...(self::halamanTampil('kepengurusan') ? [
                ['label' => __('situs.nav.kepengurusan'), 'url' => route('profil.kepengurusan')],
            ] : []),
        ];

        return array_values(array_filter([
            ['label' => __('situs.nav.home'), 'url' => route('beranda')],
            $profil !== [] ? ['label' => __('situs.nav.profil'), 'anak' => $profil] : null,
            ...array_map($kategori, $aktif([Kategori::Agenda, Kategori::Berita])),
            $subMenu !== [] ? ['label' => __('situs.nav.konten'), 'anak' => $subMenu] : null,
        ]));
    }
}
