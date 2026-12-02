/**
 * Jam Digital masjid (layar TV dan widget beranda).
 *
 * Semua data (jadwal tahunan, iqamah, teks) disisipkan server ke halaman: tidak ada API,
 * sehingga jam tetap berjalan meski internet putus. Jam memakai waktu perangkat,
 * jadi pastikan jam & zona waktu TV/komputer sudah benar (WIB untuk Medan).
 *
 * Alur fase setiap waktu sholat:
 *   normal ──(jam = waktu sholat)──▶ adzan ──▶ iqamah (hitung mundur) ──▶ sholat (layar redup) ──▶ normal
 * Iqamah dihitung dalam menit setelah waktu adzan.
 *
 * Uji tampilan tanpa menunggu: tambahkan ?uji=2026-11-29T15:39:50 pada URL (jam digeser ke waktu itu).
 */

const URUTAN = ['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'];
const SHOLAT = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

const dua = (n) => String(n).padStart(2, '0');
const kunciTanggal = (d) => `${dua(d.getMonth() + 1)}-${dua(d.getDate())}`;

/** "05:09" pada tanggal d → Date lokal. */
function keDate(d, jam) {
    const [h, m] = jam.split(':').map(Number);
    return new Date(d.getFullYear(), d.getMonth(), d.getDate(), h, m, 0, 0);
}

/** Selisih ms → "HH:MM:SS" atau "MM:SS". */
function formatSisa(ms) {
    const total = Math.max(0, Math.ceil(ms / 1000));
    const jam = Math.floor(total / 3600);
    const menit = Math.floor((total % 3600) / 60);
    const detik = total % 60;
    return jam > 0 ? `${jam}:${dua(menit)}:${dua(detik)}` : `${dua(menit)}:${dua(detik)}`;
}

import videoJagaLayar from './video-jaga-layar';

