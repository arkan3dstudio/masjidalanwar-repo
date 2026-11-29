{{--
    Gambar dengan fallback ornamen: tidak pernah menampilkan gambar rusak.
    Pakai: <x-gambar :src="$url" alt="..." class="aspect-video w-full rounded-xl" />
--}}
@props(['src' => null, 'alt' => '', 'utama' => false, 'contain' => false])

@if ($src)
    <div {{ $attributes->merge(['class' => 'relative overflow-hidden']) }}>
        <img src="{{ $src }}" alt="{{ $alt }}"
             class="absolute inset-0 h-full w-full {{ $contain ? 'object-contain' : 'object-cover' }}"
             @if ($utama) fetchpriority="high" @else loading="lazy" @endif
             decoding="async">
    </div>
@else
    <div {{ $attributes->merge(['class' => 'pattern-islamic flex items-center justify-center text-gold-300']) }} role="img" aria-label="{{ $alt }}">
        <x-ikon nama="mosque" class="size-10" />
    </div>
@endif
