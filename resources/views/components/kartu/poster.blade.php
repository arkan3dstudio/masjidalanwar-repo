{{-- Kartu poster untuk semua kategori di beranda: gambar tampil utuh (tinggi mengikuti gambar, tidak dipotong).
     Video memakai thumbnail YouTube + ikon putar; agenda/kajian menampilkan waktu & tempat bila diisi. --}}
@props(['item'])
@php
    $judul = tr($item->judul);
    $keterangan = $item->keteranganWaktu();
    $video = $item->youtubeId() !== null;
@endphp

<article class="group relative mb-6 break-inside-avoid overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:shadow-lg">
    @if ($gambar = $item->gambarKartu())
        <div class="relative">
            <img src="{{ $gambar }}" alt="{{ $judul }}" loading="lazy" decoding="async" class="block h-auto w-full bg-slate-100">
            @if ($video)
                <span class="absolute inset-0 flex items-center justify-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-gold-500 text-white shadow-lg transition group-hover:scale-110">
                        <x-ikon nama="play" class="size-6" />
                    </span>
                </span>
            @endif
        </div>
    @else
        <x-gambar :alt="$judul" class="aspect-[4/3] w-full" />
    @endif
    <div class="flex flex-col gap-2 p-5">
        @if ($item->sub_kategori)
            <span class="text-xs font-semibold uppercase tracking-wide text-gold-600">{{ $item->sub_kategori }}</span>
        @endif
        <h3 class="text-lg font-semibold leading-snug text-brand-900">
            <a href="{{ $item->url() }}" class="after:absolute after:inset-0 focus:outline-none group-hover:text-brand-600">{{ $judul }}</a>
        </h3>
        @if ($keterangan)
            <p class="flex items-start gap-1.5 text-sm font-medium text-brand-700">
                <x-ikon nama="calendar" class="mt-0.5 size-4 shrink-0" /> {{ $keterangan }}
            </p>
        @elseif ($item->tanggal)
            <p class="flex items-center gap-1.5 text-sm text-slate-500">
                <x-ikon nama="calendar" class="size-4" /> {{ \App\Support\Situs::tanggal($item->tanggal) }}
            </p>
        @endif
        @if ($ringkasan = tr($item->ringkasan))
            <p class="line-clamp-3 text-sm leading-relaxed text-slate-600">{{ $ringkasan }}</p>
        @endif
    </div>
</article>
