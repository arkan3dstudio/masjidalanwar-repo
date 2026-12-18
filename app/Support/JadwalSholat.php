<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;

/**
 * Jadwal sholat tahunan untuk fitur Jam Digital.
 *
 * Sumber jadwal adalah teks berformat "JS_TIMES" (satu baris per tanggal) yang ditempel admin:
 *     "01-01~~~~~05:09|06:28|12:32|15:55|18:29|19:41"
 *     (bulan-tanggal, lalu Subuh|Terbit|Dzuhur|Ashar|Maghrib|Isya dalam jam lokal 24 jam)
 * Tidak ada perhitungan astronomi atau API: jam di browser cukup membaca baris hari ini.
 */
class JadwalSholat
{
    /** Kunci baris di tabel settings. */
    public const KUNCI = 'jam_digital';

    /** @var list<string> Urutan kolom pada setiap baris jadwal. */
    public const WAKTU = ['subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'];

    /** @var list<string> Waktu yang memiliki adzan dan iqamah (Terbit tidak). */
    public const WAKTU_SHOLAT = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

    /**
     * Pengaturan bawaan, dipakai untuk isian yang belum disimpan admin.
     *
     * @return array{jadwal_teks: string, iqamah: array<string, int>, imsak_menit: int, tampil_imsak: bool, tampil_terbit: bool, durasi_adzan: int, durasi_sholat: int, koreksi_hijriah: int, format_24_jam: bool, bunyi_beep: bool, beep_volume: int, beep_lama: int, beep_hitung_mundur: int, jaga_layar: bool, gaya_tampilan: string, subjudul: array<string, string>, label_zona: string, slide_qris: bool, tema_situs: bool, lapisan_latar: string, buram_latar: int, tema_warna: string, warna_utama: string, warna_aksen: string, font_teks: string, font_jam: string, slide_konten: bool, kategori_slide: list<string>, jumlah_slide: int, durasi_slide: int, latar: list<string>, ganti_latar: int, gelap_latar: int, muat_ulang_jam: int, teks_berjalan: list<array<string, mixed>>, pesan: list<array<string, mixed>>, jumat_aktif: bool, jumat_tanpa_iqamah: bool, jumat_durasi_penanda: int, jumat_durasi_khutbah: int, jumat_pesan_khutbah: array<string, string>, jumat_petugas: array<string, ?string>, jumat_jadwal: list<array<string, mixed>>, ramadhan_mode: string, ramadhan_sahur_menit: int, ramadhan_beep_imsak: bool, ramadhan_tarawih: array<string, string>, kas_aktif: bool, kas_judul: array<string, string>, kas_periode: string, kas_saldo_awal: int, kas_pemasukan: list<array<string, mixed>>, kas_pengeluaran: list<array<string, mixed>>, redup_jadwal: list<array<string, mixed>>}
     */
    public static function bawaan(): array
    {
        return [
            'jadwal_teks' => '',
            'iqamah' => ['subuh' => 15, 'dzuhur' => 10, 'ashar' => 10, 'maghrib' => 10, 'isya' => 10],
            'imsak_menit' => 10,
            'tampil_imsak' => true,
            'tampil_terbit' => true,
            'durasi_adzan' => 4,
            'durasi_sholat' => 15,
            'koreksi_hijriah' => 0,
            'format_24_jam' => true,
            'bunyi_beep' => true,
            'beep_volume' => 80,
            'beep_lama' => 3,
            'beep_hitung_mundur' => 10,
            'jaga_layar' => true,
            'gaya_tampilan' => 'klasik',
            'subjudul' => ['id' => '', 'en' => ''],
            'label_zona' => 'WIB',
            'slide_qris' => false,
            'tema_situs' => false,
            'lapisan_latar' => 'gelap',
            'buram_latar' => 0,
            'tema_warna' => 'zamrud',
            'warna_utama' => '#0a4f3c',
            'warna_aksen' => '#c9a24a',
            'font_teks' => 'inter',
            'font_jam' => 'inter',
            'slide_konten' => true,
            'kategori_slide' => ['pengumuman', 'agenda', 'kajian', 'berita'],
            'jumlah_slide' => 6,
            'durasi_slide' => 12,
            'latar' => [],
            'ganti_latar' => 60,
            'gelap_latar' => 60,
            'muat_ulang_jam' => 6,
            'teks_berjalan' => [],
            'pesan' => [],
            // Sholat Jumat
            'jumat_aktif' => true,
            'jumat_tanpa_iqamah' => true,
            'jumat_durasi_penanda' => 3,
            'jumat_durasi_khutbah' => 45,
            'jumat_pesan_khutbah' => [
                'id' => 'Khutbah Jumat sedang berlangsung. Mohon tidak berbicara dan nonaktifkan telepon genggam.',
                'en' => 'Friday sermon in progress. Please remain silent and switch off your phone.',
            ],
            'jumat_petugas' => ['khatib' => null, 'imam' => null, 'muadzin' => null, 'tema' => null],
            'jumat_jadwal' => [],
            // Ramadhan
            'ramadhan_mode' => 'otomatis',
            'ramadhan_sahur_menit' => 60,
            'ramadhan_beep_imsak' => true,
            'ramadhan_tarawih' => ['id' => '', 'en' => ''],
            // Laporan kas (slide)
            'kas_aktif' => false,
            'kas_judul' => ['id' => 'Laporan Kas Masjid', 'en' => 'Mosque Cash Report'],
            'kas_periode' => '',
            'kas_saldo_awal' => 0,
            'kas_pemasukan' => [],
            'kas_pengeluaran' => [],
            // Layar redup terjadwal
            'redup_jadwal' => [],
        ];
    }

