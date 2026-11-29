{{-- Kartu horizontal di halaman daftar kategori. --}}
@props(['item'])
@php
    $judul = tr($item->judul);
    $kajian = $item->kategori === \App\Enums\Kategori::Kajian;
    $tempat = $kajian || $item->kategori === \App\Enums\Kategori::Agenda ? tr($item->agenda_tempat) : null;
@endphp

<article class="group relative flex flex-col gap-5 overflow-hidden rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 transition hover:shadow-lg sm:flex-row">
    {{-- Poster kajian ditampilkan utuh (tidak dipotong) --}}
    <x-gambar :src="$item->gambarKartu()" :alt="$judul" :contain="$kajian"
              :class="'aspect-[16/10] w-full shrink-0 rounded-xl sm:w-64'.($kajian ? ' bg-slate-100' : '')" />
    <div class="flex flex-col gap-2 py-1">
        @if ($item->sub_kategori)
            <span class="text-xs font-semibold uppercase tracking-wide text-gold-600">{{ $item->sub_kategori }}</span>
        @endif
        <h2 class="text-xl font-semibold leading-snug text-brand-900">
            <a href="{{ $item->url() }}" class="after:absolute after:inset-0 group-hover:text-brand-600">{{ $judul }}</a>
        </h2>
        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
            @if ($waktuTampil = $item->agenda_mulai ?? $item->tanggal)
                <span class="flex items-center gap-1.5"><x-ikon nama="calendar" class="size-4" /> {{ \App\Support\Situs::tanggal($waktuTampil) }}</span>
            @endif
            @if ($rutin = tr($item->waktu_rutin))
                <span class="flex items-center gap-1.5"><x-ikon nama="clock" class="size-4" /> {{ $rutin }}</span>
            @endif
            @if ($tempat)
                <span class="flex items-center gap-1.5"><x-ikon nama="pin" class="size-4" /> {{ $tempat }}</span>
            @endif
        </div>
        @if ($ringkasan = tr($item->ringkasan))
            <p class="line-clamp-3 leading-relaxed text-slate-600">{{ $ringkasan }}</p>
        @endif
    </div>
</article>
