{{--
    AREA SLIDE — fitur Klasik yang sama (slidesTampil/indeksSlide): poster konten & QRIS (utuh), pesan admin,
    konten teks, kartu petugas Jumat. Crossfade di tempat. $kartuSlide: gaya kartu teks (bawaan = $kartu).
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
            <template x-if="slide.jenis === 'jumat'">
                <article class="w-full rounded-[1.5vw] p-[2vw] ring-2 ring-gold-500 {{ $kartuSlide }}">
                    <p class="mb-[1vw] inline-block rounded-full px-[1.2vw] py-[0.3vw] text-[1.3vw] font-bold uppercase tracking-wide {{ $sorot }}" x-text="label.jumat_judul"></p>
                    <dl class="space-y-[0.9vw]">
                        <template x-for="baris in slide.petugas" :key="baris.label">
                            <div>
                                <dt class="text-[1.2vw] uppercase tracking-wide {{ $aksenTeks }}" x-text="baris.label"></dt>
                                <dd class="text-[2.1vw] font-bold leading-tight" x-text="baris.nilai"></dd>
                            </div>
                        </template>
                    </dl>
                </article>
            </template>
            <template x-if="!slide.poster && slide.jenis !== 'jumat'">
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
