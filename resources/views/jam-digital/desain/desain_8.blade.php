{{-- Desain 8 — Ubin (bento): petak jam, petak hitung mundur, petak slide (tinggi 2 baris), petak jadwal 4×2.
     Portrait: petak bertumpuk, jadwal 2 kolom. --}}
@include('jam-digital.bagian.kepala')

<main class="relative z-10 grid min-h-0 flex-1 grid-cols-12 grid-rows-2 gap-[1vw] px-[3vw] py-[1vw] portrait:flex portrait:flex-col portrait:gap-[1vh] portrait:py-[1.2vh]">
    <section class="col-span-5 flex flex-col justify-center rounded-[1.6vw] p-[1.4vw] {{ $kartu }} portrait:rounded-[3vw] portrait:p-[3vw]">
        @include('jam-digital.bagian.jam', ['ukuran' => 9, 'ukuranPortrait' => 20])
    </section>
    <section class="col-span-3 flex flex-col justify-center">
        @include('jam-digital.bagian.mundur', ['model' => 'padat'])
    </section>
    <section class="col-span-4 row-span-2 rounded-[1.6vw] p-[0.8vw] {{ $kartu }} portrait:h-[18vh] portrait:rounded-[3vw]">
        @include('jam-digital.bagian.slide')
    </section>
    @include('jam-digital.bagian.jadwal', ['model' => 'ubin', 'kelas' => 'col-span-8'])
</main>

@include('jam-digital.bagian.teks-berjalan')
