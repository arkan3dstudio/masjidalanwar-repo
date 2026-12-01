{{-- Layar Jam Digital untuk TV masjid (layar penuh, tanpa header/footer). Data dijalankan di browser oleh Alpine "jamDigital". --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('situs.jam.judul') }} — {{ $namaMasjid }}</title>
    <link rel="icon" href="{{ \App\Support\Situs::asetBerversi('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ \App\Support\Situs::asetBerversi('favicon-96.png') }}">
    {{-- PWA: bisa di-install & tetap tampil offline (service worker /sw-jam.js) --}}
    <link rel="manifest" href="{{ asset('manifest-jam.webmanifest') }}">
    <meta name="theme-color" content="{{ $gaya['warnaTema'] }}">
    <link rel="apple-touch-icon" href="{{ asset('icon-jam-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Font & tema warna pilihan admin (Jam Digital → Tampilan). Font disimpan di /fonts/jam (gratis, OFL). --}}
    <style>
        {!! $gaya['fontFace'] !!}
        body { {!! $gaya['variabel'] !!}; --font-jam: {!! $gaya['fontJam'] !!}; font-family: {!! $gaya['fontTeks'] !!}; }
        .font-jam { font-family: var(--font-jam); }
    </style>
</head>
<body class="pattern-islamic h-screen overflow-hidden text-white">
<div x-data="jamDigital(@js([
        ...$data,
        'slides' => $slides,
        'teksBerjalan' => $teksBerjalan,
        'modeLayar' => true,
        'versi' => $versi,
        'urlVersi' => route('jam-digital.versi'),
        'asetOffline' => $asetOffline,
        'urlServiceWorker' => asset('sw-jam.js'),
    ]))"
     class="relative flex h-full flex-col select-none"
     :class="{ 'cursor-none': layarPenuh && !kursorAktif }">

    {{-- Tombol layar penuh (atas tengah). Dalam layar penuh ikut tersembunyi bila mouse diam 3 detik. Pintasan: F --}}
    <button type="button" @click="alihLayarPenuh()" x-show="kursorAktif && !diAplikasi" x-transition.opacity
            class="absolute left-1/2 top-[0.6vw] z-50 flex -translate-x-1/2 items-center gap-[0.4vw] rounded-full bg-black/40 px-[0.9vw] py-[0.35vw] text-[0.85vw] text-white/80 ring-1 ring-white/15 backdrop-blur transition hover:bg-black/60 hover:text-white"
            :aria-label="layarPenuh ? @js(__('situs.jam.keluar_layar_penuh')) : @js(__('situs.jam.layar_penuh'))"
            :title="(layarPenuh ? @js(__('situs.jam.keluar_layar_penuh')) : @js(__('situs.jam.layar_penuh'))) + ' (F)'">
        <svg x-show="!layarPenuh" class="size-[1.1vw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M3 16v3a2 2 0 0 0 2 2h3M16 21h3a2 2 0 0 0 2-2v-3" /></svg>
        <svg x-show="layarPenuh" x-cloak class="size-[1.1vw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3v3a2 2 0 0 1-2 2H3M21 8h-3a2 2 0 0 1-2-2V3M3 16h3a2 2 0 0 1 2 2v3M16 21v-3a2 2 0 0 1 2-2h3" /></svg>
        <span x-text="layarPenuh ? @js(__('situs.jam.keluar_layar_penuh')) : @js(__('situs.jam.layar_penuh'))"></span>
    </button>

    {{-- Gambar latar dari admin (berganti otomatis) + lapisan gelap agar tulisan terbaca --}}
    <template x-if="latar.length">
        <div class="fixed inset-0 -z-10" aria-hidden="true">
            <template x-for="(src, i) in latar" :key="src">
                {{-- Hanya gambar aktif & berikutnya yang dimuat, agar ringan walau gambarnya banyak --}}
                <img :src="perluMuatLatar(i) ? src : null" alt="" x-show="indeksLatar === i" x-transition.opacity.duration.1500ms
                     class="absolute inset-0 size-full object-cover">
            </template>
            <div class="absolute inset-0 bg-black" :style="`opacity: ${gelapLatar / 100}`"></div>
        </div>
    </template>

    {{-- Atas: identitas masjid + tanggal --}}
    <header class="flex items-center justify-between gap-[2vw] px-[3vw] pt-[2vw]">
        <div class="flex items-center gap-[1.5vw]">
            @if ($logo)
                {{-- Lingkaran putih = wadah; logo persegi di dalamnya tanpa rounded (rounded pada <img> ikut memotong isi gambar).
                     Sisi persegi ≈ 0,71 × diameter → padding ±15% tiap sisi agar logo utuh. --}}
                <span class="flex size-[6.5vw] shrink-0 items-center justify-center rounded-full bg-white p-[0.95vw] shadow-lg">
                    <img src="{{ $logo }}" alt="" class="size-full object-contain">
                </span>
            @endif
            <h1 class="text-[2.6vw] font-bold leading-tight">{{ $namaMasjid }}</h1>
        </div>
        <div class="text-right leading-tight">
            <p class="text-[1.9vw] font-semibold" x-text="tanggalMasehi"></p>
            <p class="text-[1.6vw] text-gold-300" x-text="tanggalHijriah"></p>
        </div>
    </header>

    <template x-if="!adaJadwal">
        <div class="flex flex-1 items-center justify-center p-[4vw] text-center text-[2.4vw] text-white/80">
            {{ __('situs.jam.belum_ada') }}
        </div>
    </template>

    <template x-if="adaJadwal">
        <div class="flex flex-1 flex-col">
            {{-- Tengah: jam + status | slide --}}
            <main class="grid flex-1 grid-cols-12 items-center gap-[2vw] px-[3vw]">
                {{-- Jam rata atas (dekat logo), bukan di tengah area --}}
                <section class="self-start pt-[1.2vw]" :class="{ 'col-span-7': slidesTampil.length, 'col-span-12 text-center': !slidesTampil.length }">
                    <p class="font-bold leading-none tabular-nums font-jam tracking-tight drop-shadow-lg">
                        <span class="text-[13vw]" x-text="jamUtama"></span><span class="ml-[0.6vw] align-top text-[4.5vw] text-gold-300" x-text="detik"></span>
                        <span class="ml-[0.4vw] text-[2.4vw] text-gold-300" x-show="ampm" x-text="ampm"></span>
                    </p>
                    <div class="mt-[1.5vw] inline-flex items-baseline gap-[1.2vw] rounded-[1.2vw] bg-black/25 px-[2vw] py-[1vw]">
                        <span class="text-[2.2vw]" x-text="teksStatus"></span>
                        <span class="text-[3.6vw] font-bold tabular-nums font-jam text-gold-300" x-text="sisa"></span>
                    </div>
                </section>

                {{-- Area slide bertinggi tetap; semua slide ditumpuk di sel grid yang sama ([grid-area:1/1])
                     sehingga pergantian berupa crossfade di tempat — jam di kiri tidak ikut bergeser. --}}
                <section class="col-span-5 grid h-[56vh] grid-cols-[100%] grid-rows-[100%] place-items-center overflow-hidden" x-show="slidesTampil.length">
                    <template x-for="(slide, i) in slidesTampil" :key="i">
                        <div x-show="indeksSlide === i"
                             x-transition:enter="transition-opacity duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                             x-transition:leave="transition-opacity duration-700" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                             class="flex size-full items-center justify-center [grid-area:1/1]">
                            {{-- Konten bergambar: poster saja, utuh (object-contain), tanpa teks --}}
                            <template x-if="slide.poster">
                                <img :src="slide.gambar" :alt="slide.judul ?? ''" decoding="async"
                                     class="max-h-[54vh] w-auto max-w-full rounded-[1.2vw] object-contain shadow-2xl ring-1 ring-gold-500/30">
                            </template>
                            {{-- Hari Jumat: kartu petugas (khatib, imam, muadzin, tema) --}}
                            <template x-if="slide.jenis === 'jumat'">
                                <article class="w-full rounded-[1.5vw] bg-black/40 p-[2vw] shadow-2xl ring-2 ring-gold-500/60">
                                    <p class="mb-[1vw] inline-block rounded-full bg-gold-500 px-[1.2vw] py-[0.3vw] text-[1.3vw] font-bold uppercase tracking-wide text-brand-900" x-text="label.jumat_judul"></p>
                                    <dl class="space-y-[0.9vw]">
                                        <template x-for="baris in slide.petugas" :key="baris.label">
                                            <div>
                                                <dt class="text-[1.2vw] uppercase tracking-wide text-gold-300" x-text="baris.label"></dt>
                                                <dd class="text-[2.2vw] font-bold leading-tight text-white" x-text="baris.nilai"></dd>
                                            </div>
                                        </template>
                                    </dl>
                                </article>
                            </template>
                            {{-- Pesan admin / konten tanpa gambar: kartu teks --}}
                            <template x-if="!slide.poster && slide.jenis !== 'jumat'">
                                <article class="max-h-full w-full overflow-hidden rounded-[1.5vw] bg-black/30 p-[1.8vw] shadow-2xl ring-1 ring-gold-500/30">
                                    <p x-show="slide.label" x-text="slide.label"
                                       class="mb-[0.6vw] inline-block rounded-full bg-gold-500 px-[1vw] py-[0.2vw] text-[1.1vw] font-semibold uppercase tracking-wide text-brand-900"></p>
                                    <h2 x-show="slide.judul" x-text="slide.judul" class="text-[2vw] font-bold leading-snug text-gold-300"></h2>
                                    <p x-show="slide.keterangan" x-text="slide.keterangan" class="mt-[0.4vw] text-[1.3vw] font-semibold text-white"></p>
                                    <p x-text="slide.isi" class="mt-[0.6vw] line-clamp-6 text-[1.5vw] leading-relaxed text-white/90"></p>
                                </article>
                            </template>
                        </div>
                    </template>
                </section>
            </main>

            {{-- Baris jadwal sholat --}}
            <section class="grid grid-cols-7 gap-[1vw] px-[3vw] pb-[1.5vw]">
                <template x-for="w in daftar" :key="w.nama">
                    <div class="rounded-[1.2vw] px-[0.5vw] py-[1vw] text-center transition"
                         :class="{ 'bg-gold-500 text-brand-900 shadow-xl scale-105': w.berikutnya, 'bg-black/30': !w.berikutnya }">
                        <p class="text-[1.6vw] font-semibold" x-text="w.label"></p>
                        <p class="text-[3.3vw] font-bold leading-tight tabular-nums font-jam" x-text="w.jam"></p>
                        <p class="text-[1.1vw] opacity-80" x-text="w.iqamah !== null ? `iqamah +${w.iqamah} {{ __('situs.jam.status.menit') }}` : ' '"></p>
                    </div>
                </template>
            </section>
        </div>
    </template>

    {{-- Bawah: teks berjalan --}}
    <footer class="overflow-hidden bg-brand-900 py-[0.8vw] text-[1.8vw] text-gold-300" x-show="teksBerjalan.length">
        <span class="teks-berjalan" :style="`--durasi: ${Math.max(30, teksBerjalan.join('').length * 0.3)}s`">
            <span class="pr-[6vw]" x-text="teksBerjalan.join('   •   ')"></span>
            <span class="pr-[6vw]" aria-hidden="true" x-text="teksBerjalan.join('   •   ')"></span>
        </span>
    </footer>

    {{-- Layar penuh saat adzan --}}
    <div x-show="fase.nama === 'adzan'" x-cloak x-transition.opacity
         class="pattern-islamic absolute inset-0 z-20 flex flex-col items-center justify-center text-center">
        <p class="text-[4vw] font-bold text-gold-300" x-text="teksStatus"></p>
        <p class="mt-[1vw] text-[15vw] font-bold leading-none tabular-nums font-jam" x-text="sisa"></p>
        <p class="mt-[2vw] text-[2.4vw] text-white/80">{{ __('situs.jam.status.menuju_iqamah') }}</p>
        <p class="mt-[3vw] text-[2.4vw] tabular-nums font-jam text-white/70" x-text="jamUtama + ':' + detik"></p>
    </div>

    {{-- Layar penuh saat iqamah: hanya timer mundur, sangat besar, latar polos (tanpa konten/slide/latar gambar) --}}
    <div x-show="fase.nama === 'iqamah'" x-cloak x-transition.opacity
         class="absolute inset-0 z-30 flex items-center justify-center bg-brand-900"
         role="timer" :aria-label="teksStatus + ' ' + sisa">
        <p class="text-[30vw] font-bold leading-none tabular-nums font-jam tracking-tight text-white" x-text="sisa"></p>
    </div>

    {{-- Jumat: penanda masuk waktu (alarm berbunyi) + info petugas --}}
    <div x-show="fase.nama === 'jumat_tiba'" x-cloak x-transition.opacity
         class="pattern-islamic absolute inset-0 z-30 flex flex-col items-center justify-center text-center">
        <p class="text-[3vw] font-semibold uppercase tracking-[0.3em] text-gold-300">{{ __('situs.jam.jumat.judul') }}</p>
        <p class="mt-[1vw] text-[7vw] font-bold leading-none text-white" x-text="teksStatus"></p>
        <template x-if="petugasJumat">
            <div class="mt-[3vw] flex flex-wrap justify-center gap-[3vw]">
                <template x-for="baris in petugasJumat" :key="baris.label">
                    <div>
                        <p class="text-[1.4vw] uppercase tracking-wide text-gold-300" x-text="baris.label"></p>
                        <p class="text-[2.6vw] font-bold text-white" x-text="baris.nilai"></p>
                    </div>
                </template>
            </div>
        </template>
        <p class="mt-[3vw] text-[2.4vw] tabular-nums font-jam text-white/70" x-text="jamUtama + ':' + detik"></p>
    </div>

    {{-- Jumat: mode siaga selama khutbah & sholat (redup, pesan khusus) --}}
    <div x-show="fase.nama === 'khutbah'" x-cloak x-transition.opacity.duration.1000ms
         class="absolute inset-0 z-30 flex flex-col items-center justify-center bg-black px-[8vw] text-center">
        <p class="text-[3.5vw] font-semibold text-white/60" x-text="teksStatus"></p>
        <p class="mt-[1.5vw] max-w-[70vw] text-[2.2vw] leading-relaxed text-white/45" x-text="jumat.pesanKhutbah"></p>
        <template x-if="petugasJumat">
            <p class="mt-[2vw] text-[1.6vw] text-white/35" x-text="petugasJumat.filter((b) => b.label !== label.tema).map((b) => b.label + ': ' + b.nilai).join('   •   ')"></p>
        </template>
        <p class="mt-[3vw] text-[5vw] font-bold tabular-nums font-jam text-white/25" x-text="jamUtama"></p>
    </div>

    {{-- Layar redup saat sholat berlangsung --}}
    <div x-show="fase.nama === 'sholat'" x-cloak x-transition.opacity.duration.1000ms
         class="absolute inset-0 z-30 flex flex-col items-center justify-center bg-black text-center">
        <p class="text-[3.5vw] font-semibold text-white/60">{{ __('situs.jam.status.sholat') }}</p>
        <p class="mt-[1vw] text-[2vw] text-white/40">{{ __('situs.jam.status.shaf') }}</p>
        <p class="mt-[3vw] text-[5vw] font-bold tabular-nums font-jam text-white/30" x-text="jamUtama"></p>
    </div>

    {{-- Penanda offline: layar tetap berjalan dengan data terakhir yang tersimpan --}}
    <div x-show="!online" x-cloak
         class="absolute bottom-[4vw] left-[2vw] z-40 flex items-center gap-[0.5vw] rounded-full bg-black/60 px-[1vw] py-[0.4vw] text-[0.95vw] text-white/80">
        <span class="size-[0.6vw] rounded-full bg-amber-400"></span> {{ __('situs.jam.offline') }}
    </div>

    <button type="button" x-show="perluKlikSuara" x-cloak
            class="absolute bottom-[4vw] right-[2vw] z-40 rounded-full bg-black/60 px-[1.2vw] py-[0.5vw] text-[1vw] text-white/80">
        {{ __('situs.jam.aktifkan_suara') }}
    </button>
</div>
</body>
</html>