export default (konfigurasi) => ({
    ...konfigurasi,
    sekarang: new Date(),
    geser: 0,
    indeksSlide: 0,
    indeksLatar: 0,
    layarPenuh: false,
    online: navigator.onLine,
    kursorAktif: true,
    timerKursor: null,
    audio: null,
    perluKlikSuara: false,
    sudahBeep: {},
    faseSebelumnya: null,
    // Dibuka dari aplikasi Android TV "Jam Masjid Al-Anwar": layar sudah dijaga Android (selalu menyala,
    // layar penuh), jadi tombol Layar penuh & video pengaman screen saver tidak dipakai.
    diAplikasi: navigator.userAgent.includes('AlAnwarJamTV'),
    kompresor: null,
    dimuatPada: Date.now(),

    init() {
        const uji = new URLSearchParams(window.location.search).get('uji');
        if (uji && !Number.isNaN(Date.parse(uji))) {
            this.geser = Date.parse(uji) - Date.now();
        }

        this.detak();
        setInterval(() => this.detak(), 250);

        // slidesTampil bisa bertambah kartu petugas pada hari Jumat, jadi panjangnya dicek tiap putaran.
        setInterval(() => {
            const jumlah = this.slidesTampil.length;
            if (this.fase.nama === 'normal' && jumlah > 1) {
                this.indeksSlide = (this.indeksSlide + 1) % jumlah;
            } else if (this.indeksSlide >= jumlah) {
                this.indeksSlide = 0;
            }
        }, this.durasiSlide * 1000);

        if (this.latar.length > 1) {
            setInterval(() => {
                this.indeksLatar = (this.indeksLatar + 1) % this.latar.length;
            }, this.gantiLatar * 1000);
        }

        if (this.beep && this.modeLayar) {
            this.siapkanAudio();
        }

        // Hanya di halaman layar TV (bukan widget beranda), agar tombol F tidak mengganggu pengunjung.
        if (this.modeLayar) {
            if (!this.diAplikasi) {
                this.siapkanLayarPenuh();
                this.cegahScreenSaver();
            }
            this.siapkanOffline();
            // Dipanggil aplikasi Android TV saat sinkron otomatis / WiFi tersambung kembali.
            window.jamDigitalSinkron = () => this.cekSinkron();
        }
    },

    // --- Offline & sinkron otomatis -----------------------------------------------------------

    /**
     * Daftarkan service worker (cache halaman, aset, logo, latar, poster) lalu cek versi data
     * tiap 5 menit. Bila admin mengubah isi Jam Digital, versi berubah → layar memuat ulang
     * (hanya saat fase normal, bukan saat adzan/iqamah/sholat/khutbah).
     */
    siapkanOffline() {
        window.addEventListener('online', () => {
            this.online = true;
            this.cekSinkron();
        });
        window.addEventListener('offline', () => (this.online = false));

        if ('serviceWorker' in navigator && window.isSecureContext && this.urlServiceWorker) {
            navigator.serviceWorker.register(this.urlServiceWorker, { scope: '/' })
                .then(() => navigator.serviceWorker.ready)
                .then((reg) => {
                    // Kunjungan pertama dimuat sebelum service worker aktif, jadi halaman & CSS/JS-nya
                    // dikirim eksplisit agar ikut tersimpan (plus logo, latar, poster dari server).
                    const asetBuild = [...document.querySelectorAll('link[href*="/build/"], script[src*="/build/"]')]
                        .map((el) => el.href || el.src);
                    reg.active?.postMessage({
                        jenis: 'simpan-aset',
                        halaman: window.location.origin + window.location.pathname,
                        urls: [...(this.asetOffline ?? []), ...asetBuild],
                    });
                })
                .catch(() => {});
        }

        setTimeout(() => this.cekSinkron(), 5000); // cek pertama cepat → penanda offline langsung tampil
        setInterval(() => this.cekSinkron(), 5 * 60000);
    },

    async cekSinkron() {
        if (!this.urlVersi || this.geser !== 0) {
            return;
        }
        try {
            const res = await fetch(this.urlVersi, { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!res.ok) {
                return;
            }
            this.online = true;
            const { versi } = await res.json();
            if (versi && versi !== this.versi && this.fase.nama === 'normal') {
                window.location.reload();
            }
        } catch {
            this.online = false;
        }
    },

    // --- Cegah TV/komputer masuk screen saver atau mematikan layar ----------------------------

    /**
     * Tiga lapis: (1) Screen Wake Lock API (butuh HTTPS; diminta ulang saat halaman tampil lagi),
     * (2) video MP4 asli 2×2 px hitam (H.264 + audio senyap, ± 3 KB, disisipkan di JS) yang diputar berulang,
     * suaranya dinyalakan setelah tombol remote pertama —
     * Smart TV seperti LG webOS tidak menyalakan screen saver selama ada video berjalan,
     * (3) cadangan: video dari canvas bila MP4 gagal diputar. Semuanya tidak terlihat jamaah.
     * Bila TV memblokir autoplay, video mulai diputar saat tombol remote/klik pertama ditekan.
     */
    cegahScreenSaver() {
        const mintaWakeLock = async () => {
            try {
                if ('wakeLock' in navigator && document.visibilityState === 'visible') {
                    await navigator.wakeLock.request('screen');
                }
            } catch {
                // tidak didukung / ditolak — lapis berikutnya tetap berjalan
            }
        };
        mintaWakeLock();
        document.addEventListener('visibilitychange', mintaWakeLock);

        if (this.jagaLayar === false || new URLSearchParams(window.location.search).get('jagalayar') === '0') {
            return;
        }

        // Video dibungkus kotak 1 px yang memotong isinya: bila browser TV memaksa ukuran video
        // (mis. LG webOS), tata letak halaman tidak ikut terdorong/membesar.
        const wadah = document.createElement('div');
        wadah.setAttribute('aria-hidden', 'true');
        wadah.style.cssText = 'position:fixed;left:0;bottom:0;width:2px;height:2px;overflow:hidden;pointer-events:none;z-index:60;contain:strict;background:#000;';
        const video = document.createElement('video');
        Object.assign(video, { muted: true, playsInline: true, loop: true, autoplay: true });
        video.setAttribute('muted', '');
        video.setAttribute('playsinline', '');
        video.setAttribute('loop', '');
        video.setAttribute('aria-hidden', 'true');
        video.width = video.height = 2;
        video.style.cssText = 'display:block;width:2px;height:2px;max-width:2px;max-height:2px;object-fit:cover;';
        video.src = videoJagaLayar;
        wadah.appendChild(video);
        document.body.appendChild(wadah);

        let pakaiCanvas = false;
        const kanvasCadangan = () => {
            if (pakaiCanvas || typeof HTMLCanvasElement.prototype.captureStream !== 'function') {
                return;
            }
            pakaiCanvas = true;
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 2;
            const ctx = canvas.getContext('2d');
            let n = 0;
            setInterval(() => {
                ctx.fillStyle = n++ % 2 ? '#000' : '#010101'; // ubah piksel tiap detik agar stream tetap "hidup"
                ctx.fillRect(0, 0, 2, 2);
            }, 1000);
            video.removeAttribute('src');
            video.srcObject = canvas.captureStream(1);
            video.play().catch(() => {});
        };
        video.addEventListener('error', kanvasCadangan);

        const putar = () => {
            if (video.paused) {
                video.play().catch(() => {});
            }
        };
        // TV LG cenderung mengabaikan video bisu. Setelah tombol remote/klik pertama (gesture pengguna),
        // suara video dinyalakan — trek audionya memang senyap, jadi tetap tidak terdengar apa pun.
        const nyalakanSuaraVideo = () => {
            if (video.muted && !pakaiCanvas) {
                video.muted = false;
                video.removeAttribute('muted');
                video.volume = 1;
                video.play().catch(() => {
                    video.muted = true; // ditolak browser → kembali bisu agar tetap berputar
                    video.play().catch(() => {});
                });
            }
        };
        ['click', 'keydown', 'touchstart'].forEach((ev) => window.addEventListener(ev, nyalakanSuaraVideo));
        putar();
        ['click', 'keydown', 'touchstart'].forEach((ev) => window.addEventListener(ev, putar));
        document.addEventListener('visibilitychange', putar);
        setInterval(putar, 30000); // jaga-jaga bila TV menghentikan video diam-diam
    },

    // --- Layar penuh (tombol kecil di atas, atau tombol F) -------------------------------------

    siapkanLayarPenuh() {
        document.addEventListener('fullscreenchange', () => {
            this.layarPenuh = document.fullscreenElement !== null;
            this.gerakKursor();
        });
        window.addEventListener('mousemove', () => this.gerakKursor());
        window.addEventListener('keydown', (e) => {
            if ((e.key === 'f' || e.key === 'F') && !e.ctrlKey && !e.metaKey && !e.altKey) {
                this.alihLayarPenuh();
            }
        });
        this.gerakKursor();
    },

    alihLayarPenuh() {
        if (document.fullscreenElement) {
            document.exitFullscreen?.();
        } else {
            document.documentElement.requestFullscreen?.().catch(() => {});
        }
    },

    /** Tombol & kursor tampil saat mouse bergerak; dalam layar penuh disembunyikan lagi setelah 3 detik diam. */
    gerakKursor() {
        this.kursorAktif = true;
        clearTimeout(this.timerKursor);
        this.timerKursor = setTimeout(() => {
            if (this.layarPenuh) {
                this.kursorAktif = false;
            }
        }, 3000);
    },

    /** Gambar latar ke-i dimuat hanya bila sedang tampil atau akan tampil berikutnya. */
    perluMuatLatar(i) {
        return i === this.indeksLatar || i === (this.indeksLatar + 1) % this.latar.length;
    },

    detak() {
        this.sekarang = new Date(Date.now() + this.geser);
        this.periksaBeep();
        this.periksaMuatUlang();
    },

    /** Jadwal satu tanggal (29 Feb memakai 28 Feb bila tidak ada), plus Imsak. */
    jadwalUntuk(tanggal) {
        const kunci = kunciTanggal(tanggal);
        const baris = this.jadwal[kunci] ?? (kunci === '02-29' ? this.jadwal['02-28'] : null);
        if (!baris) {
            return null;
        }
        const imsak = new Date(keDate(tanggal, baris.subuh).getTime() - this.imsakMenit * 60000);
        return { imsak, ...Object.fromEntries(Object.entries(baris).map(([nama, jam]) => [nama, keDate(tanggal, jam)])) };
    },

    get hariIni() {
        return this.jadwalUntuk(this.sekarang);
    },

    get besok() {
        const d = new Date(this.sekarang);
        d.setDate(d.getDate() + 1);
        return this.jadwalUntuk(d);
    },

    get adaJadwal() {
        return this.hariIni !== null;
    },

    get hariJumat() {
        return this.sekarang.getDay() === 5;
    },

    namaWaktu(nama) {
        return nama === 'dzuhur' && this.hariJumat ? this.label.jumat : this.label[nama];
    },

    /** Baris jadwal untuk ditampilkan: [{nama, label, jam, iqamah, berikutnya}]. */
    get daftar() {
        const hari = this.hariIni;
        if (!hari) {
            return [];
        }
        const berikutnya = this.berikutnya?.nama;
        return URUTAN.map((nama) => ({
            nama,
            label: this.namaWaktu(nama),
            jam: this.formatJam(hari[nama], false),
            // Jumat tanpa iqamah: info "iqamah +n mnt" di kolom Jumat disembunyikan.
            iqamah: SHOLAT.includes(nama) && !(nama === 'dzuhur' && this.alurJumat) ? this.iqamah[nama] : null,
            berikutnya: nama === berikutnya,
        }));
    },

    /** Waktu (selain Imsak) berikutnya; setelah Isya → Subuh besok. */
    get berikutnya() {
        const hari = this.hariIni;
        if (!hari) {
            return null;
        }
        const nama = ['subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'].find((n) => hari[n] > this.sekarang);
        if (nama) {
            return { nama, waktu: hari[nama] };
        }
        return this.besok ? { nama: 'subuh', waktu: this.besok.subuh } : null;
    },

    /** Mode Jumat berlaku: hari Jumat, fitur aktif, dan iqamah dilewati. */
    get alurJumat() {
        return this.hariJumat && this.jumat?.aktif && this.jumat?.tanpaIqamah;
    },

    /** Petugas Jumat hari ini: jadwal per tanggal, atau petugas bawaan. Null bila bukan Jumat/kosong. */
    get petugasJumat() {
        if (!this.hariJumat || !this.jumat?.aktif) {
            return null;
        }
        const d = this.sekarang;
        const kunci = `${d.getFullYear()}-${dua(d.getMonth() + 1)}-${dua(d.getDate())}`;
        const petugas = this.jumat.jadwal?.[kunci] ?? this.jumat.petugas ?? {};
        const baris = ['khatib', 'imam', 'muadzin', 'tema']
            .filter((k) => petugas[k])
            .map((k) => ({ label: this.label[k], nilai: petugas[k] }));
        return baris.length ? baris : null;
    },

    /** Slide yang diputar: pada hari Jumat, kartu petugas Jumat menjadi slide pertama. */
    // --- Desain 1–10 (slide memakai indeksSlide/slidesTampil yang sama dengan Klasik) ------------

    /** Sisa waktu fase sekarang dipecah: [{nilai: '04', label: 'Jam'}, menit, detik]. */
    get bagianSisa() {
        const total = Math.max(0, Math.ceil(this.fase.sisa / 1000));
        return [
            { nilai: dua(Math.floor(total / 3600)), label: this.label.jam_label },
            { nilai: dua(Math.floor((total % 3600) / 60)), label: this.label.menit_label },
            { nilai: dua(total % 60), label: this.label.detik_label },
        ];
    },

    /** Posisi "sekarang" di garis waktu Imsak→Isya (0–100%), titik waktu berjarak sama (Desain 9). */
    get progresGaris() {
        const hari = this.hariIni;
        if (!hari) {
            return 0;
        }
        const t = this.sekarang.getTime();
        const waktu = URUTAN.map((n) => hari[n].getTime());
        if (t <= waktu[0]) {
            return 0;
        }
        if (t >= waktu[waktu.length - 1]) {
            return 100;
        }
        const i = waktu.findIndex((w) => w > t);
        const bagian = (t - waktu[i - 1]) / (waktu[i] - waktu[i - 1]);
        return ((i - 1 + bagian) / (waktu.length - 1)) * 100;
    },

    get slidesTampil() {
        const petugas = this.petugasJumat;
        return petugas ? [{ jenis: 'jumat', poster: false, petugas }, ...this.slides] : this.slides;
    },

    /** Fase saat ini: {nama: normal|adzan|iqamah|sholat|jumat_tiba|khutbah, waktu, sisa}. */
    get fase() {
        const hari = this.hariIni;
        const t = this.sekarang.getTime();
        if (hari) {
            for (const nama of SHOLAT) {
                const adzan = hari[nama].getTime();
                // Jumat: tanpa iqamah → penanda "Waktu Sholat Jumat" (+alarm), lalu mode siaga khutbah & sholat.
                if (nama === 'dzuhur' && this.alurJumat) {
                    const akhirPenanda = adzan + this.jumat.durasiPenanda * 60000;
                    const akhirSiaga = adzan + this.jumat.durasiKhutbah * 60000;
                    if (t >= adzan && t < Math.min(akhirPenanda, akhirSiaga)) {
                        return { nama: 'jumat_tiba', waktu: nama, sisa: akhirSiaga - t };
                    }
                    if (t >= adzan && t < akhirSiaga) {
                        return { nama: 'khutbah', waktu: nama, sisa: akhirSiaga - t };
                    }
                    continue;
                }
                const iqamah = adzan + this.iqamah[nama] * 60000;
                const akhirAdzan = Math.min(adzan + this.durasiAdzan * 60000, iqamah);
                const selesai = iqamah + this.durasiSholat * 60000;
                if (t >= adzan && t < akhirAdzan) {
                    return { nama: 'adzan', waktu: nama, sisa: iqamah - t };
                }
                if (t >= akhirAdzan && t < iqamah) {
                    return { nama: 'iqamah', waktu: nama, sisa: iqamah - t };
                }
                if (t >= iqamah && t < selesai) {
                    return { nama: 'sholat', waktu: nama, sisa: selesai - t };
                }
            }
        }
        const b = this.berikutnya;
        return { nama: 'normal', waktu: b?.nama ?? null, sisa: b ? b.waktu.getTime() - t : 0 };
    },

    get sisa() {
        return formatSisa(this.fase.sisa);
    },

    get teksStatus() {
        const f = this.fase;
        if (!f.waktu) {
            return '';
        }
        const nama = this.namaWaktu(f.waktu);
        if (f.nama === 'jumat_tiba' || f.nama === 'khutbah') {
            return this.label[f.nama];
        }
        return f.nama === 'sholat' ? this.label.sholat : this.label[f.nama].replace(':waktu', nama);
    },

    formatJam(tanggal, denganDetik) {
        if (this.format24) {
            return `${dua(tanggal.getHours())}:${dua(tanggal.getMinutes())}${denganDetik ? ':' + dua(tanggal.getSeconds()) : ''}`;
        }
        const h = tanggal.getHours() % 12 || 12;
        return `${h}:${dua(tanggal.getMinutes())}${denganDetik ? ':' + dua(tanggal.getSeconds()) : ''}`;
    },

    get jamUtama() {
        const h = this.format24 ? dua(this.sekarang.getHours()) : String(this.sekarang.getHours() % 12 || 12);
        return `${h}:${dua(this.sekarang.getMinutes())}`;
    },

    get detik() {
        return dua(this.sekarang.getSeconds());
    },

    get ampm() {
        return this.format24 ? '' : this.sekarang.getHours() < 12 ? 'AM' : 'PM';
    },

    /** Nama hari dari file bahasa (Senin … Sabtu, Ahad), bukan bawaan browser ("Minggu"). */
    get tanggalMasehi() {
        const tanggal = this.sekarang.toLocaleDateString(this.locale, { day: 'numeric', month: 'long', year: 'numeric' });
        return `${this.hari[this.sekarang.getDay()]}, ${tanggal}`;
    },

    /**
     * Tanggal Hijriah: angka dihitung browser (kalender Umm al-Qura + koreksi hari dari admin),
     * nama bulan dari file bahasa (Muharram … Dzulhijjah), mis. "20 Jumada al-Akhirah 1448 H".
     * Hari Hijriah dimulai saat Maghrib: sejak waktu Maghrib hari ini, tanggal Hijriah sudah +1
     * (mis. Kamis setelah Maghrib = malam Jumat). Tanggal Masehi tetap berganti tengah malam.
     */
    get tanggalHijriah() {
        const d = new Date(this.sekarang);
        const maghrib = this.hariIni?.maghrib;
        if (maghrib && this.sekarang >= maghrib) {
            d.setDate(d.getDate() + 1);
        }
        d.setDate(d.getDate() + this.koreksiHijriah);
        try {
            const bagian = Object.fromEntries(
                new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { day: 'numeric', month: 'numeric', year: 'numeric' })
                    .formatToParts(d)
                    .map((p) => [p.type, p.value]),
            );
            const bulan = this.bulanHijriah[Number(bagian.month) - 1] ?? bagian.month;
            return `${Number(bagian.day)} ${bulan} ${Number.parseInt(bagian.year, 10)} ${this.akhiranHijriah}`;
        } catch {
            return '';
        }
    },

    // --- Suara: beep sintetis (Web Audio), tanpa file MP3 -------------------------------------

    siapkanAudio() {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (!AudioContext) {
            return;
        }
        this.audio = new AudioContext();
        this.perluKlikSuara = this.audio.state !== 'running';
        const aktifkan = () => {
            this.audio.resume().then(() => (this.perluKlikSuara = false));
        };
        window.addEventListener('click', aktifkan);
        window.addEventListener('keydown', aktifkan);
    },

    /**
     * Satu nada: square wave (terdengar lebih keras daripada sine) dengan volume dari admin,
     * diawali/diakhiri fade singkat agar tidak "klik". Lewat compressor supaya tidak pecah.
     */
    nada(mulai, lama, frekuensi) {
        const osc = this.audio.createOscillator();
        const gain = this.audio.createGain();
        const puncak = 0.6 * (this.volumeBeep ?? 0.8);
        osc.type = 'square';
        osc.frequency.value = frekuensi;
        gain.gain.setValueAtTime(0.0001, mulai);
        gain.gain.linearRampToValueAtTime(puncak, mulai + 0.02);
        gain.gain.setValueAtTime(puncak, mulai + Math.max(0.03, lama - 0.08));
        gain.gain.linearRampToValueAtTime(0.0001, mulai + lama);
        osc.connect(gain).connect(this.keluaranAudio());
        osc.start(mulai);
        osc.stop(mulai + lama + 0.05);
    },

    keluaranAudio() {
        if (!this.kompresor) {
            this.kompresor = this.audio.createDynamicsCompressor();
            this.kompresor.connect(this.audio.destination);
        }
        return this.kompresor;
    },

    /** `jumlah` bunyi berturut-turut, masing-masing `lama` detik. */
    bunyi(jumlah, lama = 0.25, frekuensi = 880) {
        if (!this.audio || this.audio.state !== 'running') {
            return;
        }
        for (let i = 0; i < jumlah; i++) {
            this.nada(this.audio.currentTime + i * (lama + 0.25), lama, frekuensi);
        }
    },

    /**
     * Hitung mundur: "tik" pendek tiap detik pada N detik terakhir sebelum adzan dan sebelum iqamah.
     * Beep panjang (lamaBeep detik) tepat saat masuk adzan dan saat iqamah tiba (fase → sholat).
     * Jumat: 3× beep panjang saat masuk waktu. Beep panjang hanya pada perpindahan fase yang
     * benar-benar terjadi, jadi membuka/memuat ulang layar di tengah adzan tidak membunyikannya.
     */
    periksaBeep() {
        const f = this.fase;
        const sebelumnya = this.faseSebelumnya;
        this.faseSebelumnya = f.nama;
        if (!this.beep) {
            return;
        }
        const kunci = `${kunciTanggal(this.sekarang)}-${f.waktu}`;
        const sekali = (nama, aksi) => {
            if (!this.sudahBeep[`${kunci}-${nama}`]) {
                this.sudahBeep[`${kunci}-${nama}`] = true;
                aksi();
            }
        };

        const menujuAdzan = f.nama === 'normal' && SHOLAT.includes(f.waktu);
        if ((menujuAdzan || f.nama === 'iqamah') && this.hitungMundurBeep > 0) {
            const detik = Math.ceil(f.sisa / 1000);
            if (detik >= 1 && detik <= this.hitungMundurBeep) {
                sekali(`${f.nama}-tik-${detik}`, () => this.bunyi(1, 0.15, detik <= 3 ? 1320 : 1000));
            }
        }

        if (sebelumnya === null || sebelumnya === f.nama) {
            return;
        }
        if (f.nama === 'adzan') {
            sekali('adzan', () => this.bunyi(1, this.lamaBeep, 880));
        }
        if (f.nama === 'sholat') {
            sekali('iqamah', () => this.bunyi(1, this.lamaBeep, 880));
        }
        if (f.nama === 'jumat_tiba') {
            sekali('jumat', () => this.bunyi(3, Math.min(this.lamaBeep, 2), 880));
        }
    },

    /** Muat ulang berkala untuk mengambil konten terbaru — tidak saat adzan/iqamah/sholat. */
    periksaMuatUlang() {
        if (!this.muatUlangJam || this.fase.nama !== 'normal' || this.geser !== 0) {
            return;
        }
        if (Date.now() - this.dimuatPada > this.muatUlangJam * 3600000 && navigator.onLine) {
            window.location.reload();
        }
    },
});
