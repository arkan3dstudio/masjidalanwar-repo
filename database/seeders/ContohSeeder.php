<?php

namespace Database\Seeders;

use App\Enums\Kategori;
use App\Enums\StatusKonten;
use App\Models\Informasi;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data contoh (fiktif) + gambar placeholder agar tampilan situs langsung terlihat.
 * Aman diulang: konten hanya dibuat bila tabel informasi masih kosong.
 * Ganti semua isi contoh dengan data asli lewat /admin.
 */
class ContohSeeder extends Seeder
{
    public function run(): void
    {
        $this->salinGambarContoh();

        Setting::simpan('pengaturan', [
            'nama_masjid' => 'Masjid Al-Anwar',
            'tagline' => ['id' => 'Makmur, Ramah, dan Bermanfaat bagi Umat', 'en' => 'Thriving, Welcoming, and Beneficial for the Community'],
            'deskripsi' => [
                'id' => '[Contoh] Masjid Al-Anwar adalah pusat ibadah, pendidikan, dan kegiatan sosial bagi jamaah dan masyarakat sekitar.',
                'en' => '[Sample] Masjid Al-Anwar is a centre for worship, education, and social activities for its congregation and the surrounding community.',
            ],
            'logo' => $this->ada('situs/logo.png'),
            'hero_slides' => collect([1, 2, 3])
                ->filter(fn (int $i): bool => $this->ada("hero/hero-{$i}.jpg") !== null)
                ->map(fn (int $i): array => [
                    'gambar' => "hero/hero-{$i}.jpg",
                    'judul' => $i === 1 ? ['id' => 'Selamat Datang di Masjid Al-Anwar', 'en' => 'Welcome to Masjid Al-Anwar'] : [],
                    'subjudul' => [],
                ])->values()->all(),
            'jumlah_per_bagian' => 4,
            'kontak' => [
                'alamat' => "[Contoh] Jl. Contoh No. 1\nKota Contoh, Indonesia",
                'telepon' => '+62 000 0000 0000',
                'email' => 'info@contoh.test',
            ],
            'sosial' => [
                ['platform' => 'instagram', 'url' => 'https://instagram.com/'],
                ['platform' => 'youtube', 'url' => 'https://youtube.com/'],
            ],
            'banner_default' => $this->ada('banner/banner.jpg'),
            'banner_kategori' => $this->ada('banner/banner-agenda.jpg')
                ? [['kategori' => 'agenda', 'gambar' => 'banner/banner-agenda.jpg']]
                : [],
        ]);

        Setting::simpan('profil', [
            'gambar_sejarah' => $this->ada('profil/sejarah.jpg'),
            'sejarah' => [
                'id' => '<p>[Contoh] Tuliskan sejarah berdirinya Masjid Al-Anwar di sini: tahun pendirian, tokoh pendiri, dan perkembangan masjid dari waktu ke waktu.</p><p>Bagian ini dapat diedit di Admin → Profil Masjid → Sejarah.</p>',
            ],
            'visi' => [
                'id' => '[Contoh] Menjadi masjid yang makmur sebagai pusat ibadah, ilmu, dan pemberdayaan umat.',
                'en' => '[Sample] To be a thriving mosque as a centre of worship, knowledge, and community empowerment.',
            ],
            'misi' => array_map(fn (string $butir): array => ['butir' => ['id' => $butir]], [
                'Menyelenggarakan ibadah berjamaah yang tertib dan nyaman.',
                'Mengadakan kajian dan pendidikan Islam untuk semua usia.',
                'Mengelola zakat, infak, dan sedekah secara amanah dan transparan.',
                'Menggerakkan kegiatan sosial yang bermanfaat bagi masyarakat.',
            ]),
            'periode' => '2026–2030',
            'kepengurusan' => collect([
                ['Pembina', 'Ketua Pembina', 'Nama Pembina'],
                ['Pengurus Harian', 'Ketua', 'Nama Ketua'],
                ['Pengurus Harian', 'Sekretaris', 'Nama Sekretaris'],
                ['Pengurus Harian', 'Bendahara', 'Nama Bendahara'],
                ['Bidang Dakwah', 'Koordinator', 'Nama Koordinator'],
            ])->map(fn (array $p, int $i): array => [
                'kelompok' => ['id' => $p[0]],
                'jabatan' => ['id' => $p[1]],
                'nama' => $p[2],
                'foto' => $this->ada('pengurus/pengurus-'.($i + 1).'.jpg'),
            ])->all(),
        ]);

        Setting::simpan('donasi', [
            'judul' => ['id' => 'Infak & Sedekah', 'en' => 'Infaq & Charity'],
            'deskripsi' => ['id' => 'Dukung kegiatan dan operasional Masjid Al-Anwar. Semoga menjadi amal jariyah.'],
            'qris' => $this->ada('donasi/qris.png'),
            'rekening' => [['bank' => 'Bank Contoh', 'nomor' => '000-000-0000', 'atas_nama' => 'Masjid Al-Anwar (contoh)']],
            'catatan' => ['id' => '[Contoh] Ganti dengan rekening resmi masjid sebelum situs dipublikasikan.'],
        ]);

        if (Informasi::query()->exists()) {
            $this->command?->info('Tabel informasi sudah berisi data — konten contoh dilewati.');

            return;
        }

        foreach ($this->kontenContoh() as $c) {
            $slug = Str::slug($c['judul']);
            Informasi::query()->create([
                'judul' => ['id' => $c['judul']],
                'slug' => $slug,
                'kategori' => $c['kategori'],
                'ringkasan' => ['id' => $c['ringkasan']],
                'isi' => ['id' => "<p>[Contoh] {$c['ringkasan']}</p><p>Konten ini adalah data contoh. Silakan ubah atau hapus melalui halaman admin.</p>"],
                'tanggal' => $c['tanggal'],
                'agenda_mulai' => $c['mulai'] ?? null,
                'agenda_selesai' => $c['selesai'] ?? null,
                'agenda_tempat' => isset($c['tempat']) ? ['id' => $c['tempat']] : null,
                'gambar' => $this->ada("konten/{$slug}.jpg"),
                'status' => StatusKonten::Published,
            ]);
        }

        $this->command?->info(count($this->kontenContoh()).' konten contoh dibuat.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function kontenContoh(): array
    {
        $hari = fn (int $tambah, int $jam = 9) => now()->addDays($tambah)->setTime($jam, 0);

        return [
            ['judul' => 'Kajian Rutin Ahad Pagi', 'kategori' => Kategori::Agenda, 'ringkasan' => 'Kajian tafsir bersama ustadz tamu. Terbuka untuk umum.', 'tanggal' => $hari(3), 'mulai' => $hari(3, 6), 'selesai' => $hari(3, 8), 'tempat' => 'Ruang Utama Masjid'],
            ['judul' => 'Pelatihan Pengurusan Jenazah', 'kategori' => Kategori::Agenda, 'ringkasan' => 'Pelatihan praktis tata cara memandikan, mengafani, dan menshalatkan jenazah.', 'tanggal' => $hari(8), 'mulai' => $hari(8, 9), 'selesai' => $hari(8, 12), 'tempat' => 'Aula Serbaguna'],
            ['judul' => 'Santunan Anak Yatim', 'kategori' => Kategori::Agenda, 'ringkasan' => 'Kegiatan santunan dan buka bersama anak yatim lingkungan sekitar.', 'tanggal' => $hari(15), 'mulai' => $hari(15, 16), 'tempat' => 'Halaman Masjid'],
            ['judul' => 'Renovasi Tempat Wudhu Selesai', 'kategori' => Kategori::Berita, 'ringkasan' => 'Alhamdulillah, renovasi tempat wudhu putra dan putri telah rampung dan dapat digunakan jamaah.', 'tanggal' => $hari(-2)],
            ['judul' => 'Penyaluran Zakat Fitrah Tahun Ini', 'kategori' => Kategori::Berita, 'ringkasan' => 'Panitia telah menyalurkan zakat fitrah kepada para mustahik di wilayah sekitar masjid.', 'tanggal' => $hari(-10)],
            ['judul' => 'Kerja Bakti Bersama Warga', 'kategori' => Kategori::Berita, 'ringkasan' => 'Jamaah dan warga bergotong royong membersihkan lingkungan masjid.', 'tanggal' => $hari(-20)],
            ['judul' => 'Keutamaan Shalat Berjamaah', 'kategori' => Kategori::Artikel, 'ringkasan' => 'Tulisan singkat tentang keutamaan dan adab shalat berjamaah di masjid.', 'tanggal' => $hari(-5)],
            ['judul' => 'Adab Menuntut Ilmu', 'kategori' => Kategori::Kajian, 'ringkasan' => 'Ringkasan kajian tentang adab dan keutamaan menuntut ilmu.', 'tanggal' => $hari(-7)],
            ['judul' => 'Jadwal Imam dan Khatib Bulan Ini', 'kategori' => Kategori::Pengumuman, 'ringkasan' => 'Daftar imam dan khatib shalat Jumat untuk bulan ini.', 'tanggal' => $hari(-1)],
            ['judul' => 'Buletin Jumat Edisi Ini', 'kategori' => Kategori::Buletin, 'ringkasan' => 'Buletin mingguan berisi tausiyah singkat dan info kegiatan.', 'tanggal' => $hari(-3)],
            ['judul' => 'Shalat Berjamaah', 'kategori' => Kategori::Layanan, 'ringkasan' => 'Shalat lima waktu berjamaah setiap hari.', 'tanggal' => $hari(-30)],
            ['judul' => "Taman Pendidikan Al-Qur'an", 'kategori' => Kategori::Layanan, 'ringkasan' => 'Kelas mengaji untuk anak-anak setiap sore.', 'tanggal' => $hari(-30)],
            ['judul' => 'Layanan Zakat, Infak & Sedekah', 'kategori' => Kategori::Layanan, 'ringkasan' => 'Penerimaan dan penyaluran ZIS secara amanah.', 'tanggal' => $hari(-30)],
            ['judul' => 'Akad Nikah', 'kategori' => Kategori::Layanan, 'ringkasan' => 'Fasilitas ruang akad nikah bagi jamaah.', 'tanggal' => $hari(-30)],
        ];
    }

    /**
     * Salin gambar placeholder dari database/seeders/gambar-contoh ke public/uploads.
     */
    private function salinGambarContoh(): void
    {
        $sumber = database_path('seeders/gambar-contoh');
        if (! File::isDirectory($sumber)) {
            return;
        }

        $tujuan = [
            'logo.png' => 'situs/logo.png',
            'banner.jpg' => 'banner/banner.jpg',
            'banner-agenda.jpg' => 'banner/banner-agenda.jpg',
            'sejarah.jpg' => 'profil/sejarah.jpg',
            'qris.png' => 'donasi/qris.png',
        ];
        foreach ([1, 2, 3, 4, 5, 6] as $i) {
            $tujuan["hero-{$i}.jpg"] = "hero/hero-{$i}.jpg";
            $tujuan["pengurus-{$i}.jpg"] = "pengurus/pengurus-{$i}.jpg";
        }
        foreach (File::files("{$sumber}/konten") as $file) {
            $tujuan['konten/'.$file->getFilename()] = 'konten/'.$file->getFilename();
        }

        $disk = Storage::disk('uploads');
        foreach ($tujuan as $dari => $ke) {
            if (File::exists("{$sumber}/{$dari}") && ! $disk->exists($ke)) {
                $disk->put($ke, File::get("{$sumber}/{$dari}"));
            }
        }
    }

    /**
     * Kembalikan path bila file ada di disk uploads, selain itu null.
     */
    private function ada(string $path): ?string
    {
        return Storage::disk('uploads')->exists($path) ? $path : null;
    }
}
