import Alpine from 'alpinejs';
import jamDigital from './jam-digital';

Alpine.data('jamDigital', jamDigital);

/**
 * Slider gambar hero di beranda. Berganti otomatis tiap 6 detik
 * (dimatikan bila pengguna memilih "kurangi animasi" di sistem operasinya).
 */
Alpine.data('heroCarousel', (jumlah) => ({
    index: 0,
    jumlah,
    init() {
        if (this.jumlah < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        setInterval(() => {
            this.index = (this.index + 1) % this.jumlah;
        }, 6000);
    },
}));

/**
 * Pemutar YouTube "lite": iframe baru dimuat saat diklik (hemat data).
 */
Alpine.data('videoPlayer', () => ({
    aktif: 0,
    putar: false,
    pilih(i) {
        this.aktif = i;
        this.putar = false;
    },
}));

/**
 * Tombol salin nomor rekening.
 */
Alpine.data('salin', (teks) => ({
    selesai: false,
    async salin() {
        try {
            await navigator.clipboard.writeText(teks);
            this.selesai = true;
            setTimeout(() => (this.selesai = false), 2000);
        } catch {
            // clipboard tidak tersedia — abaikan
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
