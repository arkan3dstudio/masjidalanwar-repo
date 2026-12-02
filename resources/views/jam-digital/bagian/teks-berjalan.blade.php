{{-- Teks berjalan (fitur Klasik) dengan label "Info Masjid". $kelasBilah: gaya bilah (bawaan = kartu bulat). --}}
<footer class="relative z-10 flex items-center overflow-hidden {{ $kelasBilah ?? 'mx-[3vw] mb-[1.2vw] rounded-full '.$kartu.' portrait:mb-[1.6vh] portrait:rounded-[3vw]' }}" x-show="teksBerjalan.length">
    <span class="z-10 flex shrink-0 items-center gap-[0.6vw] rounded-full px-[1.4vw] py-[0.55vw] text-[1.35vw] font-semibold {{ $sorot }} portrait:gap-[2vw] portrait:px-[3vw] portrait:py-[1vh] portrait:text-[3.4vw]">
        <svg class="size-[1.8vw] portrait:size-[4.6vw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5ZM15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13" /></svg>
        {{ __('situs.jam.info_masjid') }}
    </span>
    <div class="min-w-0 flex-1 overflow-hidden py-[0.55vw] text-[1.55vw] portrait:py-[1vh] portrait:text-[3.8vw]">
        <span class="teks-berjalan" :style="`--durasi: ${Math.max(30, teksBerjalan.join('').length * 0.3)}s`">
            <span class="pr-[6vw]" x-text="teksBerjalan.join('   •   ')"></span>
            <span class="pr-[6vw]" aria-hidden="true" x-text="teksBerjalan.join('   •   ')"></span>
        </span>
    </div>
</footer>
