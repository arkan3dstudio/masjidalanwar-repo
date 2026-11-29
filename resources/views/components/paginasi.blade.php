{{-- Navigasi halaman: Sebelumnya · 1 … 4 5 6 … 12 · Berikutnya --}}
@props(['paginator'])

@if ($paginator->lastPage() > 1)
    @php
        $sekarang = $paginator->currentPage();
        $total = $paginator->lastPage();
        $halaman = collect([1, $total, $sekarang - 1, $sekarang, $sekarang + 1])
            ->filter(fn ($p) => $p >= 1 && $p <= $total)->unique()->sort()->values();
        $tombol = 'flex h-10 min-w-10 items-center justify-center rounded-lg px-3 text-sm font-medium';
    @endphp
    <nav aria-label="{{ __('situs.list.halaman') }}" class="flex flex-wrap items-center justify-center gap-1.5">
        @if ($sekarang > 1)
            <a href="{{ $paginator->url($sekarang - 1) }}" class="{{ $tombol }} ring-1 ring-slate-200 hover:bg-slate-50">{{ __('situs.list.sebelumnya') }}</a>
        @endif
        @foreach ($halaman as $i => $p)
            @if ($i > 0 && $p - $halaman[$i - 1] > 1)
                <span class="px-1 text-slate-400">…</span>
            @endif
            @if ($p === $sekarang)
                <span aria-current="page" class="{{ $tombol }} bg-brand-700 text-white">{{ $p }}</span>
            @else
                <a href="{{ $paginator->url($p) }}" class="{{ $tombol }} ring-1 ring-slate-200 hover:bg-slate-50" aria-label="{{ __('situs.list.halaman') }} {{ $p }}">{{ $p }}</a>
            @endif
        @endforeach
        @if ($sekarang < $total)
            <a href="{{ $paginator->url($sekarang + 1) }}" class="{{ $tombol }} ring-1 ring-slate-200 hover:bg-slate-50">{{ __('situs.list.berikutnya') }}</a>
        @endif
    </nav>
@endif
