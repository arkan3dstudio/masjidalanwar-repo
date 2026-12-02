<?php

namespace App\Support;

/**
 * Font & tema warna layar Jam Digital. Semua font gratis (SIL Open Font License) dan disimpan
 * di server sendiri (`public/fonts/jam`), sehingga tetap tampil saat offline dan di browser TV lama.
 * Warna diterapkan dengan menimpa variabel tema Tailwind (--color-brand-*, --color-gold-*).
 */
class TampilanJam
{
    /**
     * 10 desain modern (dari mockup) + klasik (desain awal, bawaan, tidak berubah).
     * Desain hanya mengatur TATA LETAK & kulit (file resources/views/jam-digital/desain/desain_N.blade.php);
     * warna mengikuti Tema warna & font mengikuti pengaturan font, sama seperti Klasik.
     * Token: gelap (latar gelap dari warna utama), latarDari (utama|aksen|putih), sorot (utama|aksen).
     *
     * @var array<string, array<string, mixed>>
     */
    public const DESAIN = [
        'desain_1' => ['nama' => 'Desain 1 — Bilah: foto memudar kiri, bilah jadwal bawah', 'gelap' => false, 'latarDari' => 'utama', 'sorot' => 'utama'],
        'desain_2' => ['nama' => 'Desain 2 — Panel Samping: jadwal tegak di panel berwarna', 'gelap' => false, 'latarDari' => 'putih', 'sorot' => 'aksen'],
        'desain_3' => ['nama' => 'Desain 3 — Kaca: foto penuh layar, kartu kaca buram', 'gelap' => true, 'latarDari' => 'utama', 'sorot' => 'aksen'],
        'desain_4' => ['nama' => 'Desain 4 — Bingkai Emas: bingkai ganda, hitung mundur J:M:D', 'gelap' => false, 'latarDari' => 'aksen', 'sorot' => 'utama'],
        'desain_5' => ['nama' => 'Desain 5 — Lengkung: slide dalam bingkai kubah, jadwal berpuncak lengkung', 'gelap' => false, 'latarDari' => 'aksen', 'sorot' => 'utama'],
        'desain_6' => ['nama' => 'Desain 6 — Simetris: jam raksasa di tengah', 'gelap' => false, 'latarDari' => 'putih', 'sorot' => 'aksen'],
        'desain_7' => ['nama' => 'Desain 7 — Malam Garis: latar gelap, kartu bergaris tepi emas', 'gelap' => true, 'latarDari' => 'utama', 'sorot' => 'aksen'],
        'desain_8' => ['nama' => 'Desain 8 — Ubin: susunan petak (bento)', 'gelap' => false, 'latarDari' => 'utama', 'sorot' => 'utama'],
        'desain_9' => ['nama' => 'Desain 9 — Garis Waktu: jadwal sebagai garis waktu + progres', 'gelap' => false, 'latarDari' => 'utama', 'sorot' => 'utama'],
        'desain_10' => ['nama' => 'Desain 10 — Belah: panel warna penuh kiri, foto & slide kanan', 'gelap' => false, 'latarDari' => 'putih', 'sorot' => 'utama'],
    ];

    /** Nilai lama (sebelum ada 10 desain) dipetakan ke desain terdekat. */
    private const GAYA_LAMA = ['modern_terang' => 'desain_4', 'modern_gelap' => 'desain_7'];

    /** @return array<string, string> */
    public static function pilihanGaya(): array
    {
        return ['klasik' => 'Klasik — latar foto penuh, poster di samping jam (bawaan)', ...array_map(fn (array $d): string => $d['nama'], self::DESAIN)];
    }

