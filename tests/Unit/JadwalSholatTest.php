<?php

namespace Tests\Unit;

use App\Support\JadwalSholat;
use PHPUnit\Framework\TestCase;

class JadwalSholatTest extends TestCase
{
    private const CONTOH = <<<'JS'
        // ------------ TAWKIT.NET - ID|Indonesia - MEDAN
        // ------------ https://tools.tawkit.net/wtimes/
        // ------------ METHOD : INDONESIA (Fajr 20, Isha 18) | ASR_TYPE : Standard
        var JS_TIMES =
        [
        "-------------- (1) ----------------------------",
        "01-02~~~~~05:10|06:28|12:33|15:56|18:29|19:41",
        "01-01~~~~~05:09|06:28|12:32|15:55|18:29|19:41",
        "-------------- (2) ----------------------------",
        "02-29~~~~~5:20|06:33|12:41|15:56|18:42|19:48",
        "02-30~~~~~05:20|06:33|12:41|15:56|18:42|19:48",
        "03-01~~~~~05:20|06:33|25:41|15:56|18:42|19:48",
        "03-02~~~~~05:20|06:33",
        ];
        JS;

    public function test_it_parses_valid_rows_sorted_by_date(): void
    {
        $jadwal = JadwalSholat::urai(self::CONTOH);

        $this->assertSame(['01-01', '01-02', '02-29'], array_keys($jadwal));
        $this->assertSame([
            'subuh' => '05:09',
            'terbit' => '06:28',
            'dzuhur' => '12:32',
            'ashar' => '15:55',
            'maghrib' => '18:29',
            'isya' => '19:41',
        ], $jadwal['01-01']);
    }

    public function test_it_pads_single_digit_hours(): void
    {
        $this->assertSame('05:20', JadwalSholat::urai(self::CONTOH)['02-29']['subuh']);
    }

    public function test_it_skips_invalid_dates_times_and_incomplete_rows(): void
    {
        $jadwal = JadwalSholat::urai(self::CONTOH);

        $this->assertArrayNotHasKey('02-30', $jadwal);
        $this->assertArrayNotHasKey('03-01', $jadwal);
        $this->assertArrayNotHasKey('03-02', $jadwal);
    }

    public function test_empty_text_gives_empty_schedule(): void
    {
        $this->assertSame([], JadwalSholat::urai(''));
    }

    public function test_it_reads_header_notes_without_urls(): void
    {
        $this->assertSame([
            'TAWKIT.NET - ID|Indonesia - MEDAN',
            'METHOD : INDONESIA (Fajr 20, Isha 18) | ASR_TYPE : Standard',
        ], JadwalSholat::keterangan(self::CONTOH));
    }
}
