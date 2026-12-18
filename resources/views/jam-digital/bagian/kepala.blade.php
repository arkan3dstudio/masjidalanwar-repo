{{-- Kepala: logo + nama + subjudul | kalender (nama/subjudul boleh menyempit & turun baris agar kalender tidak terdorong keluar). $rata: 'antara' (bawaan) | 'tengah' | 'tumpuk' (di dalam panel). --}}
@php($rata = $rata ?? 'antara')
<header @class([
    'relative z-10 flex items-center gap-[2vw] portrait:flex-col portrait:gap-[1.2vh] portrait:text-center',
    'justify-between px-[3vw] pt-[1.8vw] portrait:pt-[2.4vh]' => $rata === 'antara',
    'justify-center gap-[2vw] px-[3vw] pt-[1.4vw] portrait:pt-[2.4vh]' => $rata === 'tengah',
    'flex-col items-start gap-[1.2vw] portrait:items-center' => $rata === 'tumpuk',
])>
    <div class="flex min-w-0 items-center gap-[1.3vw] portrait:flex-col portrait:gap-[1vh]">
        @if ($logo)
            <span class="flex size-[5.4vw] shrink-0 items-center justify-center rounded-full bg-white p-[0.75vw] shadow-lg ring-1 ring-black/5 portrait:size-[11vw] portrait:p-[1.6vw]">
                <img src="{{ $logo }}" alt="" class="size-full object-contain">
            </span>
        @endif
        <div class="min-w-0 leading-tight">
            <h1 class="text-[2.6vw] font-bold portrait:text-[5.4vw]">{{ $namaMasjid }}</h1>
            @if ($subjudul)
                <p class="mt-[0.2vw] text-[1.4vw] opacity-70 portrait:text-[3vw]">{{ $subjudul }}</p>
            @endif
        </div>
    </div>
    <div @class(['flex shrink-0 items-center gap-[1vw] rounded-[1vw] px-[1.4vw] py-[0.8vw] portrait:gap-[2.4vw] portrait:rounded-[3vw] portrait:px-[3.6vw] portrait:py-[0.7vh]', $kartu => $rata !== 'tumpuk', 'px-0 py-0' => $rata === 'tumpuk'])>
        <svg class="size-[2.4vw] shrink-0 {{ $aksenTeks }} portrait:size-[6vw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16.5" rx="2.5" /><path d="M8 2.5v4M16 2.5v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17.5h.01M12 17.5h.01" /></svg>
        <div @class(['leading-tight portrait:text-left', 'text-right' => $rata === 'antara', 'text-left' => $rata !== 'antara'])>
            <p class="text-[1.55vw] font-semibold portrait:text-[3.4vw]" x-text="tanggalMasehi"></p>
            <p class="text-[1.35vw] {{ $aksenTeks }} portrait:text-[3vw]" x-text="tanggalHijriah"></p>
        </div>
    </div>
</header>
