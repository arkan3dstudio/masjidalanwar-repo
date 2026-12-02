{{-- Desain 1 — Bilah: slide kiri, jam kanan, satu bilah jadwal di bawah. --}}
@include('jam-digital.bagian.kepala')

<main class="relative z-10 grid min-h-0 flex-1 grid-cols-12 items-center gap-[2vw] px-[3vw] py-[1vw] portrait:flex portrait:flex-none portrait:flex-col portrait:items-stretch portrait:gap-[1.2vh] portrait:py-[1.2vh]">
    <section class="col-span-5 row-start-1 h-[48vh] portrait:order-2 portrait:h-[18vh]">
        @include('jam-digital.bagian.slide')
    </section>
    <section class="col-span-7 col-start-6 row-start-1 flex flex-col gap-[1.4vw] portrait:order-1 portrait:gap-[1.2vh]">
        @include('jam-digital.bagian.jam', ['ukuran' => 13.8])
        @include('jam-digital.bagian.status')
    </section>
</main>

@include('jam-digital.bagian.jadwal', ['model' => 'bilah'])
@include('jam-digital.bagian.teks-berjalan')
