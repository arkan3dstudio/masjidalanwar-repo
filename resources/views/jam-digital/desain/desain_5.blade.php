{{-- Desain 5 — Lengkung: jam di dalam kartu (kiri), slide di dalam bingkai berbentuk kubah (kanan
     ), jadwal berupa kartu berpuncak lengkung. Portrait: kubah di atas, jadwal berujung bulat. --}}
@include('jam-digital.bagian.kepala')

<main class="relative z-10 grid min-h-0 flex-1 grid-cols-12 items-center gap-[2vw] px-[3vw] py-[1vw] portrait:flex portrait:flex-none portrait:flex-col portrait:items-stretch portrait:gap-[1.2vh] portrait:py-[1.2vh]">
    <section class="col-span-7 row-start-1 flex flex-col gap-[1.4vw] portrait:order-2 portrait:gap-[1.2vh]">
        <div class="rounded-[2vw] p-[1.8vw] {{ $kartu }} portrait:rounded-[4vw] portrait:p-[3vw]">
            @include('jam-digital.bagian.jam', ['ukuran' => 12.8, 'ukuranPortrait' => 20])
        </div>
        @include('jam-digital.bagian.status')
    </section>
    <section class="col-span-5 col-start-8 row-start-1 h-[50vh] portrait:order-1 portrait:h-[20vh]">
        <div class="relative size-full overflow-hidden rounded-b-[1.6vw] rounded-t-[14vw] shadow-2xl ring-[0.4vw] ring-gold-500 {{ $kartu }} portrait:rounded-b-[3vw] portrait:rounded-t-[40vw]">
            <div class="absolute inset-0 px-[1.6vw] pb-[1.4vw] pt-[5vw] portrait:px-[4vw] portrait:pt-[6vh]">
                @include('jam-digital.bagian.slide')
            </div>
        </div>
    </section>
</main>

@include('jam-digital.bagian.jadwal', ['model' => 'lengkung'])
@include('jam-digital.bagian.teks-berjalan')
