{{-- Kartu berita/artikel di beranda. --}}
@props(['item'])
@php $judul = tr($item->judul); @endphp

<article class="group relative flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:shadow-lg">
    <x-gambar :src="$item->gambarKartu()" :alt="$judul" class="aspect-[16/10] w-full" />
    <div class="flex flex-1 flex-col gap-2 p-5">
        @if ($item->sub_kategori)
            <span class="text-xs font-semibold uppercase tracking-wide text-gold-600">{{ $item->sub_kategori }}</span>
        @endif
        <h3 class="text-lg font-semibold leading-snug text-brand-900">
            <a href="{{ $item->url() }}" class="after:absolute after:inset-0 focus:outline-none group-hover:text-brand-600">{{ $judul }}</a>
        </h3>
        @if ($item->tanggal)
            <p class="flex items-center gap-1.5 text-sm text-slate-500">
                <x-ikon nama="calendar" class="size-4" /> {{ \App\Support\Situs::tanggal($item->tanggal) }}
            </p>
        @endif
        @if ($ringkasan = tr($item->ringkasan))
            <p class="line-clamp-3 text-sm leading-relaxed text-slate-600">{{ $ringkasan }}</p>
        @endif
    </div>
</article>
