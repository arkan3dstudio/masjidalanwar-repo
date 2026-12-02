{{-- Desain 7 — Malam Garis: latar gelap dari warna tema, semua kartu hanya bergaris tepi emas (outline),
     ornamen lengkung, slide kanan, bilah jadwal bergaris. --}}
@php
    $kartu = 'border-2 border-gold-500 bg-black/15';
    $kartuPortrait = 'portrait:border-2 portrait:border-gold-500 portrait:bg-black/15';
@endphp
<svg class="pointer-events-none absolute left-0 top-[8vw] h-[30vw] w-[11vw] text-gold-500 opacity-30 portrait:hidden" viewBox="0 0 100 260" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
    <path d="M6 260V90C6 45 30 18 50 6c20 12 44 39 44 84v170" />
    <path d="M16 260V95c0-38 18-62 34-74 16 12 34 36 34 74v165" opacity=".6" />
    <path d="M50 6v-6M30 70l20-20 20 20M30 120l20-20 20 20M30 170l20-20 20 20" opacity=".5" />
</svg>
@include('jam-digital.bagian.kepala')

<main class="relative z-10 grid min-h-0 flex-1 grid-cols-12 items-center gap-[2vw] px-[3vw] py-[1vw] portrait:flex portrait:flex-none portrait:flex-col portrait:items-stretch portrait:gap-[1.2vh] portrait:py-[1.2vh]">
    <section class="col-span-7 row-start-1 flex flex-col gap-[1.4vw] pl-[4vw] portrait:order-1 portrait:gap-[1.2vh] portrait:pl-0">
        @include('jam-digital.bagian.jam', ['ukuran' => 13])
        @include('jam-digital.bagian.status')
    </section>
    <section class="col-span-5 col-start-8 row-start-1 h-[48vh] portrait:order-2 portrait:h-[18vh]">
        @include('jam-digital.bagian.slide')
    </section>
</main>

@include('jam-digital.bagian.jadwal', ['model' => 'bilah'])
@include('jam-digital.bagian.teks-berjalan')
