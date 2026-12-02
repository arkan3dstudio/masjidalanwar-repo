{{-- Desain 6 — Simetris: kepala rata tengah, jam raksasa di tengah, slide di tengah diapit kartu hitung mundur
     (kiri) dan kartu "waktu berikutnya" (kanan), jadwal kapsul. --}}
@include('jam-digital.bagian.kepala', ['rata' => 'tengah'])

<main class="relative z-10 flex min-h-0 flex-1 flex-col items-center gap-[1vw] px-[3vw] pb-[0.6vw] pt-[1.4vw] portrait:flex-none portrait:gap-[1.2vh] portrait:py-[1.2vh]">
    @include('jam-digital.bagian.jam', ['ukuran' => 12, 'tengah' => true])
    <div class="grid min-h-0 w-full flex-1 grid-cols-12 items-center gap-[2vw] portrait:flex portrait:flex-col portrait:items-stretch portrait:gap-[1.2vh]">
        <section class="col-span-3 portrait:order-1">
            @include('jam-digital.bagian.mundur', ['model' => 'emas'])
        </section>
        <section class="col-span-6 h-full max-h-[30vh] portrait:order-3 portrait:h-[18vh] portrait:max-h-none">
            @include('jam-digital.bagian.slide')
        </section>
        <section class="col-span-3 portrait:hidden">
            <div class="rounded-[1.4vw] p-[1.4vw] text-center {{ $kartu }}">
                <p class="text-[1.2vw] uppercase tracking-[0.2em] opacity-60">{{ __('situs.jam.berikutnya') }}</p>
                <p class="mt-[0.4vw] text-[2.4vw] font-bold {{ $aksenTeks }}" x-text="(daftar.find((w) => w.berikutnya) || {}).label"></p>
                <p class="font-jam text-[3.6vw] font-bold leading-none tabular-nums" x-text="(daftar.find((w) => w.berikutnya) || {}).jam"></p>
            </div>
        </section>
    </div>
</main>

@include('jam-digital.bagian.jadwal', ['model' => 'pil'])
@include('jam-digital.bagian.teks-berjalan')