    /** @var array<string, array{nama: string, keluarga: string, bobot: list<int>, cadangan: string, lebar: float}> lebar = lebar "00:00:00" tebal dalam em (diukur di browser) */
    public const FONT = [
        'inter' => ['nama' => 'Inter (bawaan)', 'keluarga' => 'Inter', 'bobot' => [], 'cadangan' => 'sans-serif', 'lebar' => 4.216],
        'poppins' => ['nama' => 'Poppins — bulat & ramah', 'keluarga' => 'Poppins', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif', 'lebar' => 4.28],
        'montserrat' => ['nama' => 'Montserrat — tegas & modern', 'keluarga' => 'Montserrat', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif', 'lebar' => 4.524],
        'rubik' => ['nama' => 'Rubik — lembut', 'keluarga' => 'Rubik', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif', 'lebar' => 4.362],
        'lexend' => ['nama' => 'Lexend — sangat mudah dibaca', 'keluarga' => 'Lexend', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif', 'lebar' => 4.364],
        'oswald' => ['nama' => 'Oswald — ramping & tinggi', 'keluarga' => 'Oswald', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif', 'lebar' => 3.656],
        'bebas-neue' => ['nama' => 'Bebas Neue — huruf besar tebal', 'keluarga' => 'Bebas Neue', 'bobot' => [400], 'cadangan' => 'sans-serif', 'lebar' => 2.576],
        'orbitron' => ['nama' => 'Orbitron — gaya digital futuristik', 'keluarga' => 'Orbitron', 'bobot' => [400, 600, 700], 'cadangan' => 'sans-serif', 'lebar' => 5.278],
        'share-tech-mono' => ['nama' => 'Share Tech Mono — gaya jam digital', 'keluarga' => 'Share Tech Mono', 'bobot' => [400], 'cadangan' => 'monospace', 'lebar' => 4.12],
        'playfair' => ['nama' => 'Playfair Display — serif elegan', 'keluarga' => 'Playfair Display', 'bobot' => [400, 600, 700], 'cadangan' => 'serif', 'lebar' => 4.25],
    ];

    /**
     * Tiap tema: utama (latar, --brand-800), gelap (layar adzan/iqamah & teks di atas aksen, --brand-900),
     * aksen (kotak waktu aktif & label, --gold-500), aksen muda (angka hitung mundur & judul, --gold-300).
     *
     * @var array<string, array{nama: string, utama: string, gelap: string, aksen: string, aksen_muda: string}>
     */
    public const TEMA = [
        'zamrud' => ['nama' => 'Hijau zamrud & emas (bawaan)', 'utama' => '#0a4f3c', 'gelap' => '#073b2d', 'aksen' => '#c9a24a', 'aksen_muda' => '#ead39a'],
        'masjid' => ['nama' => 'Abu & kuning', 'utama' => '#3e4d61', 'gelap' => '#28323f', 'aksen' => '#c2a062', 'aksen_muda' => '#e8d7aa'],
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
     * Data gaya untuk halaman layar TV. Warna & font selalu dari pengaturan admin (Tema warna, Font teks,
     * Font angka jam) — juga untuk desain 1–10; desain hanya menambah latar (diturunkan dari warna tema).
     *
     * @param  array<string, mixed>  $pengaturan
     * @return array{gaya: string, desain: ?array<string, mixed>, variabel: string, fontFace: string, fontTeks: string, fontJam: string, warnaTema: string, fileFont: list<string>}
     */
    public static function gaya(array $pengaturan): array
    {
        $gaya = (string) ($pengaturan['gaya_tampilan'] ?? 'klasik');
        $gaya = self::GAYA_LAMA[$gaya] ?? $gaya;
        $desain = self::DESAIN[$gaya] ?? null;
        $gaya = $desain ? $gaya : 'klasik';

        $warna = self::warna($pengaturan);
        $fontTeks = self::kunciFont($pengaturan['font_teks'] ?? null);
        $fontJam = self::kunciFont($pengaturan['font_jam'] ?? null);

        $fontFace = '';
        $fileFont = [];
        foreach (array_unique([$fontTeks, $fontJam]) as $kunci) {
            foreach (self::FONT[$kunci]['bobot'] as $bobot) {
                $url = asset("fonts/jam/{$kunci}-{$bobot}.woff2");
                $fileFont[] = $url;
                $fontFace .= sprintf(
                    "@font-face{font-family:'%s';font-style:normal;font-weight:%d;font-display:swap;src:url('%s') format('woff2')}",
                    self::FONT[$kunci]['keluarga'], $bobot, $url,
                );
            }
        }

        // Skala ukuran jam agar lebar "00:00:00" setara Inter: font lebar (Orbitron) mengecil, font ramping membesar.
        $skalaJam = round(min(1.15, max(0.8, self::FONT['inter']['lebar'] / self::FONT[$fontJam]['lebar'])), 3);

        $variabel = sprintf(
            '--color-brand-800:%s;--color-brand-900:%s;--color-gold-500:%s;--color-gold-300:%s;--skala-jam:%s',
            $warna['utama'], $warna['gelap'], $warna['aksen'], $warna['aksen_muda'], $skalaJam,
        );
        // Lapisan di atas gambar Latar (penuh layar di semua gaya): Klasik selalu hitam. Desain: "gelap" = hitam
        // dan desain beralih ke mode gelap (teks putih) agar terbaca; "desain" = warna latar desain itu sendiri.
        $lapisan = '#000';
        if ($desain) {
            $lapisanGelap = ($pengaturan['lapisan_latar'] ?? 'gelap') !== 'desain';
            if ($lapisanGelap && ! empty($pengaturan['latar'])) {
                $desain['gelap'] = true;
            }
            $lapisan = $lapisanGelap ? '#000' : 'var(--jam-latar)';
            [$latar, $teks] = self::latarDesain($desain, $warna);
            $variabel .= sprintf(';--jam-latar:%s;--jam-teks:%s', $latar, $teks);
        }

        return [
            'gaya' => $gaya,
            'desain' => $desain,
            'variabel' => $variabel,
            'fontFace' => $fontFace,
            'fontTeks' => self::keluargaCss($fontTeks),
            'fontJam' => self::keluargaCss($fontJam),
            'warnaTema' => $warna['utama'],
            'lapisan' => $lapisan,
            'fileFont' => $fileFont,
        ];
    }

    /**
     * Latar & warna teks desain, diturunkan dari warna tema: gelap = gradasi warna utama;
     * terang = putih bersemu warna utama/aksen (krem bila aksen emas).
     *
     * @param  array<string, mixed>  $desain
     * @param  array{utama: string, gelap: string, aksen: string, aksen_muda: string}  $warna
     * @return array{0: string, 1: string}
     */
    private static function latarDesain(array $desain, array $warna): array
    {
        if ($desain['gelap']) {
            return [sprintf('linear-gradient(135deg,%s 0%%,%s 100%%)', $warna['utama'], $warna['gelap']), '#ffffff'];
        }

        $dasar = match ($desain['latarDari']) {
            'aksen' => [$warna['aksen'], 0.93, 0.80],
            'putih' => [$warna['utama'], 0.99, 0.95],
            default => [$warna['utama'], 0.97, 0.88],
        };

        return [
            sprintf('linear-gradient(135deg,%s 0%%,%s 100%%)', self::campur($dasar[0], '#ffffff', $dasar[1]), self::campur($dasar[0], '#ffffff', $dasar[2])),
            $warna['gelap'],
        ];
    }

    /**
     * Variabel warna untuk WEBSITE bila admin menyalakan "Website ikut tema warna Jam Digital". Seluruh palet
     * brand-50…900 & gold-300…600 diturunkan dari warna tema: tingkat terang mengikuti palet hijau bawaan
     * (rona & kejenuhan dari warna utama), sehingga kontras teks tetap sama. Null = pakai warna bawaan
     * (sakelar mati, atau tema Hijau zamrud yang memang sama dengan bawaan).
     *
     * @param  array<string, mixed>|null  $pengaturan  bawaan: pengaturan Jam Digital tersimpan
     * @return array{variabel: string, warnaTema: string}|null
     */
    public static function temaSitus(?array $pengaturan = null): ?array
    {
        $pengaturan ??= JadwalSholat::pengaturan();

        if (! ($pengaturan['tema_situs'] ?? false) || ($pengaturan['tema_warna'] ?? 'zamrud') === 'zamrud') {
            return null;
        }

        $warna = self::warna($pengaturan);
        [$h, $sat, $terang] = self::keHsl($warna['utama']);
        $sedang = fn (float $kali): string => self::dariHsl($h, $sat, min(0.6, $terang * $kali));

        $palet = [
            'brand-50' => self::dariHsl($h, $sat, 0.96),
            'brand-100' => self::dariHsl($h, $sat, 0.90),
            'brand-200' => self::dariHsl($h, $sat, 0.80),
            'brand-300' => self::dariHsl($h, $sat, 0.67),
            'brand-500' => $sedang(1.85),
            'brand-600' => $sedang(1.55),
            'brand-700' => $sedang(1.2),
            'brand-800' => $warna['utama'],
            'brand-900' => $warna['gelap'],
            'gold-300' => $warna['aksen_muda'],
            'gold-400' => self::campur($warna['aksen'], '#ffffff', 0.3),
            'gold-500' => $warna['aksen'],
            'gold-600' => self::campur($warna['aksen'], '#000000', 0.16),
        ];

        return [
            'variabel' => implode(';', array_map(fn (string $nama, string $nilai): string => "--color-{$nama}:{$nilai}", array_keys($palet), $palet)),
            'warnaTema' => $palet['brand-700'],
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float} rona (0–1), kejenuhan, terang
     */
    private static function keHsl(string $warna): array
    {
        [$r, $g, $b] = array_map(fn (int $x): float => $x / 255, sscanf($warna, '#%02x%02x%02x'));
        $maks = max($r, $g, $b);
        $min = min($r, $g, $b);
        $terang = ($maks + $min) / 2;
        $d = $maks - $min;

        if ($d == 0.0) {
            return [0.0, 0.0, $terang];
        }

        $sat = $d / (1 - abs(2 * $terang - 1));
        $h = match ($maks) {
            $r => fmod(($g - $b) / $d + 6, 6),
            $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };

        return [$h / 6, min(1.0, $sat), $terang];
    }

    private static function dariHsl(float $h, float $sat, float $terang): string
    {
        $c = (1 - abs(2 * $terang - 1)) * $sat;
        $x = $c * (1 - abs(fmod($h * 6, 2) - 1));
        $m = $terang - $c / 2;
        [$r, $g, $b] = match ((int) floor($h * 6) % 6) {
            0 => [$c, $x, 0],
            1 => [$x, $c, 0],
            2 => [0, $c, $x],
            3 => [0, $x, $c],
            4 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        return sprintf('#%02x%02x%02x', ...array_map(fn (float $v): int => (int) round(($v + $m) * 255), [$r, $g, $b]));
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
