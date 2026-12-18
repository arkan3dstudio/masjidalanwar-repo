{{--
    AREA SLIDE — fitur Klasik yang sama (slidesTampil/indeksSlide): poster konten & QRIS (utuh), pesan admin,
    konten teks, kartu baris (petugas Jumat / Ramadhan), laporan kas. Crossfade di tempat. $kartuSlide: gaya kartu teks (bawaan = $kartu).
--}}
@php($kartuSlide = $kartuSlide ?? $kartu)
<div class="relative grid size-full grid-cols-[100%] grid-rows-[100%] place-items-center overflow-hidden">
    <template x-for="(slide, i) in slidesTampil" :key="i">
        <div x-show="indeksSlide === i"
             x-transition:enter="transition-opacity duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity duration-700" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="relative flex size-full items-center justify-center [grid-area:1/1]">
            <template x-if="slide.poster">
                <img :src="slide.gambar" :alt="slide.judul ?? ''" decoding="async"
                     class="max-h-full w-auto max-w-full rounded-[1.2vw] object-contain shadow-2xl ring-1 ring-black/10">
            </template>
            <template x-if="slide.jenis === 'jumat' || slide.jenis === 'ramadhan'">
                {{-- Baris 2 × 2 agar muat di area slide yang pendek (mis. Desain 5 & 6); portrait: label & nilai sebaris. --}}
                <article class="max-h-full w-full overflow-hidden rounded-[1.5vw] p-[1.4vw] ring-2 ring-gold-500 {{ $kartuSlide }} portrait:rounded-[2.4vw] portrait:p-[2.4vw]">
                    <p class="mb-[0.8vw] inline-block rounded-full px-[1.1vw] py-[0.25vw] text-[1.2vw] font-bold uppercase tracking-wide {{ $sorot }} portrait:mb-[1.2vw] portrait:px-[2.4vw] portrait:text-[2.4vw]" x-text="slide.judul"></p>
                    <dl class="grid grid-cols-2 gap-x-[1.6vw] gap-y-[0.7vw] portrait:gap-x-[3vw] portrait:gap-y-[1vw]">
                        <template x-for="baris in slide.baris" :key="baris.label">
                            <div class="min-w-0">
                                <dt class="text-[1vw] uppercase tracking-wide {{ $aksenTeks }} portrait:text-[2.1vw]" x-text="baris.label"></dt>
                                <dd class="text-[1.8vw] font-bold leading-tight portrait:text-[3.4vw]" x-text="baris.nilai"></dd>
                            </div>
                        </template>
                    </dl>
                </article>
            </template>
            <template x-if="slide.jenis === 'kas'">
                <article class="flex max-h-full w-full flex-col overflow-hidden rounded-[1.5vw] p-[1.6vw] ring-2 ring-gold-500 {{ $kartuSlide }}">
                    @include('jam-digital.bagian.kas', ['garis' => $gelap ? 'border-white/20' : 'border-black/10'])
                </article>
            </template>
            <template x-if="!slide.poster && !['jumat', 'ramadhan', 'kas'].includes(slide.jenis)">
                <article class="max-h-full w-full overflow-hidden rounded-[1.5vw] p-[1.8vw] {{ $kartuSlide }}">
                    <p x-show="slide.label" x-text="slide.label"
                       class="mb-[0.6vw] inline-block rounded-full px-[1vw] py-[0.2vw] text-[1.1vw] font-semibold uppercase tracking-wide {{ $sorot }}"></p>
                    <h2 x-show="slide.judul" x-text="slide.judul" class="text-[2vw] font-bold leading-snug {{ $aksenTeks }}"></h2>
                    <p x-show="slide.keterangan" x-text="slide.keterangan" class="mt-[0.4vw] text-[1.3vw] font-semibold"></p>
                    <p x-text="slide.isi" class="mt-[0.6vw] line-clamp-6 text-[1.5vw] leading-relaxed opacity-90 portrait:line-clamp-3"></p>
                </article>
            </template>
        </div>
    </template>
</div>
