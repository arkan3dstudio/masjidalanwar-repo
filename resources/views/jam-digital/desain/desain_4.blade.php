{{-- Desain 4 — Bingkai Emas: bingkai ganda emas mengelilingi layar, ornamen sudut, slide kiri, jam tengah,
     kartu hitung mundur Jam:Menit:Detik kanan, bilah jadwal. --}}
<div class="pointer-events-none absolute inset-[0.9vw] rounded-[1.6vw] border-[0.22vw] border-gold-500" aria-hidden="true"></div>
<div class="pointer-events-none absolute inset-[1.5vw] rounded-[1.2vw] border border-gold-500 opacity-50" aria-hidden="true"></div>
@foreach (['left-[0.4vw] top-[0.4vw]', 'right-[0.4vw] top-[0.4vw] rotate-90', 'bottom-[0.4vw] right-[0.4vw] rotate-180', 'bottom-[0.4vw] left-[0.4vw] -rotate-90'] as $posisi)
    <svg class="pointer-events-none absolute {{ $posisi }} size-[6vw] text-gold-500 portrait:size-[12vw]" viewBox="0 0 60 60" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <path d="M4 40V12a8 8 0 0 1 8-8h28" /><path d="M10 34V18a8 8 0 0 1 8-8h16" opacity=".6" /><circle cx="12" cy="12" r="3" fill="currentColor" />
    </svg>
@endforeach

<div class="relative z-10 flex min-h-0 flex-1 flex-col px-[1.2vw] pb-[1vw] portrait:px-[2vw]">
    @include('jam-digital.bagian.kepala')
    <main class="grid min-h-0 flex-1 grid-cols-12 items-center gap-[2vw] px-[3vw] py-[1vw] portrait:flex portrait:flex-none portrait:flex-col portrait:items-stretch portrait:gap-[1.2vh] portrait:py-[1.2vh]">
        <section class="col-span-4 row-start-1 h-[46vh] portrait:order-3 portrait:h-[18vh]">
            @include('jam-digital.bagian.slide')
        </section>
        <section class="col-span-5 col-start-5 row-start-1 portrait:order-1">
            @include('jam-digital.bagian.jam', ['ukuran' => 9.6, 'tengah' => true])
        </section>
        <section class="col-span-3 col-start-10 row-start-1 portrait:order-2">
            @include('jam-digital.bagian.mundur', ['model' => 'padat'])
        </section>
    </main>
    @include('jam-digital.bagian.jadwal', ['model' => 'bilah'])
    @include('jam-digital.bagian.teks-berjalan', ['kelasBilah' => 'mx-[3vw] mb-[0.6vw] rounded-full border border-gold-500 '.$kartu.' portrait:rounded-[3vw]'])
</div>