    /**
     * Data Sholat Jumat untuk browser: pengaturan + petugas bawaan + petugas per tanggal (Y-m-d).
     *
     * @param  array<string, mixed>  $pengaturan
     * @return array{aktif: bool, tanpaIqamah: bool, durasiPenanda: int, durasiKhutbah: int, pesanKhutbah: ?string, petugas: array<string, ?string>, jadwal: array<string, array<string, ?string>>}
     */
    public static function dataJumat(array $pengaturan): array
    {
        $rapikan = fn (array $baris): array => array_map(
            fn (mixed $nilai): ?string => filled($nilai) ? trim((string) $nilai) : null,
            array_intersect_key(array_replace(['khatib' => null, 'imam' => null, 'muadzin' => null, 'tema' => null], $baris), array_flip(['khatib', 'imam', 'muadzin', 'tema'])),
        );

        $jadwal = [];
        foreach ((array) $pengaturan['jumat_jadwal'] as $baris) {
            if (filled($baris['tanggal'] ?? null)) {
                $jadwal[substr((string) $baris['tanggal'], 0, 10)] = $rapikan($baris);
            }
        }

        return [
            'aktif' => (bool) $pengaturan['jumat_aktif'],
            'tanpaIqamah' => (bool) $pengaturan['jumat_tanpa_iqamah'],
            'durasiPenanda' => max(1, (int) $pengaturan['jumat_durasi_penanda']),
            'durasiKhutbah' => max(5, (int) $pengaturan['jumat_durasi_khutbah']),
            'pesanKhutbah' => tr($pengaturan['jumat_pesan_khutbah'] ?? null) ?: tr(self::bawaan()['jumat_pesan_khutbah']),
            'petugas' => $rapikan((array) $pengaturan['jumat_petugas']),
            'jadwal' => $jadwal,
        ];
    }

    /**
     * Pengaturan tersimpan digabung dengan nilai bawaan.
     *
     * @return array<string, mixed>
     */
    public static function pengaturan(): array
    {
        $mentah = Setting::ambil(self::KUNCI);
        $tersimpan = array_filter($mentah, fn (mixed $nilai): bool => $nilai !== null);
        $pengaturan = array_replace(self::bawaan(), $tersimpan);

        // Label zona yang sengaja dikosongkan admin = disembunyikan, bukan kembali ke "WIB".
        if (array_key_exists('label_zona', $mentah) && $mentah['label_zona'] === null) {
            $pengaturan['label_zona'] = '';
        }
        $pengaturan['iqamah'] = array_replace(self::bawaan()['iqamah'], array_filter((array) ($tersimpan['iqamah'] ?? []), 'is_numeric'));

        return $pengaturan;
    }

    /**
     * Urai teks JS_TIMES menjadi jadwal per tanggal. Baris yang tidak sesuai format diabaikan.
     *
     * @return array<string, array<string, string>> mis. ['01-01' => ['subuh' => '05:09', ...]]
     */
    public static function urai(string $teks): array
    {
        $jam = '(\d{1,2}):(\d{2})';
        $pola = '/(\d{2})-(\d{2})~+'.implode('\|', array_fill(0, count(self::WAKTU), $jam)).'/';

        preg_match_all($pola, $teks, $cocok, PREG_SET_ORDER);

        $jadwal = [];

        foreach ($cocok as $baris) {
            [$bulan, $tanggal] = [(int) $baris[1], (int) $baris[2]];

            if (! checkdate($bulan, $tanggal, 2024)) {
                continue;
            }

            $waktu = [];

            foreach (self::WAKTU as $i => $nama) {
                [$h, $m] = [(int) $baris[3 + $i * 2], (int) $baris[4 + $i * 2]];

                if ($h > 23 || $m > 59) {
                    continue 2;
                }

                $waktu[$nama] = sprintf('%02d:%02d', $h, $m);
            }

            $jadwal[sprintf('%02d-%02d', $bulan, $tanggal)] = $waktu;
        }

        ksort($jadwal);

        return $jadwal;
    }

