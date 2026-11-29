{{-- Kartu agenda: menonjolkan tanggal. --}}
@props(['item'])
@php
    $waktu = ($item->agenda_mulai ?? $item->tanggal)->locale(app()->getLocale());
    $tempat = tr($item->agenda_tempat);
@endphp

<article class="group relative flex gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:shadow-lg">
    <div class="flex size-16 shrink-0 flex-col items-center justify-center rounded-xl bg-brand-700 text-white">
        <span class="text-2xl font-bold leading-none">{{ $waktu->format('d') }}</span>
        <span class="text-xs uppercase">{{ $waktu->translatedFormat('M') }}</span>
    </div>
    <div class="min-w-0 space-y-1.5">
        <h3 class="font-semibold leading-snug text-brand-900">
            <a href="{{ $item->url() }}" class="after:absolute after:inset-0 group-hover:text-brand-600">{{ tr($item->judul) }}</a>
        </h3>
        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
            @if ($item->agenda_mulai)
                <span class="flex items-center gap-1"><x-ikon nama="clock" class="size-[15px]" /> {{ \App\Support\Situs::jam($item->agenda_mulai) }}</span>
            @endif
            @if ($tempat)
                <span class="flex items-center gap-1"><x-ikon nama="pin" class="size-[15px]" /> {{ $tempat }}</span>
            @endif
        </div>
    </div>
</article>
