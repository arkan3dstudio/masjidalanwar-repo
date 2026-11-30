<?php

namespace App\Support;

/**
 * Font & tema warna layar Jam Digital. Semua font gratis (SIL Open Font License) dan disimpan
 * di server sendiri (`public/fonts/jam`), sehingga tetap tampil saat offline dan di browser TV lama.
 * Warna diterapkan dengan menimpa variabel tema Tailwind (--color-brand-*, --color-gold-*).
 */
class TampilanJam
{
    /** @var array<string, array{nama: string, keluarga: string, bobot: list<int>, cadangan: string}> */
    public const FONT = [
        'inter' => ['nama' => 'Inter (bawaan)', 'keluarga' => 'Inter', 'bobot' => [], 'cadangan' => 'sans-serif'],
        'poppins' => ['nama' => 'Poppins — bulat & ramah', 'keluarga' => 'Poppins', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif'],
        'montserrat' => ['nama' => 'Montserrat — tegas & modern', 'keluarga' => 'Montserrat', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif'],
        'rubik' => ['nama' => 'Rubik — lembut', 'keluarga' => 'Rubik', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif'],
        'lexend' => ['nama' => 'Lexend — sangat mudah dibaca', 'keluarga' => 'Lexend', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif'],
        'oswald' => ['nama' => 'Oswald — ramping & tinggi', 'keluarga' => 'Oswald', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif'],
        'bebas-neue' => ['nama' => 'Bebas Neue — huruf besar tebal', 'keluarga' => 'Bebas Neue', 'bobot' => [400], 'cadangan' => 'sans-serif'],
        'orbitron' => ['nama' => 'Orbitron — gaya digital futuristik', 'keluarga' => 'Orbitron', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif'],
        'share-tech-mono' => ['nama' => 'Share Tech Mono — gaya jam digital', 'keluarga' => 'Share Tech Mono', 'bobot' => [400], 'cadangan' => 'monospace'],
    ];

    /**
     * Tiap tema: utama (latar, --brand-800), gelap (layar adzan/iqamah & teks di atas aksen, --brand-900),
     * aksen (kotak waktu aktif & label, --gold-500), aksen muda (angka hitung mundur & judul, --gold-300).
     *
     * @var array<string, array{nama: string, utama: string, gelap: string, aksen: string, aksen_muda: string}>
     */
    public const TEMA = [
        'zamrud' => ['nama' => 'Hijau zamrud & emas (bawaan)', 'utama' => '#0a4f3c', 'gelap' => '#073b2d', 'aksen' => '#c9a24a', 'aksen_muda' => '#ead39a'],
        'biru_malam' => ['nama' => 'Biru malam & emas', 'utama' => '#1e2f5c', 'gelap' => '#131f40', 'aksen' => '#e0b04a', 'aksen_muda' => '#fcd98a'],
        'hitam_emas' => ['nama' => 'Hitam & emas', 'utama' => '#1c1c1e', 'gelap' => '#0e0e10', 'aksen' => '#d4af37', 'aksen_muda' => '#f0d78c'],
        'tosca' => ['nama' => 'Tosca & kuning gading', 'utama' => '#0f5e63', 'gelap' => '#0a4246', 'aksen' => '#e3b85a', 'aksen_muda' => '#f8e3a3'],
        'ungu' => ['nama' => 'Ungu & emas', 'utama' => '#3f2a6b', 'gelap' => '#2a1b4a', 'aksen' => '#d9a93f', 'aksen_muda' => '#f3d58f'],
        'marun' => ['nama' => 'Merah marun & emas', 'utama' => '#6b1f2a', 'gelap' => '#47131b', 'aksen' => '#d8a44a', 'aksen_muda' => '#f5d9a0'],
        'coklat' => ['nama' => 'Coklat kayu & krem', 'utama' => '#4a3326', 'gelap' => '#2f2018', 'aksen' => '#c99a52', 'aksen_muda' => '#ecd3a0'],
    ];

    /** @return array<string, string> */
    public static function pilihanFont(): array
    {
        return array_map(fn (array $font): string => $font['nama'], self::FONT);
    }

    /** @return array<string, string> */
    public static function pilihanTema(): array
    {
        return [...array_map(fn (array $tema): string => $tema['nama'], self::TEMA), 'kustom' => 'Kustom (pilih warna sendiri)'];
    }

    /**
     * Data gaya untuk halaman layar TV.
     *
     * @param  array<string, mixed>  $pengaturan
     * @return array{variabel: string, fontFace: string, fontTeks: string, fontJam: string, warnaTema: string, fileFont: list<string>}
     */
    public static function gaya(array $pengaturan): array
    {
        $warna = self::warna($pengaturan);
        $kunciFont = array_unique([self::kunciFont($pengaturan['font_teks'] ?? null), self::kunciFont($pengaturan['font_jam'] ?? null)]);

        $fontFace = '';
        $fileFont = [];
        foreach ($kunciFont as $kunci) {
            foreach (self::FONT[$kunci]['bobot'] as $bobot) {
                $url = asset("fonts/jam/{$kunci}-{$bobot}.woff2");
                $fileFont[] = $url;
                $fontFace .= sprintf(
                    "@font-face{font-family:'%s';font-style:normal;font-weight:%d;font-display:swap;src:url('%s') format('woff2')}",
                    self::FONT[$kunci]['keluarga'], $bobot, $url,
                );
            }
        }

        return [
            'variabel' => sprintf(
                '--color-brand-800:%s;--color-brand-900:%s;--color-gold-500:%s;--color-gold-300:%s',
                $warna['utama'], $warna['gelap'], $warna['aksen'], $warna['aksen_muda'],
            ),
            'fontFace' => $fontFace,
            'fontTeks' => self::keluargaCss(self::kunciFont($pengaturan['font_teks'] ?? null)),
            'fontJam' => self::keluargaCss(self::kunciFont($pengaturan['font_jam'] ?? null)),
            'warnaTema' => $warna['utama'],
            'fileFont' => $fileFont,
        ];
    }

    /**
     * @param  array<string, mixed>  $pengaturan
     * @return array{utama: string, gelap: string, aksen: string, aksen_muda: string}
     */
    public static function warna(array $pengaturan): array
    {
        $tema = (string) ($pengaturan['tema_warna'] ?? 'zamrud');

        if ($tema === 'kustom') {
            $utama = self::hex($pengaturan['warna_utama'] ?? null) ?? self::TEMA['zamrud']['utama'];
            $aksen = self::hex($pengaturan['warna_aksen'] ?? null) ?? self::TEMA['zamrud']['aksen'];

            return [
                'utama' => $utama,
                'gelap' => self::campur($utama, '#000000', 0.3),
                'aksen' => $aksen,
                'aksen_muda' => self::campur($aksen, '#ffffff', 0.45),
            ];
        }

        $pilihan = self::TEMA[$tema] ?? self::TEMA['zamrud'];

        return ['utama' => $pilihan['utama'], 'gelap' => $pilihan['gelap'], 'aksen' => $pilihan['aksen'], 'aksen_muda' => $pilihan['aksen_muda']];
    }

    private static function kunciFont(mixed $kunci): string
    {
        return is_string($kunci) && isset(self::FONT[$kunci]) ? $kunci : 'inter';
    }

    private static function keluargaCss(string $kunci): string
    {
        $font = self::FONT[$kunci];

        return $kunci === 'inter'
            ? "'Inter', ui-sans-serif, system-ui, sans-serif"
            : "'{$font['keluarga']}', {$font['cadangan']}";
    }

    /** Warna #rrggbb yang sah (huruf kecil), atau null. Mencegah isian aneh masuk ke CSS. */
    private static function hex(mixed $nilai): ?string
    {
        return is_string($nilai) && preg_match('/^#[0-9a-fA-F]{6}$/', $nilai) ? strtolower($nilai) : null;
    }

    /** Campur dua warna hex: $porsi = bagian warna kedua (0–1). */
    private static function campur(string $warna, string $dengan, float $porsi): string
    {
        $a = sscanf($warna, '#%02x%02x%02x');
        $b = sscanf($dengan, '#%02x%02x%02x');

        return sprintf('#%02x%02x%02x', ...array_map(
            fn (int $x, int $y): int => (int) round($x + ($y - $x) * $porsi),
            $a, $b,
        ));
    }
}