    /**
     * Baris keterangan di awal file (mis. metode, kota, koordinat), tanpa tanda komentar.
     *
     * @return list<string>
     */
    public static function keterangan(string $teks): array
    {
        preg_match_all('#^\s*//[-\s]*(.+?)\s*$#m', $teks, $cocok);

        return array_values(array_filter($cocok[1], fn (string $baris): bool => ! str_starts_with($baris, 'http')));
    }

    /**
     * Jadwal untuk satu tanggal, termasuk Imsak. 29 Februari memakai 28 Februari bila tidak ada.
     *
     * @return array<string, string>|null
     */
    public static function untukTanggal(CarbonInterface $tanggal): ?array
    {
        $pengaturan = self::pengaturan();
        $jadwal = self::urai($pengaturan['jadwal_teks']);
        $waktu = $jadwal[$tanggal->format('m-d')] ?? ($tanggal->format('m-d') === '02-29' ? ($jadwal['02-28'] ?? null) : null);

        if ($waktu === null) {
            return null;
        }

        [$h, $m] = array_map('intval', explode(':', $waktu['subuh']));
        $imsak = ($h * 60 + $m - (int) $pengaturan['imsak_menit'] + 1440) % 1440;

        return ['imsak' => sprintf('%02d:%02d', intdiv($imsak, 60), $imsak % 60)] + $waktu;
    }

    /**
     * Mode Ramadhan untuk browser. "otomatis" = aktif selama bulan Ramadhan menurut kalender Hijriah
     * di layar (ikut koreksi Hijriah; berganti saat Maghrib, jadi tarawih malam pertama sudah ikut).
     *
     * @param  array<string, mixed>  $pengaturan
     * @return array{mode: string, sahurMenit: int, beepImsak: bool, tarawih: ?string}
     */
    public static function dataRamadhan(array $pengaturan): array
    {
        $mode = (string) $pengaturan['ramadhan_mode'];

        return [
            'mode' => in_array($mode, ['otomatis', 'nyala', 'mati'], true) ? $mode : 'otomatis',
            'sahurMenit' => min(180, max(0, (int) $pengaturan['ramadhan_sahur_menit'])),
            'beepImsak' => (bool) $pengaturan['ramadhan_beep_imsak'],
            'tarawih' => tr($pengaturan['ramadhan_tarawih'] ?? null) ?: null,
        ];
    }

    /**
     * Jadwal layar redup (boleh lebih dari satu). Jam dalam menit sejak tengah malam; selesai ≤ mulai
     * berarti melewati tengah malam (mis. 22:00–03:30). Hari kosong = setiap hari (0 = Ahad).
     *
     * @param  array<string, mixed>  $pengaturan
     * @return list<array{mulai: int, selesai: int, tingkat: int, hari: list<int>}>
     */
    public static function dataRedup(array $pengaturan): array
    {
        $keMenit = function (mixed $jam): ?int {
            if (! is_string($jam) || ! preg_match('/^(\d{1,2}):(\d{2})/', $jam, $m) || (int) $m[1] > 23 || (int) $m[2] > 59) {
                return null;
            }

            return (int) $m[1] * 60 + (int) $m[2];
        };

        $hasil = [];
        foreach ((array) $pengaturan['redup_jadwal'] as $baris) {
            $mulai = $keMenit($baris['mulai'] ?? null);
            $selesai = $keMenit($baris['selesai'] ?? null);
            if ($mulai === null || $selesai === null || $mulai === $selesai) {
                continue;
            }
            $hasil[] = [
                'mulai' => $mulai,
                'selesai' => $selesai,
                'tingkat' => min(100, max(30, (int) ($baris['tingkat'] ?? 85))),
                'hari' => array_values(array_unique(array_map('intval', array_filter(
                    (array) ($baris['hari'] ?? []),
                    fn (mixed $h): bool => is_numeric($h) && (int) $h >= 0 && (int) $h <= 6,
                )))),
            ];
        }

        return $hasil;
    }

    /**
     * Waktu yang tampil di baris jadwal (urutan tetap). Imsak & Terbit bisa disembunyikan admin;
     * lima waktu sholat selalu tampil.
     *
     * @param  array<string, mixed>  $pengaturan
     * @return list<string>
     */
    public static function waktuTampil(array $pengaturan): array
    {
        return array_values(array_filter(
            ['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'],
            fn (string $nama): bool => match ($nama) {
                'imsak' => (bool) ($pengaturan['tampil_imsak'] ?? true),
                'terbit' => (bool) ($pengaturan['tampil_terbit'] ?? true),
                default => true,
            },
        ));
    }

