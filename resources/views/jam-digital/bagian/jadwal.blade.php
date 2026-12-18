{{--
    5–7 waktu sholat (Imsak/Terbit bisa disembunyikan admin; fitur Klasik: sorotan waktu berikutnya, info iqamah), tanpa ikon agar angka besar, dalam beberapa model:
    bilah (satu bilah) | kotak (kotak terpisah) | pil (kapsul ringkas) | lengkung (kartu berpuncak kubah) |
    daftar (baris tegak, untuk panel samping) | garis (garis waktu + progres hari ini) | ubin (petak 4×2).
    Portrait: baris tegak rata tinggi (garis: dengan garis tegak; ubin: 2 kolom).
    $kelas: margin/posisi wadah; $kartuSel / $sorotSel: gaya sel biasa / sel aktif (bawaan $kartu / $sorot).
--}}
@php
    $model = $model ?? 'bilah';
    $kartuSel = $kartuSel ?? $kartu;
    $sorotSel = $sorotSel ?? $sorot;
    $sel = $model === 'bilah' ? $kartuPortrait : $kartuSel;
    $ringkas = $ringkas ?? false; // sel sempit (mis. desain 10): angka lebih kecil, tanpa info iqamah
    // Jumlah kolom/baris = jumlah waktu yang tampil (5–7; Imsak muncul lagi saat Ramadhan), lewat
    // variabel CSS --n-jadwal (diisi Alpine) dan --n-ubin (= setengahnya, dibulatkan ke atas).
    $kolom = 'grid-cols-[repeat(var(--n-jadwal,7),minmax(0,1fr))]';
    $baris = 'grid-rows-[repeat(var(--n-jadwal,7),minmax(0,1fr))]';
    $barisPortrait = 'portrait:grid-rows-[repeat(var(--n-jadwal,7),minmax(0,1fr))]';
    $ubin = 'grid-cols-[repeat(var(--n-ubin,4),minmax(0,1fr))] grid-rows-2';
    $variabel = "{ '--n-jadwal': daftar.length || 7, '--n-ubin': Math.ceil((daftar.length || 7) / 2) }";
@endphp

@if ($model === 'garis')
    <section :style="{{ $variabel }}" class="relative z-10 {{ $kelas ?? 'mx-[3vw] mb-[1vw]' }} rounded-[1.6vw] px-[1vw] pb-[0.8vw] pt-[1vw] {{ $kartu }} portrait:min-h-0 portrait:flex-1 portrait:px-[4vw] portrait:py-[1vh]">
        {{-- Garis + progres (landscape: mendatar; portrait: tegak) --}}
        <div class="absolute top-[4.4vw] h-[0.45vw] rounded-full bg-black/10 portrait:hidden"
             :style="{ left: `${50 / (daftar.length || 7)}%`, right: `${50 / (daftar.length || 7)}%` }">
            <div class="h-full rounded-full bg-gold-500" :style="`width: ${progresGaris}%`"></div>
        </div>
        <div class="absolute bottom-[4%] left-[7.3vw] top-[4%] hidden w-[1vw] rounded-full bg-black/10 portrait:block">
            <div class="w-full rounded-full bg-gold-500" :style="`height: ${progresGaris}%`"></div>
        </div>
        <div class="relative grid {{ $kolom }} portrait:h-full portrait:grid-cols-1 {{ $barisPortrait }}">
            <template x-for="w in daftar" :key="w.nama">
                <div class="flex flex-col items-center text-center portrait:flex-row portrait:gap-[4vw] portrait:text-left">
                    <p class="flex h-[2.4vw] items-center text-[1.5vw] font-semibold portrait:order-2 portrait:h-auto portrait:flex-1 portrait:text-[3.8vw]" x-text="w.label"></p>
                    <span class="my-[0.5vw] flex size-[1.8vw] items-center justify-center rounded-full ring-[0.3vw] ring-white portrait:order-1 portrait:my-0 portrait:ml-[2vw] portrait:size-[5vw]"
                          :class="w.berikutnya ? 'bg-gold-500 scale-125' : @js($gelap ? 'bg-white/40' : 'bg-brand-800')"></span>
                    <p class="font-jam text-[length:calc(3.2vw*var(--skala-jam,1))] font-bold leading-tight tabular-nums portrait:order-3 portrait:text-[length:calc(5.2vw*var(--skala-jam,1))] portrait:leading-none"
                       :class="w.berikutnya ? @js($aksenTeks) : ''" x-text="w.jam"></p>
                    <p class="text-[0.9vw] opacity-70 portrait:hidden" x-text="w.iqamah !== null ? `iqamah +${w.iqamah} {{ __('situs.jam.status.menit') }}` : ' '"></p>
                </div>
            </template>
        </div>
    </section>
