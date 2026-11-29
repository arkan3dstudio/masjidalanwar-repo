<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\JadwalSholat;
use Illuminate\Database\Seeder;

/**
 * Pengaturan awal Jam Digital: jadwal sholat Kota Medan (Kemenag) + contoh teks.
 * Tidak menimpa pengaturan yang sudah diisi admin.
 */
class JamDigitalSeeder extends Seeder
{
    public function run(): void
    {
        if (filled(Setting::ambil(JadwalSholat::KUNCI)['jadwal_teks'] ?? null)) {
            $this->command?->info('Jam Digital sudah berisi jadwal — dilewati.');

            return;
        }

        Setting::simpan(JadwalSholat::KUNCI, [
            ...JadwalSholat::bawaan(),
            'jadwal_teks' => (string) file_get_contents(__DIR__.'/jadwal-sholat/wtimes-id.medan.js'),
            'teks_berjalan' => [
                ['teks' => ['id' => 'Mohon nonaktifkan atau senyapkan telepon genggam selama berada di dalam masjid.', 'en' => 'Please switch off or silence your phone inside the mosque.']],
                ['teks' => ['id' => 'Luruskan dan rapatkan shaf, karena lurusnya shaf termasuk kesempurnaan sholat.', 'en' => 'Straighten and close the rows; straight rows are part of a complete prayer.']],
                ['teks' => ['id' => 'Salurkan infak dan sedekah Anda melalui kotak amal atau QRIS masjid.', 'en' => 'Give your charity through the mosque donation box or QRIS.']],
            ],
            'pesan' => [
                [
                    'judul' => ['id' => 'QS. Al-Baqarah: 45', 'en' => 'Al-Baqarah 2:45'],
                    'isi' => ['id' => 'Dan mohonlah pertolongan (kepada Allah) dengan sabar dan sholat.', 'en' => 'And seek help through patience and prayer.'],
                ],
                [
                    'judul' => ['id' => 'Adab di masjid', 'en' => 'Mosque etiquette'],
                    'isi' => ['id' => 'Sholat tahiyatul masjid dua rakaat sebelum duduk.', 'en' => 'Pray two rak‘ahs of greeting before sitting down.'],
                ],
            ],
        ]);
    }
}
