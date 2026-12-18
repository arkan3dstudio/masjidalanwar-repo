{{-- Teks berjalan (fitur Klasik) dengan label "Info Masjid". $kelasBilah: gaya bilah (bawaan = kartu bulat).
     Teks ±4% tinggi layar (standar jam masjid); durasi ikut panjang teks agar laju geser tetap nyaman. --}}
<footer class="relative z-10 flex items-center overflow-hidden {{ $kelasBilah ?? 'mx-[3vw] mb-[1.2vw] rounded-full '.$kartu.' portrait:mb-[1.6vh] portrait:rounded-[3vw]' }}" x-show="teksBerjalan.length">
    <span class="z-10 flex shrink-0 items-center gap-[0.6vw] rounded-full px-[1.4vw] py-[0.5vw] text-[1.6vw] font-semibold {{ $sorot }} portrait:gap-[2vw] portrait:px-[3vw] portrait:py-[1vh] portrait:text-[3.8vw]">
        <svg class="size-[2vw] portrait:size-[4.8vw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5ZM15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13" /></svg>
        {{ __('situs.jam.info_masjid') }}
    </span>
    <div class="min-w-0 flex-1 overflow-hidden py-[0.45vw] text-[2.2vw] font-medium portrait:py-[0.8vh] portrait:text-[4.6vw]">
        <span class="teks-berjalan" :style="`--durasi: ${Math.max(40, teksBerjalan.join('').length * 0.4)}s`">
            <span class="pr-[6vw]" x-text="teksBerjalan.join('   •   ')"></span>
            <span class="pr-[6vw]" aria-hidden="true" x-text="teksBerjalan.join('   •   ')"></span>
        </span>
    </div>
</footer>
