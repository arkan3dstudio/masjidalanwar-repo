@props(['judul', 'url' => null, 'labelTautan' => null])

<div class="mb-8 flex flex-wrap items-end justify-between gap-3">
    <h2 class="section-title">
        <span class="mb-2 block h-1 w-12 rounded-full bg-gold-500"></span>
        {{ $judul }}
    </h2>
    @if ($url && $labelTautan)
        <a href="{{ $url }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:text-brand-600">
            {{ $labelTautan }} <x-ikon nama="arrow-right" class="size-4" />
        </a>
    @endif
</div>
