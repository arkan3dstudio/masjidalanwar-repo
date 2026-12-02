{{-- Desain 3 — Kaca: kartu kaca transparan (buram lewat pengaturan Latar), jam di tengah atas,
     slide melebar di tengah, jadwal berbentuk kapsul. --}}
@php
    $kartu = 'bg-white/15 ring-1 ring-white/30 shadow-lg';
    $kartuPortrait = 'portrait:bg-white/15 portrait:ring-1 portrait:ring-white/30 portrait:shadow-lg';
@endphp
@include('jam-digital.bagian.kepala')

<main class="relative z-10 flex min-h-0 flex-1 flex-col items-center gap-[1.2vw] px-[3vw] py-[1vw] portrait:flex-none portrait:gap-[1.2vh] portrait:py-[1.2vh]">
    <div class="flex items-center gap-[2.4vw] portrait:flex-col portrait:gap-[1.2vh]">
        @include('jam-digital.bagian.jam', ['ukuran' => 12, 'tengah' => true])
        @include('jam-digital.bagian.status', ['kelas' => 'self-center'])
    </div>
    <section class="min-h-0 w-[64vw] flex-1 rounded-[1.8vw] p-[0.8vw] {{ $kartu }} portrait:h-[18vh] portrait:w-full portrait:flex-none">
        @include('jam-digital.bagian.slide', ['kartuSlide' => 'bg-black/25'])
    </section>
</main>

@include('jam-digital.bagian.jadwal', ['model' => 'pil'])
@include('jam-digital.bagian.teks-berjalan')
