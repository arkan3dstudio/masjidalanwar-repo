# Konteks Proyek — Website Masjid Al-Anwar (Laravel)

> Catatan serah terima dari sesi sebelumnya (folder lama `masjidalanwar-web`, versi Next.js).
> Dibaca otomatis lewat `CLAUDE.md`. Perbarui bagian **Status** setiap ada kemajuan.

## Tentang pemilik proyek

- Pengembang IoT/maker (Arduino, MQTT, BLE, Flutter). **Sudah biasa memakai PHP**; kurang paham TypeScript/TSX → karena itu proyek ditulis ulang ke Laravel.
- Windows 11 Home, VS Code + PowerShell. Ubuntu 26.04 di WSL2 (disk di `D:\WSL\UbuntuSaya`, user Linux `arkan`).
- Drive C sempit (± 12 GB kosong) → data/alat besar taruh di drive D atau di dalam WSL.
- Jawab dalam **Bahasa Indonesia**, singkat, bertahap; jelaskan *kenapa*, beri satu langkah perbaikan per waktu.
- Jangan minta/menampilkan isi `.env`, password, token. Peringatkan sebelum perintah yang menghapus data.

## Stack

Laravel **13** · Filament **5** (admin di `/admin`) · PHP 8.4 · Blade + Tailwind CSS 4 + Alpine.js (Vite) · SQLite untuk lokal, PostgreSQL untuk VPS · Laravel Boost terpasang (MCP + skills di `.claude/`).

