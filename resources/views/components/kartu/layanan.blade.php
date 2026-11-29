@props(['item'])
@php $judul = tr($item->judul); @endphp

<a href="{{ $item->url() }}"
   class="group flex flex-col items-center gap-3 rounded-2xl bg-white p-5 text-center shadow-sm ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:ring-brand-300">
    <x-gambar :src="$item->gambarUrl()" :alt="$judul" class="size-16 rounded-full" />
    <span class="text-sm font-semibold text-brand-900 group-hover:text-brand-600">{{ $judul }}</span>
</a>
