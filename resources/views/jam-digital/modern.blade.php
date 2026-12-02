{{--
    DESAIN 1–10 layar Jam Digital (tata letak dari mockup). Semua fitur Klasik tetap: area slide yang sama
    (poster, pesan, konten teks, petugas Jumat, QRIS), Tema warna, font, gambar Latar, status hitung mundur,
    teks berjalan. Klasik (bawaan) ada di jam-digital.blade.php dan tidak berubah.
    File ini menyiapkan kelas bersama lalu memuat jam-digital/desain/{desain_N}.blade.php;
    komponen bersama ada di jam-digital/bagian/*. Warna: --color-brand-800/900, --color-gold-300/500 + --jam-latar/--jam-teks.
--}}
@php
    $d = $gaya['desain'];
    $gelap = $d['gelap'];
    $kartu = $gelap ? 'bg-white/10 ring-1 ring-white/15' : 'bg-white/90 shadow-lg ring-1 ring-black/5';
    // Ditulis lengkap (bukan dirakit) agar terbaca Tailwind saat build.
    $kartuPortrait = $gelap ? 'portrait:bg-white/10 portrait:ring-1 portrait:ring-white/15' : 'portrait:bg-white/90 portrait:shadow-lg portrait:ring-1 portrait:ring-black/5';
    $aksenTeks = $gelap ? 'text-gold-300' : 'text-brand-800';
    $sorot = $d['sorot'] === 'aksen' ? ($gelap ? 'bg-gold-500 text-brand-900' : 'bg-gold-500 text-white') : 'bg-brand-800 text-white';
@endphp

@include('jam-digital.bagian.foto', ['lapisan' => $gaya['lapisan']])
@include('jam-digital.desain.'.$gaya['gaya'])

<template x-if="!adaJadwal">
    <div class="absolute inset-x-0 bottom-[10vw] z-20 text-center text-[2.4vw] opacity-80">{{ __('situs.jam.belum_ada') }}</div>
</template>
