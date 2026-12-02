{{-- Desain 10 — Belah: panel warna penuh di kiri (kepala, jam, hitung mundur), kanan = slide,
     jadwal kotak dan teks berjalan. Portrait: panel di atas. --}}
<div class="relative z-10 flex min-h-0 flex-1 portrait:flex-col">
    <aside class="flex w-[33vw] shrink-0 flex-col justify-between gap-[1.4vw] bg-brand-900 px-[2.4vw] py-[2vw] text-white shadow-2xl portrait:w-full portrait:gap-[1.2vh] portrait:px-[4vw] portrait:py-[2vh]">
        @include('jam-digital.bagian.kepala', ['rata' => 'tumpuk', 'kartu' => 'bg-white/10 ring-1 ring-white/15', 'aksenTeks' => 'text-gold-300'])
        @include('jam-digital.bagian.jam', ['ukuran' => 7.2, 'aksenTeks' => 'text-gold-300'])
        @include('jam-digital.bagian.mundur', ['model' => 'emas'])
    </aside>
    <div class="relative flex min-w-0 flex-1 flex-col portrait:min-h-0">
        <section class="relative min-h-0 flex-1 p-[2vw] portrait:h-[18vh] portrait:flex-none portrait:p-[1.4vh]">
            @include('jam-digital.bagian.slide')
        </section>
        @include('jam-digital.bagian.jadwal', ['model' => 'kotak', 'ringkas' => true, 'kelas' => 'mx-[2vw] mb-[1vw] portrait:mx-[3vw]'])
        @include('jam-digital.bagian.teks-berjalan', ['kelasBilah' => 'relative mx-[2vw] mb-[1.2vw] rounded-full '.$kartu.' portrait:mx-[3vw] portrait:rounded-[3vw]'])
    </div>
</div>
