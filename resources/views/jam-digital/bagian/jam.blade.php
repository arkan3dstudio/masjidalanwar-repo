{{--
    Jam besar + label zona. $ukuran / $ukuranPortrait: tinggi huruf dalam vw (angka), disesuaikan dengan ruang tiap
    desain; dikali --skala-jam (TampilanJam) agar font lebar tidak meluber dan font ramping tetap memenuhi ruang.
    $tengah: rata tengah.
--}}
@php($tengah = $tengah ?? false)
<div @class(['flex flex-col portrait:items-center', 'items-center text-center' => $tengah])
     style="--ukuran-jam: {{ $ukuran ?? 8.8 }}vw; --ukuran-jam-portrait: {{ $ukuranPortrait ?? 21.5 }}vw">
    <p class="font-jam whitespace-nowrap text-[length:calc(var(--ukuran-jam)*var(--skala-jam,1))] font-bold leading-none tracking-tight tabular-nums portrait:text-center portrait:text-[length:calc(var(--ukuran-jam-portrait)*var(--skala-jam,1))]">
        <span x-text="jamUtama"></span><span class="{{ $aksenTeks }}" x-text="':' + detik"></span>
        <span class="text-[2.2vw] {{ $aksenTeks }}" x-show="ampm" x-text="ampm"></span>
    </p>
    @if ($labelZona !== '')
        <span @class(['mt-[0.8vw] rounded-full bg-gold-500 px-[1vw] py-[0.25vw] text-[1.15vw] font-bold text-brand-900 portrait:hidden', 'self-start' => ! $tengah])>{{ $labelZona }}</span>
    @endif
</div>
