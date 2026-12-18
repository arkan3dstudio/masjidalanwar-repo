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
@php($modern = $gaya['gaya'] !== 'klasik')
<body @class(['h-screen overflow-hidden', 'pattern-islamic text-white' => ! $modern, 'relative' => $modern])
      @if ($modern) style="background: var(--jam-latar); color: var(--jam-teks)" @endif>
<div x-data="jamDigital(@js([
        ...$data,
        'slides' => $slides,
        'teksBerjalan' => $teksBerjalan,
        'modeLayar' => true,
        'versi' => $versi,
        'urlVersi' => $pratinjau ? null : route('jam-digital.versi'),
        'asetOffline' => $asetOffline,
        'urlServiceWorker' => asset('sw-jam.js'),
        'gayaTampilan' => $gaya['gaya'],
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

    {{-- ===== Gaya KLASIK (desain awal, bawaan) ===== --}}
    @unless ($modern)
    {{-- Gambar latar dari admin (berganti otomatis, bisa diburamkan) + lapisan gelap agar tulisan terbaca --}}
    @include('jam-digital.bagian.foto')

    {{-- Kelas portrait:* = susunan TV tegak (landscape tidak berubah) --}}

    {{-- Atas: identitas masjid + tanggal --}}
    <header class="flex items-center justify-between gap-[2vw] px-[3vw] pt-[2vw] portrait:flex-col portrait:gap-[1vh] portrait:pt-[2.4vh] portrait:text-center">
        <div class="flex items-center gap-[1.5vw] portrait:flex-col portrait:gap-[1vh]">
            @if ($logo)
                {{-- Lingkaran putih = wadah; logo persegi di dalamnya tanpa rounded (rounded pada <img> ikut memotong isi gambar).
                     Sisi persegi ≈ 0,71 × diameter → padding ±15% tiap sisi agar logo utuh. --}}
                <span class="flex size-[6.5vw] shrink-0 items-center justify-center rounded-full bg-white p-[0.95vw] shadow-lg portrait:size-[10vw] portrait:p-[1.5vw]">
                    <img src="{{ $logo }}" alt="" class="size-full object-contain">
                </span>
            @endif
            <h1 class="text-[2.6vw] font-bold leading-tight portrait:text-[5.4vw]">{{ $namaMasjid }}</h1>
        </div>
        <div class="text-right leading-tight portrait:text-center">
            <p class="text-[1.9vw] font-semibold portrait:text-[3.6vw]" x-text="tanggalMasehi"></p>
            <p class="text-[1.6vw] text-gold-300 portrait:text-[3.4vw]" x-text="tanggalHijriah"></p>
        </div>
    </header>

    <template x-if="!adaJadwal">
        <div class="flex flex-1 items-center justify-center p-[4vw] text-center text-[2.4vw] text-white/80">
            {{ __('situs.jam.belum_ada') }}
        </div>
    </template>

    <template x-if="adaJadwal">
        <div class="flex min-h-0 flex-1 flex-col">
            {{-- Tengah: jam + status | slide --}}
            <main class="grid flex-1 grid-cols-12 items-center gap-[2vw] px-[3vw] portrait:flex portrait:min-h-0 portrait:flex-col portrait:items-stretch portrait:gap-[1.4vh] portrait:py-[1.4vh]">
                {{-- Jam rata atas (dekat logo), bukan di tengah area --}}
                <section class="self-start pt-[1.2vw] portrait:self-stretch portrait:pt-0 portrait:text-center" :class="{ 'col-span-7': slidesTampil.length, 'col-span-12 text-center': !slidesTampil.length }">
                    <p class="font-bold leading-none tabular-nums font-jam tracking-tight drop-shadow-lg">
                        <span class="text-[length:calc(13vw*var(--skala-jam,1))] portrait:text-[length:calc(19vw*var(--skala-jam,1))]" x-text="jamUtama"></span><span class="ml-[0.6vw] align-top text-[4.5vw] text-gold-300 portrait:text-[6.4vw]" x-text="detik"></span>
                        <span class="ml-[0.4vw] text-[2.4vw] text-gold-300" x-show="ampm" x-text="ampm"></span>
                    </p>
                    <div class="mt-[1.5vw] inline-flex items-baseline gap-[1.2vw] rounded-[1.2vw] bg-black/25 px-[2vw] py-[1vw] portrait:mt-[1vh] portrait:gap-[3vw] portrait:rounded-[3vw] portrait:px-[5vw] portrait:py-[0.6vh]">
                        <span class="text-[2.2vw] portrait:text-[4.2vw]" x-text="teksStatus"></span>
                        <span class="text-[3.6vw] font-bold tabular-nums font-jam text-gold-300 portrait:text-[6.6vw]" x-text="sisa"></span>
                    </div>
                </section>

                {{-- Area slide bertinggi tetap; semua slide ditumpuk di sel grid yang sama ([grid-area:1/1])
                     sehingga pergantian berupa crossfade di tempat — jam di kiri tidak ikut bergeser. --}}
                <section class="col-span-5 grid h-[56vh] grid-cols-[100%] grid-rows-[100%] place-items-center overflow-hidden portrait:h-auto portrait:min-h-0 portrait:flex-1" x-show="slidesTampil.length">
                    <template x-for="(slide, i) in slidesTampil" :key="i">
                        <div x-show="indeksSlide === i"
                             x-transition:enter="transition-opacity duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                             x-transition:leave="transition-opacity duration-700" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                             class="flex size-full items-center justify-center [grid-area:1/1]">
                            {{-- Konten bergambar: poster saja, utuh (object-contain), tanpa teks --}}
                            <template x-if="slide.poster">
                                <img :src="slide.gambar" :alt="slide.judul ?? ''" decoding="async"
                                     class="max-h-[54vh] w-auto max-w-full rounded-[1.2vw] object-contain shadow-2xl ring-1 ring-gold-500/30 portrait:h-full portrait:max-h-full portrait:rounded-[2.4vw]">
                            </template>
                            {{-- Kartu baris: petugas Jumat (hari Jumat) / Ramadhan (tanggal, imsak, berbuka, tarawih) --}}
                            <template x-if="slide.jenis === 'jumat' || slide.jenis === 'ramadhan'">
                                <article class="w-full rounded-[1.5vw] bg-black/40 p-[2vw] shadow-2xl ring-2 ring-gold-500/60 portrait:rounded-[3vw] portrait:p-[4vw]">
                                    <p class="mb-[1vw] inline-block rounded-full bg-gold-500 px-[1.2vw] py-[0.3vw] text-[1.3vw] font-bold uppercase tracking-wide text-brand-900 portrait:px-[3vw] portrait:text-[3vw]" x-text="slide.judul"></p>
                                    <dl class="space-y-[0.9vw]">
                                        <template x-for="baris in slide.baris" :key="baris.label">
                                            <div>
                                                <dt class="text-[1.2vw] uppercase tracking-wide text-gold-300 portrait:text-[2.8vw]" x-text="baris.label"></dt>
                                                <dd class="text-[2.2vw] font-bold leading-tight text-white portrait:text-[4.6vw]" x-text="baris.nilai"></dd>
                                            </div>
                                        </template>
                                    </dl>
                                </article>
                            </template>
                            {{-- Pesan admin / konten tanpa gambar: kartu teks --}}
                            {{-- Laporan kas --}}
                            <template x-if="slide.jenis === 'kas'">
                                <article class="flex max-h-full w-full flex-col overflow-hidden rounded-[1.5vw] bg-black/40 p-[1.6vw] shadow-2xl ring-2 ring-gold-500/60 portrait:rounded-[3vw] portrait:p-[2.6vw]">
                                    @include('jam-digital.bagian.kas', ['aksenTeks' => 'text-gold-300', 'sorot' => 'bg-gold-500 text-brand-900', 'garis' => 'border-white/20'])
                                </article>
                            </template>
                            <template x-if="!slide.poster && !['jumat', 'ramadhan', 'kas'].includes(slide.jenis)">
                                <article class="max-h-full w-full overflow-hidden rounded-[1.5vw] bg-black/30 p-[1.8vw] shadow-2xl ring-1 ring-gold-500/30 portrait:rounded-[3vw] portrait:p-[4vw]">
                                    <p x-show="slide.label" x-text="slide.label"
                                       class="mb-[0.6vw] inline-block rounded-full bg-gold-500 px-[1vw] py-[0.2vw] text-[1.1vw] font-semibold uppercase tracking-wide text-brand-900 portrait:px-[3vw] portrait:text-[2.8vw]"></p>
                                    <h2 x-show="slide.judul" x-text="slide.judul" class="text-[2vw] font-bold leading-snug text-gold-300 portrait:text-[4.6vw]"></h2>
                                    <p x-show="slide.keterangan" x-text="slide.keterangan" class="mt-[0.4vw] text-[1.3vw] font-semibold text-white portrait:text-[3.2vw]"></p>
                                    <p x-text="slide.isi" class="mt-[0.6vw] line-clamp-6 text-[1.5vw] leading-relaxed text-white/90 portrait:line-clamp-5 portrait:text-[3.4vw]"></p>
                                </article>
                            </template>
                        </div>
                    </template>
                </section>
            </main>

            {{-- Baris jadwal sholat --}}
            <section :style="{ '--n-jadwal': daftar.length || 7 }" class="grid grid-cols-[repeat(var(--n-jadwal,7),minmax(0,1fr))] gap-[1vw] px-[3vw] pb-[1.5vw] portrait:grid-cols-1 portrait:gap-[0.5vh] portrait:pb-[1vh]">
                <template x-for="w in daftar" :key="w.nama">
                    <div class="rounded-[1.2vw] px-[0.5vw] py-[1vw] text-center transition portrait:flex portrait:min-h-0 portrait:items-center portrait:gap-[3vw] portrait:rounded-[2.4vw] portrait:px-[5vw] portrait:py-[0.3vh] portrait:text-left"
                         :class="{ 'bg-gold-500 text-brand-900 shadow-xl scale-105 portrait:scale-100': w.berikutnya, 'bg-black/30': !w.berikutnya }">
                        <p class="text-[1.6vw] font-semibold portrait:flex-1 portrait:text-[4.2vw]" x-text="w.label"></p>
                        <p class="text-[length:calc(3.3vw*var(--skala-jam,1))] font-bold leading-tight tabular-nums font-jam portrait:order-last portrait:text-[length:calc(5.4vw*var(--skala-jam,1))]" x-text="w.jam"></p>
                        <p class="text-[1.1vw] opacity-80 portrait:text-[2.8vw]" x-text="w.iqamah !== null ? `iqamah +${w.iqamah} {{ __('situs.jam.status.menit') }}` : ' '"></p>
                    </div>
                </template>
            </section>
        </div>
    </template>

    {{-- Bawah: teks berjalan --}}
    {{-- Ukuran ±4% tinggi layar (standar jam masjid, terbaca dari shaf belakang); durasi ikut teks agar laju geser tetap nyaman. --}}
    <footer class="overflow-hidden bg-brand-900 py-[0.7vw] text-[2.4vw] font-medium text-gold-300 portrait:py-[1vh] portrait:text-[4.8vw]" x-show="teksBerjalan.length">
        <span class="teks-berjalan" :style="`--durasi: ${Math.max(40, teksBerjalan.join('').length * 0.4)}s`">
            <span class="pr-[6vw]" x-text="teksBerjalan.join('   •   ')"></span>
            <span class="pr-[6vw]" aria-hidden="true" x-text="teksBerjalan.join('   •   ')"></span>
        </span>
    </footer>
    @else
        {{-- ===== Gaya MODERN (terang/gelap) — terpisah, desain klasik di atas tidak berubah ===== --}}
        @include('jam-digital.modern')
    @endunless

    {{-- Layar penuh saat adzan --}}
    <div x-show="fase.nama === 'adzan'" x-cloak x-transition.opacity
         class="pattern-islamic absolute inset-0 z-20 flex flex-col items-center justify-center text-center text-white">
        <p class="text-[4vw] font-bold text-gold-300 portrait:text-[7vw]" x-text="teksStatus"></p>
        <p class="mt-[1vw] text-[15vw] font-bold leading-none tabular-nums font-jam portrait:text-[26vw]" x-text="sisa"></p>
        <p class="mt-[2vw] text-[2.4vw] text-white/80 portrait:text-[5vw]">{{ __('situs.jam.status.menuju_iqamah') }}</p>
        <p class="mt-[3vw] text-[2.4vw] tabular-nums font-jam text-white/70 portrait:text-[5vw]" x-text="jamUtama + ':' + detik"></p>
    </div>

    {{-- Layar penuh saat iqamah: hanya timer mundur, sangat besar, latar polos (tanpa konten/slide/latar gambar) --}}
    <div x-show="fase.nama === 'iqamah'" x-cloak x-transition.opacity
         class="absolute inset-0 z-30 flex items-center justify-center bg-brand-900"
         role="timer" :aria-label="teksStatus + ' ' + sisa">
        <p class="text-[30vw] font-bold leading-none tabular-nums font-jam tracking-tight text-white portrait:text-[38vw]" x-text="sisa"></p>
    </div>

    {{-- Jumat: penanda masuk waktu (alarm berbunyi) + info petugas --}}
    <div x-show="fase.nama === 'jumat_tiba'" x-cloak x-transition.opacity
         class="pattern-islamic absolute inset-0 z-30 flex flex-col items-center justify-center px-[4vw] text-center text-white">
        <p class="text-[3vw] font-semibold uppercase tracking-[0.3em] text-gold-300 portrait:text-[5vw]">{{ __('situs.jam.jumat.judul') }}</p>
        <p class="mt-[1vw] text-[7vw] font-bold leading-none text-white portrait:mt-[2vh] portrait:text-[10vw] portrait:leading-tight" x-text="teksStatus"></p>
        <template x-if="petugasJumat">
            <div class="mt-[3vw] flex flex-wrap justify-center gap-[3vw] portrait:mt-[4vh] portrait:flex-col portrait:gap-[2.4vh]">
                <template x-for="baris in petugasJumat" :key="baris.label">
                    <div>
                        <p class="text-[1.4vw] uppercase tracking-wide text-gold-300 portrait:text-[3.6vw]" x-text="baris.label"></p>
                        <p class="text-[2.6vw] font-bold text-white portrait:text-[6.4vw]" x-text="baris.nilai"></p>
                    </div>
                </template>
            </div>
        </template>
        <p class="mt-[3vw] text-[2.4vw] tabular-nums font-jam text-white/70 portrait:mt-[4vh] portrait:text-[6vw]" x-text="jamUtama + ':' + detik"></p>
    </div>

    {{-- Jumat: setelah masuk waktu, layar siaga khutbah & sholat dengan hitung mundur besar
         (sisa "Lama mode siaga" di tab Sholat Jumat), tanpa bunyi. --}}
    <div x-show="fase.nama === 'khutbah'" x-cloak x-transition.opacity.duration.1000ms
         class="absolute inset-0 z-30 flex flex-col items-center justify-center bg-black px-[6vw] text-center"
         role="timer" :aria-label="teksStatus + ' ' + sisa">
        <p class="text-[3.6vw] font-bold uppercase tracking-[0.2em] text-gold-300 portrait:text-[7.5vw]" x-text="teksStatus"></p>
        <p class="mt-[0.5vw] font-jam text-[length:calc(22vw*var(--skala-jam,1))] font-bold leading-none tabular-nums tracking-tight text-white portrait:mt-[1vh] portrait:text-[length:calc(30vw*var(--skala-jam,1))]" x-text="sisa"></p>
        <p class="mt-[1.5vw] max-w-[78vw] text-[2.3vw] font-medium leading-relaxed text-white/90 portrait:mt-[2vh] portrait:max-w-[88vw] portrait:text-[4.8vw]" x-text="jumat.pesanKhutbah"></p>
        <template x-if="petugasJumat">
            <p class="mt-[1.5vw] text-[1.7vw] text-gold-300 portrait:mt-[2vh] portrait:text-[3.8vw]" x-text="petugasJumat.filter((b) => b.label !== label.tema).map((b) => b.label + ': ' + b.nilai).join('   •   ')"></p>
        </template>
        <p class="mt-[1.5vw] text-[2.4vw] font-semibold tabular-nums font-jam text-white/70 portrait:mt-[2vh] portrait:text-[6vw]" x-text="jamUtama"></p>
    </div>

    {{-- Layar redup terjadwal (tab "Layar redup"): lapisan hitam di atas tampilan normal; 100 = hitam + jam kecil.
         pointer-events-none agar klik/remote (mis. mengaktifkan suara) tetap sampai. --}}
    <div x-show="tingkatRedup > 0" x-cloak x-transition.opacity.duration.2000ms
         class="pointer-events-none fixed inset-0 z-[35] flex items-center justify-center"
         :style="{ backgroundColor: `rgba(0, 0, 0, ${tingkatRedup / 100})` }">
        <p x-show="tingkatRedup >= 100" class="font-jam text-[6vw] font-bold tabular-nums text-white/35 portrait:text-[14vw]" x-text="jamUtama"></p>
    </div>

    {{-- Layar redup saat sholat berlangsung --}}
    <div x-show="fase.nama === 'sholat'" x-cloak x-transition.opacity.duration.1000ms
         class="absolute inset-0 z-30 flex flex-col items-center justify-center bg-black text-center">
        <p class="text-[3.5vw] font-semibold text-white/60 portrait:text-[8vw]">{{ __('situs.jam.status.sholat') }}</p>
        <p class="mt-[1vw] text-[2vw] text-white/40 portrait:mt-[1.5vh] portrait:text-[5vw]">{{ __('situs.jam.status.shaf') }}</p>
        <p class="mt-[3vw] text-[5vw] font-bold tabular-nums font-jam text-white/30 portrait:mt-[5vh] portrait:text-[14vw]" x-text="jamUtama"></p>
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
