/*
 * Service worker Jam Digital Masjid Al-Anwar — agar layar TV tetap tampil saat internet putus.
 *
 * Hanya menangani:
 *   - halaman /{lang}/jam-digital  → jaringan dulu (data terbaru), cadangan dari cache bila offline
 *   - /build/assets/*, /fonts/jam/* → cache dulu (nama file ber-hash / font tidak pernah berubah)
 *   - /uploads/*, /favicon*        → cache dulu sambil diperbarui di latar (logo, latar, poster)
 * Endpoint /jam-digital/versi selalu ke jaringan (dipakai untuk cek sinkron).
 * Permintaan lain (website biasa, admin) tidak disentuh.
 * Gambar yang tak dipakai lagi & CSS/JS build versi lama dibuang otomatis agar cache tidak membengkak.
 */
const CACHE = 'jam-digital-v1';
const BATAS_TUNGGU_MS = 6000;

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((nama) => Promise.all(nama.filter((n) => n.startsWith('jam-digital-') && n !== CACHE).map((n) => caches.delete(n))))
            .then(() => self.clients.claim()),
    );
});

/** Halaman mengirim daftar gambar yang dipakai; simpan semuanya dan buang gambar lama yang tidak dipakai lagi. */
self.addEventListener('message', (event) => {
    if (event.data?.jenis !== 'simpan-aset' || !Array.isArray(event.data.urls)) {
        return;
    }
    const dipakai = new Set(event.data.urls.map((u) => new URL(u, self.location.origin).href));
    event.waitUntil((async () => {
        const cache = await caches.open(CACHE);
        if (event.data.halaman) {
            const url = new URL(event.data.halaman);
            try {
                const res = await fetch(url.href, { cache: 'no-store', credentials: 'same-origin' });
                if (res.ok) await cache.put(kunciHalaman(url), res);
            } catch {
                // offline saat ini: halaman tersimpan pada kunjungan online berikutnya
            }
        }
        await Promise.all([...dipakai].map(async (url) => {
            if (!(await cache.match(url))) {
                try {
                    const res = await fetch(url, { cache: 'no-store' });
                    if (res.ok) await cache.put(url, res);
                } catch {
                    // offline: dicoba lagi saat halaman berikutnya dimuat
                }
            }
        }));
        // Buang gambar yang tidak dipakai lagi dan CSS/JS build versi lama (tiap deploy namanya ber-hash baru).
        // Font di /build/assets tidak dibuang: tidak ada di daftar halaman dan jarang berubah.
        for (const req of await cache.keys()) {
            const path = new URL(req.url).pathname;
            const buildLama = path.startsWith('/build/assets/') && /\.(css|js)$/.test(path);
            if ((path.startsWith('/uploads/') || buildLama) && !dipakai.has(req.url)) {
                await cache.delete(req);
            }
        }
    })());
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    if (/^\/(id|en)\/jam-digital\/versi$/.test(url.pathname)) return; // selalu jaringan

    if (req.mode === 'navigate' && /^\/(id|en)\/jam-digital\/?$/.test(url.pathname)) {
        event.respondWith(jaringanDulu(req, url));
    } else if (url.pathname.startsWith('/build/assets/') || url.pathname.startsWith('/fonts/jam/')) {
        event.respondWith(cacheDulu(req));
    } else if (url.pathname.startsWith('/uploads/') || url.pathname.startsWith('/favicon')) {
        event.respondWith(cacheSambilPerbarui(req, event));
    }
});

/** Kunci cache halaman tanpa query (?uji=…) agar satu salinan per bahasa. */
const kunciHalaman = (url) => url.origin + url.pathname.replace(/\/$/, '');

async function jaringanDulu(req, url) {
    const cache = await caches.open(CACHE);
    try {
        const res = await Promise.race([
            fetch(req),
            new Promise((_, gagal) => setTimeout(() => gagal(new Error('timeout')), BATAS_TUNGGU_MS)),
        ]);
        if (res.ok) await cache.put(kunciHalaman(url), res.clone());
        return res;
    } catch {
        const tersimpan = await cache.match(kunciHalaman(url));
        return tersimpan ?? new Response('<h1 style="font-family:sans-serif">Offline — layar belum pernah dibuka saat online.</h1>', {
            status: 503,
            headers: { 'Content-Type': 'text/html; charset=utf-8' },
        });
    }
}

async function cacheDulu(req) {
    const cache = await caches.open(CACHE);
    const tersimpan = await cache.match(req);
    if (tersimpan) return tersimpan;
    const res = await fetch(req);
    if (res.ok) await cache.put(req, res.clone());
    return res;
}

async function cacheSambilPerbarui(req, event) {
    const cache = await caches.open(CACHE);
    const tersimpan = await cache.match(req, { ignoreSearch: true });
    const perbarui = fetch(req)
        .then(async (res) => {
            if (res.ok) await cache.put(req, res.clone());
            return res;
        })
        .catch(() => null);
    if (tersimpan) {
        event.waitUntil(perbarui);
        return tersimpan;
    }
    return (await perbarui) ?? new Response('', { status: 504 });
}
