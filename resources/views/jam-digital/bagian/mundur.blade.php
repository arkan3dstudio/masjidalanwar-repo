{{-- Kartu hitung mundur Jam : Menit : Detik. $model: 'padat' (kotak putih) | 'emas' (angka emas) | 'garis' (tepi emas, transparan). --}}
@php($model = $model ?? 'padat')
<div @class([
    'rounded-[1.4vw] p-[1.4vw] shadow-xl portrait:rounded-[3vw] portrait:p-[2.2vw]',
    'bg-brand-800 text-white' => $model === 'padat',
    'bg-brand-900 text-white ring-2 ring-gold-500' => $model === 'emas',
    'border-2 border-gold-500 shadow-none' => $model === 'garis',
])>
    <div class="flex items-center gap-[0.8vw] portrait:justify-center portrait:gap-[2vw]">
        <svg class="size-[2.2vw] shrink-0 text-gold-300 portrait:size-[6vw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13.5" r="7.5" /><path d="M12 9.5v4l2.5 2M9.5 2.5h5M12 2.5v3.5" /></svg>
        <p class="text-[1.7vw] font-semibold leading-tight portrait:text-[3.6vw]" x-text="teksStatus"></p>
    </div>
    <div @class([
        'mt-[0.9vw] grid grid-cols-3 gap-[0.5vw] rounded-[1vw] px-[0.6vw] py-[0.6vw] text-center portrait:mt-[0.8vh] portrait:rounded-[2.4vw] portrait:gap-[2vw] portrait:py-[0.6vh]',
        'bg-white text-brand-900' => $model === 'padat',
        'bg-black/25' => $model !== 'padat',
    ])>
        <template x-for="b in bagianSisa" :key="b.label">
            <div>
                <p @class(['font-jam text-[3vw] font-bold leading-none tabular-nums portrait:text-[7vw]', 'text-gold-300' => $model !== 'padat']) x-text="b.nilai"></p>
                <p class="mt-[0.2vw] text-[0.95vw] opacity-60 portrait:text-[2.4vw]" x-text="b.label"></p>
            </div>
        </template>
    </div>
</div>