Desain orisinal: hijau zamrud `#0d7a59` + emas `#c9a24a`, font Inter, ornamen `.pattern-islamic`. Acuan desain = proyek lama `../masjidalanwar-web` (bisa dilihat tanpa DB: `npm run dev:preview` di folder itu → http://localhost:3000/id).

## Arsitektur & keputusan penting

- **Satu tabel `informasi`** untuk semua konten, kolom `kategori` (enum `App\Enums\Kategori`: berita, agenda, artikel, kajian, pengumuman, buletin, video, layanan), `status` (enum `StatusKonten`: draft/published). Hanya `published` yang tampil (scope `terbit()`).
- **Dua bahasa disimpan sebagai JSON** `{"id": "...", "en": "..."}` (judul, ringkasan, isi, agenda_tempat, tag.nama, dan isian di settings). Baca dengan helper global `tr($nilai)` di `app/helpers.php` (fallback ke `id`). Form admin memakai `App\Filament\Support\Kolom::duaBahasa()` (tab Indonesia/English).
- **Data satu-halaman** (pengaturan, profil, donasi) di tabel `settings` (key + JSON), model `Setting::ambil()/simpan()`. Halaman admin turunan `App\Filament\Pages\HalamanPengaturan`.
- **Upload** ke disk `uploads` = `public/uploads` (URL `/uploads/...`), **tanpa** `storage:link` (symlink bermasalah di Windows). Helper `media_url($path)`. Folder ini di-.gitignore; di Docker harus jadi volume.
- **Rute publik** berawalan bahasa: `/{lang}/...` (`id`/`en`), `/` → redirect `/id`. Middleware `SetBahasa` mengatur locale, `URL::defaults(['lang'])`, lalu `forgetParameter('lang')` (wajib, agar parameter controller tidak tergeser).
- **Peran**: akun pertama otomatis `admin` (hook di `User`). Admin: semua. Editor: konten, tag, profil masjid. Pengaturan Situs, Donasi, dan Akun Pengurus hanya admin.
- Rich text di-render lewat `RichContentRenderer` (menyaring XSS) di komponen `<x-isi-kaya>`.
- Alpine `:class`: pakai **sintaks objek** bila elemen juga punya class statis (sintaks string tidak menghapus class statis).
- `DatabaseSeeder` sengaja **tanpa** `WithoutModelEvents` (slug otomatis dibuat di event `saving`).

## Peta file utama

- Admin: `app/Filament/Resources/{Informasis,Tags,Users}`, `app/Filament/Pages/*`, `app/Providers/Filament/AdminPanelProvider.php`
- Publik: `routes/web.php`, `app/Http/Controllers/*`, `app/Support/Situs.php`, `resources/views/{beranda,donasi,informasi/*,profil/*}.blade.php`, komponen di `resources/views/components/*`
- Teks UI: `lang/{id,en}/situs.php` · CSS/JS: `resources/css/app.css`, `resources/js/app.js`
- Data contoh: `database/seeders/ContohSeeder.php` + gambar di `database/seeders/gambar-contoh/`

## Status (terakhir diperbarui 2026-11-29)

Selesai & terverifikasi: scaffold, migrasi (8 tabel) jalan, 16 rute admin terdaftar, `npm run build` sukses.

**Docker dev stack (2026-11-29):** proyek kini dijalankan lewat stack Docker reusable `a3ds-laravel-stack` di Ubuntu WSL (`/home/arkan/projects/a3ds-laravel-stack`, salinan proyek di `src/masjidalanwar-laravel`, buka http://localhost:8080/id). Stack = Nginx + PHP-FPM 8.4 + **MySQL 8.4** + Vite; Redis/phpMyAdmin/Mailpit/queue/scheduler opsional. Terverifikasi di sana: migrasi + `ContohSeeder` di MySQL, semua halaman publik 200, `/admin/login` 200, upload `/uploads/...` tampil. Dokumentasi & laporan uji ada di folder `docs/` stack tersebut. Catatan: folder Windows ini **bukan** salinan yang dipakai stack; sinkronkan perubahan (sebaiknya lewat Git).

**Docker di dalam proyek (2026-11-29):** arsitektur yang sama kini ada di proyek ini sendiri: folder `docker/` (compose dasar/dev/prod, Dockerfile, nginx, mysql, scripts) + `Makefile` + `.dockerignore` di root. Kode = folder induk; env Docker di `docker/.env`, secret di `docker/secrets/` (keduanya tidak di-commit); `make setup` mengarahkan `.env` Laravel ke MySQL (cadangan `.env.docker-backup`). Salinan yang dijalankan: `~/projects/masjidalanwar-laravel` di Ubuntu WSL (project Compose `masjidalanwar`, DB `masjidalanwar`, user `masjid`). Terverifikasi: lint 16 PASS, setup, start ± 28 s, healthcheck semua PASS, migrasi + seed 14 konten, halaman publik/admin/upload 200, profile redis/pma/mail/queue/scheduler, backup, mode prod terisolasi (port 8090), audit keamanan tanpa issue. Panduan: `docker/README.md`. Salinan di stack a3ds (`src/masjidalanwar-laravel`) kini tidak diperlukan lagi.

**Jam Digital (2026-11-29):** fitur baru hasil analisis REA tawkit.net (blueprint di `../tawkit-net_web_reconstruction/blueprints/tawkit-net_20261129/`). Admin: Konten → Jam Digital (`app/Filament/Pages/JamDigital.php`, settings `jam_digital`). Jadwal = teks tahunan format `JS_TIMES` (`MM-DD~~~~~Subuh|Terbit|Dzuhur|Ashar|Maghrib|Isya`) yang ditempel admin, **tanpa API/perhitungan**; bawaan: `database/seeders/jadwal-sholat/wtimes-id.medan.js` lewat `JamDigitalSeeder`. Logika: `app/Support/JadwalSholat.php`; layar TV `/{lang}/jam-digital` (`JamDigitalController`, `resources/views/jam-digital.blade.php`); widget beranda `<x-jam-sholat>`; JS `resources/js/jam-digital.js` (fase normal→adzan→iqamah→sholat, iqamah = menit setelah adzan, Hijriah via Intl umalqura + koreksi, slide pesan + konten, teks berjalan, beep Web Audio (tab Suara: volume, beep panjang N detik saat adzan & iqamah, tik hitung mundur N detik terakhir; hanya layar TV), muat ulang berkala). Uji tampilan: `?uji=2026-11-29T15:41:00`. Test: `tests/Unit/JadwalSholatTest.php`, `tests/Feature/JamDigitalTest.php` (13 lulus). Jadwal perlu diganti tiap tahun (tanggal tanpa tahun). Tambahan: tab **Latar** (upload hingga 50 gambar ke `public/uploads/jam-digital`, berganti otomatis, browser hanya memuat gambar aktif + berikutnya, lapisan gelap 0–75%) dan pilihan **kategori slide** (bawaan: pengumuman, agenda, kajian, berita; kajian/agenda menampilkan tanggal · jam · tempat dari `agenda_mulai`/`agenda_tempat`). Test Jam Digital: 16 lulus.

**Saklar tampil (2026-11-29):** (1) per konten: kolom `informasi.tampil_beranda` (default true, scope `diBeranda()`), Toggle di form + ToggleColumn/filter di tabel; (2) per kategori: `pengaturan.kategori_aktif` (Pengaturan Situs → Kategori) — kategori mati hilang dari menu, footer, beranda, sitemap, slide Jam Digital, halamannya 404 (`Situs::kategoriAktif()/kategoriTampil()`); (3) per bagian beranda: `pengaturan.bagian_beranda` (jadwal_sholat, tentang, agenda, berita, video, layanan; `Situs::bagianBerandaTampil()`). Kunci belum ada = semua tampil; `PengaturanSitus::mount()` mengisi default agar simpan form tidak mematikan semuanya. Saklar widget jadwal sholat pindah dari Jam Digital ke sini. (4) per halaman tetap: `pengaturan.halaman_aktif` (profil, kepengurusan, donasi, jam_digital; `Situs::halamanTampil()`), tab "Kategori & Halaman". Nama hari Jam Digital dari `lang/*/situs.php` → `jam.hari` (Ahad, bukan Minggu). **Beranda**: semua kategori tampil sebagai bagian berformat poster utuh (`<x-kartu.poster>`, CSS columns) hanya bila dicentang di `bagian_beranda` dan kategorinya aktif; urutan = `Situs::BAGIAN_BERANDA`; jumlah per bagian `pengaturan.jumlah_per_bagian` (default 4, menggantikan `layanan_unggulan`); judul bagian di `situs.home.seksi.*`. Hero: `pengaturan.salam` & `judul_sambutan` (dua bahasa). Kajian: `tanggal` boleh kosong (kolom nullable, scope `urutTerbaru()` = COALESCE(tanggal, created_at)), Kajian juga punya waktu & tempat opsional (`keteranganWaktu()`), plus kolom `waktu_rutin` (JSON dua bahasa, mis. "Setiap Ahad, ba'da Subuh") untuk kajian pekanan; memilih kategori Kajian di form mengosongkan tanggal otomatis (form lama mengisi tanggal hari ini → 3 kajian lama ID 15–17 bertanggal 29-11-2026, pemilik akan mengosongkan sendiri). Test: `tests/Feature/SaklarTampilTest.php`.

**Jam Digital — Sholat Jumat (2026-11-30):** tab "Sholat Jumat" di admin Jam Digital (kunci `jumat_*` di settings `jam_digital`: aktif, tanpa_iqamah, durasi_penanda 3, durasi_khutbah 45, pesan_khutbah dua bahasa, petugas bawaan, `jumat_jadwal` per tanggal Jumat dengan validasi hari Jumat). JS: fase `jumat_tiba` (alarm 3× + layar petugas) → `khutbah` (layar redup + pesan) → normal; kartu petugas jadi slide pertama di hari Jumat (`slidesTampil`). Lain-lain di layar TV: konten bergambar tampil poster saja; area slide tinggi tetap (crossfade, tanpa geser); iqamah = timer raksasa saja; nama bulan Hijriah dari `jam.bulan_hijriah` (tanggal Hijriah berganti saat **Maghrib**, bukan tengah malam — `tanggalHijriah` di jam-digital.js); tombol Layar penuh (F) + kursor sembunyi; pengaman screen saver (Wake Lock + video MP4 senyap ±3 KB di `resources/js/video-jaga-layar.js`, cadangan video kanvas; belum terbukti di LG webOS); logo dalam lingkaran putih ber-padding.

**Uji staging Docker Ubuntu (2026-11-30):** kode laptop disinkron ke `~/projects/masjidalanwar-laravel` (tar, tanpa vendor/node_modules/.env/secrets), Docker dinaikkan ke **PHP 8.5** (template `docker/.env*.example`, Dockerfile, compose), 3 migrasi baru jalan di MySQL, data laptop (users, informasi, tags, settings + `public/uploads`) disalin ke MySQL uji (backup DB uji sebelumnya di `docker/backups/`). Hasil: healthcheck semua PASS, test di container 36/37 (hanya ExampleTest lama), halaman 200 (`/id/profil` 404 karena halaman Profil dimatikan di pengaturan), tampilan TV & beranda identik dengan laptop; mode prod 8.5 (port 8090) build 35 dtk, halaman 200, aset & cache OK, root FS read-only, tanpa paket dev. **Bug Docker diperbaiki:** `ENV APP_ENV=local` di stage dev Dockerfile mengalahkan `APP_ENV=testing` phpunit → `fillForm()` Filament gagal di container; baris dihapus. Image lama `masjidalanwar/php:8.4-*` (±650 MB) masih ada di WSL.

**Jam Digital offline / PWA (2026-11-30):** service worker `public/sw-jam.js` (scope `/`, hanya menangani `/{lang}/jam-digital` jaringan-dulu + cadangan cache, `/build/assets/*` cache-dulu, `/uploads/*` & `/favicon*` cache-sambil-perbarui), manifest `public/manifest-jam.webmanifest` + ikon `icon-jam-192/512.png`. Halaman mengirim daftar aset (`asetOffline` dari controller + CSS/JS build) & URL halaman ke SW agar kunjungan pertama ikut tersimpan. Sinkron: endpoint `GET /{lang}/jam-digital/versi` (`JamDigitalController::versi`, md5 isi layar + mtime manifest build) dicek 5 dtk setelah buka lalu tiap 5 menit; versi beda → reload (hanya fase normal). Penanda "Offline". Nginx: tipe `application/manifest+json` & `no-cache` untuk manifest/SW. Syarat: HTTPS atau localhost. Terverifikasi: server Docker dimatikan → layar tetap tampil lengkap dari cache. **Herd diblokir Smart App Control sejak 2026-11-30 05:42** (php.exe Herd tak bertanda tangan, kode 0xC0E90002) → uji/test dijalankan di Docker Ubuntu (`http://localhost:8080`); Vite dev di Docker sementara dimatikan (aset di-build) karena relay port 5173 WSL rusak sampai `wsl --shutdown`.

**Kesiapan deploy (2026-11-30):** tiga perbaikan wajib-VPS: (1) `bootstrap/app.php` → `trustProxies(at: '*')` (HTTPS lewat Nginx host + certbot → URL https, tanpa mixed content, SW bisa terpasang); (2) Dockerfile prod menjalankan `php artisan filament:assets` (aset admin di-.gitignore & build pakai `--no-scripts`); (3) `docker/scripts/setup.sh` mode prod membuat `docker/secrets/app.env` otomatis (APP_KEY baru, DEBUG off, DB dari secret, `APP_URL` dari `docker/.env`, cookie secure bila https) sebelum `compose config`. Terverifikasi lewat simulasi `git clone` bersih di WSL (246 file, tanpa vendor/.env/secrets/uploads) → build prod 38 dtk, halaman/admin/aset Filament/SW 200, URL https di belakang proxy. Proyek **belum** repo Git (perlu `git init` + push ke repo privat). Spesifikasi VPS minimal: 1 vCPU, 2 GB RAM (+swap 2 GB), 25 GB SSD, Ubuntu 24.04 LTS.

**Kompatibilitas Smart TV & Font/Warna Jam Digital (2026-11-30):** browser LG webOS 6–23 (Chromium 79–94) membuang `@layer`/`oklch`/`:where` Tailwind 4 → halaman tampil polos. Perbaikan di `vite.config.js`: `postcss-preset-env` (devDependency, target chrome ≥ 79) + plugin kecil `bukaWhere` (membuka `:where()`); hasil CSS tanpa `@layer`/`oklch`/`:where`, tampilan desktop identik. Jam Digital → tab **Font & warna**: `font_teks`, `font_jam` (9 font OFL, file woff2 di `public/fonts/jam`, di-cache SW), `tema_warna` (7 preset + kustom `warna_utama`/`warna_aksen`), logika `app/Support/TampilanJam.php` (menimpa `--color-brand-800/900`, `--color-gold-300/500` di `<style>` halaman; elemen angka pakai kelas `font-jam`). Gembok silang merah di TV = sertifikat ECDSA Let's Encrypt; disarankan certbot `--key-type rsa`.

**Aplikasi Android TV (2026-12-01):** proyek Flutter terpisah `../masjidalanwar_jamtv` (APK `rilis/JamMasjidAlAnwar-TV-v1.0.0.apk`, panduan di README-nya) — WebView layar penuh ke `/id/jam-digital`, `FLAG_KEEP_SCREEN_ON`, auto-start (BootReceiver, opsi launcher HOME), sinkron otomatis memanggil `window.jamDigitalSinkron()`, watchdog, menu remote. Sisi web: `diAplikasi` (User-Agent `AlAnwarJamTV`) → tanpa tombol Layar penuh & video pengaman. `vite.config.js` kini juga `build.target` chrome79 (JS Vite 8 sebelumnya memakai `||=`/`??=` yang gagal di WebView/Chromium < 85).

**Temuan dari pengujian:** `tests/Feature/ExampleTest` gagal (mengharapkan 200 dari `/`, padahal `/` redirect ke `/id`); `public/robots.txt` statis menutupi route `robots`.

**Belum terverifikasi**: login admin di browser & akses peran.

**Belum dikerjakan**: feature test halaman publik & akses peran; deploy VPS (konfigurasi prod stack sudah diuji lokal, memakai MySQL — rencana awal PostgreSQL perlu diputuskan ulang).

## Alur kerja (keputusan pemilik, 2026-11-29)

**Lokal Windows (Herd) → Ubuntu WSL (percobaan server, stack Docker) → VPS.** Edit & debug dilakukan di folder Windows ini.

- **Laravel Herd 2.2.0** (PHP 8.5.13, Composer 2.11) — lolos Smart App Control. Situs: **https://masjidalanwar-laravel.test/id** (admin `/admin`), SQLite `database/database.sqlite`, data contoh sudah di-seed (14 konten, gambar di `public/uploads`).
- PATH user kini memakai `~\.config\herd\bin`; `D:\tools\php84` & `D:\tools\composer` dikeluarkan dari PATH (diblokir SAC, event CI 3077). Cadangan PATH lama: `D:\tools\path-user-backup-20261129.txt`.
- File hosts: baris `127.0.0.1 masjidalanwar-laravel.test # Herd` (cadangan `hosts.bak-masjid-20261129`).
- Catatan: VPS/Docker memakai PHP 8.4, Herd 8.5 — sebaiknya pilih PHP 8.4 untuk situs ini di Herd agar identik.
- Untuk edit CSS/JS dengan hot reload: `npm run dev` (Node Windows tidak terblokir). Tanpa itu, halaman memakai `public/build` hasil `npm run build`.
- Jangan matikan Smart App Control (tidak bisa dinyalakan lagi).