@else
    <section :style="{{ $variabel }}" @class([
        'relative z-10 grid',
        $kelas ?? 'mx-[3vw] mb-[1vw]',
        'portrait:min-h-0 portrait:flex-1 portrait:gap-[0.6vh]',
        $kolom.' portrait:grid-cols-1 '.$barisPortrait => in_array($model, ['bilah', 'kotak', 'pil', 'lengkung'], true),
        'gap-[0.4vw] rounded-[1.6vw] p-[0.5vw] portrait:rounded-none portrait:bg-transparent portrait:p-0 portrait:shadow-none portrait:ring-0 '.$kartu => $model === 'bilah',
        'gap-[0.8vw]' => in_array($model, ['kotak', 'lengkung'], true),
        'gap-[0.6vw]' => $model === 'pil',
        $baris.' gap-[0.6vw]' => $model === 'daftar',
        $ubin.' gap-[0.8vw] portrait:grid-cols-1 '.$barisPortrait => $model === 'ubin',
    ])>
        <template x-for="w in daftar" :key="w.nama">
            <div @class([
                    'transition portrait:flex portrait:min-h-0 portrait:items-center portrait:justify-between portrait:px-[4vw] portrait:py-0 portrait:text-left',
                    'rounded-[1.2vw] px-[0.4vw] py-[0.8vw] text-center portrait:rounded-[2.4vw]' => in_array($model, ['bilah', 'kotak'], true),
                    'flex items-center justify-between gap-[0.3vw] rounded-full px-[0.9vw] py-[0.7vw] portrait:rounded-full' => $model === 'pil',
                    'rounded-b-[1.2vw] rounded-t-[5vw] px-[0.4vw] pb-[0.8vw] pt-[1.6vw] text-center portrait:rounded-l-full portrait:rounded-r-[2.4vw]' => $model === 'lengkung',
                    'flex items-center justify-between rounded-[1vw] px-[1.4vw] portrait:rounded-[2.4vw]' => $model === 'daftar',
                    'flex flex-col justify-center rounded-[1.2vw] px-[1vw] py-[0.6vw] portrait:flex-row portrait:rounded-[2.4vw]' => $model === 'ubin',
                ])
                 :class="w.berikutnya ? @js($sorotSel.' shadow-xl'.(in_array($model, ['bilah', 'kotak', 'lengkung'], true) ? ' scale-105 portrait:scale-100' : '')) : @js($sel)">
                <p @class(['truncate font-semibold portrait:text-[3.8vw]', 'text-[1.5vw]' => $model !== 'pil' && ! $ringkas, 'text-[1.1vw]' => $model === 'pil' || $ringkas])
                   x-text="w.label"></p>
                <div>
                    <p @class([
                        'font-jam font-bold leading-tight tabular-nums portrait:text-[length:calc(5.2vw*var(--skala-jam,1))] portrait:leading-none',
                        'text-[length:calc(3.4vw*var(--skala-jam,1))]' => in_array($model, ['bilah', 'kotak', 'lengkung'], true) && ! $ringkas,
                        'text-[length:calc(3.8vw*var(--skala-jam,1))]' => $model === 'ubin',
                        'text-[length:calc(2.6vw*var(--skala-jam,1))]' => $ringkas,
                        'text-[length:calc(2vw*var(--skala-jam,1))]' => $model === 'pil',
                        'text-[length:calc(3vw*var(--skala-jam,1))]' => $model === 'daftar',
                    ]) x-text="w.jam"></p>
                    @if (in_array($model, ['bilah', 'kotak', 'lengkung'], true) && ! $ringkas)
                        <p class="text-[0.95vw] opacity-70 portrait:hidden" x-text="w.iqamah !== null ? `iqamah +${w.iqamah} {{ __('situs.jam.status.menit') }}` : ' '"></p>
                    @endif
                </div>
            </div>
        </template>
    </section>
@endif