    /**
     * Data yang disisipkan ke halaman untuk dijalankan di browser (tanpa API).
     * Dengan $sekitar, jadwal dibatasi ke tanggal itu dan besoknya (cukup untuk widget beranda).
     *
     * @return array{jadwal: array<string, array<string, string>>, iqamah: array<string, int>, imsakMenit: int, waktuTampil: list<string>, durasiAdzan: int, durasiSholat: int, koreksiHijriah: int, format24: bool, beep: bool, volumeBeep: float, lamaBeep: int, hitungMundurBeep: int, jagaLayar: bool, durasiSlide: int, muatUlangJam: int, latar: list<string>, gantiLatar: int, gelapLatar: int, buramLatar: int, locale: string, hari: list<string>, bulanHijriah: list<string>, akhiranHijriah: string, jumat: array<string, mixed>, ramadhan: array<string, mixed>, redup: list<array<string, mixed>>, label: array<string, string>}
     */
    public static function dataTampilan(?CarbonInterface $sekitar = null): array
    {
        $pengaturan = self::pengaturan();
        $jadwal = self::urai($pengaturan['jadwal_teks']);

        if ($sekitar !== null) {
            $tanggal = [$sekitar->format('m-d'), $sekitar->copy()->addDay()->format('m-d'), '02-28'];
            $jadwal = array_intersect_key($jadwal, array_flip($tanggal));
        }

        return [
            'jadwal' => $jadwal,
            'iqamah' => array_map('intval', $pengaturan['iqamah']),
            'imsakMenit' => (int) $pengaturan['imsak_menit'],
            'waktuTampil' => self::waktuTampil($pengaturan),
            'durasiAdzan' => (int) $pengaturan['durasi_adzan'],
            'durasiSholat' => (int) $pengaturan['durasi_sholat'],
            'koreksiHijriah' => (int) $pengaturan['koreksi_hijriah'],
            'format24' => (bool) $pengaturan['format_24_jam'],
            'beep' => (bool) $pengaturan['bunyi_beep'],
            'volumeBeep' => min(100, max(10, (int) $pengaturan['beep_volume'])) / 100.0,
            'lamaBeep' => min(10, max(1, (int) $pengaturan['beep_lama'])),
            'jagaLayar' => (bool) $pengaturan['jaga_layar'],
            'hitungMundurBeep' => min(30, max(0, (int) $pengaturan['beep_hitung_mundur'])),
            'durasiSlide' => max(5, (int) $pengaturan['durasi_slide']),
            'muatUlangJam' => max(1, (int) $pengaturan['muat_ulang_jam']),
            'latar' => array_values(array_filter(array_map(media_url(...), (array) $pengaturan['latar']))),
            'gantiLatar' => max(10, (int) $pengaturan['ganti_latar']),
            'gelapLatar' => min(90, max(0, (int) $pengaturan['gelap_latar'])),
            'buramLatar' => min(20, max(0, (int) $pengaturan['buram_latar'])),
            'locale' => app()->getLocale() === 'en' ? 'en-GB' : 'id-ID',
            'hari' => __('situs.jam.hari'),
            'bulanHijriah' => __('situs.jam.bulan_hijriah'),
            'akhiranHijriah' => __('situs.jam.akhiran_hijriah'),
            'jumat' => self::dataJumat($pengaturan),
            'ramadhan' => self::dataRamadhan($pengaturan),
            'redup' => self::dataRedup($pengaturan),
            'label' => [
                ...__('situs.jam.waktu'),
                'normal' => __('situs.jam.status.menuju'),
                'adzan' => __('situs.jam.status.adzan'),
                'iqamah' => __('situs.jam.status.iqamah'),
                'sholat' => __('situs.jam.status.sholat'),
                'jumat_tiba' => __('situs.jam.jumat.tiba'),
                'khutbah' => __('situs.jam.jumat.khutbah'),
                'jumat_judul' => __('situs.jam.jumat.judul'),
                'jam_label' => __('situs.jam.satuan_jam'),
                'menit_label' => __('situs.jam.satuan_menit'),
                'detik_label' => __('situs.jam.satuan_detik'),
                'khatib' => __('situs.jam.jumat.khatib'),
                'imam' => __('situs.jam.jumat.imam'),
                'muadzin' => __('situs.jam.jumat.muadzin'),
                'tema' => __('situs.jam.jumat.tema'),
                'ramadhan' => __('situs.jam.ramadhan.judul'),
                'berbuka' => __('situs.jam.ramadhan.berbuka'),
                'tarawih' => __('situs.jam.ramadhan.tarawih'),
                'tanggal' => __('situs.jam.ramadhan.tanggal'),
            ],
        ];
    }
}
