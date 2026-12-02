@php
    use App\Support\Situs;

    $label = $kategori->label();
    $judul = tr($item->judul);
    $ringkasan = tr($item->ringkasan);
    $tempat = tr($item->agenda_tempat);
    $youtubeId = $item->youtubeId();
    $urlBagikan = $item->url();
@endphp

<x-layouts.situs :judul="$item->meta_judul ?: $judul"
                 :deskripsi="$item->meta_deskripsi ?: $ringkasan"
                 :gambar="$item->gambarKartu()"
                 jenis="article">
    <x-page-hero :judul="$label" :gambar="Situs::banner($kategori)"
                 :remah="[
                     ['label' => __('situs.common.beranda'), 'url' => route('beranda')],
                     ['label' => $label, 'url' => route('informasi.index', ['kategori' => $kategori->value])],
                     ['label' => $judul],
                 ]" />

    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_320px]">
        <article class="min-w-0">
            @if ($item->sub_kategori)
                <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-gold-600">{{ $item->sub_kategori }}</p>
            @endif
            <h1 class="text-3xl font-bold leading-tight text-brand-900 sm:text-4xl">{{ $judul }}</h1>

            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-500">
                @if ($item->agenda_mulai ?? $item->tanggal)
                    <span class="flex items-center gap-1.5"><x-ikon nama="calendar" class="size-4" /> {{ Situs::tanggal($item->agenda_mulai ?? $item->tanggal) }}</span>
                @endif
                @if ($item->agenda_mulai)
                    <span class="flex items-center gap-1.5">
                        <x-ikon nama="clock" class="size-4" /> {{ Situs::jam($item->agenda_mulai) }}@if ($item->agenda_selesai) – {{ Situs::jam($item->agenda_selesai) }}@endif
                    </span>
                @endif
                @if ($rutin = tr($item->waktu_rutin))
                    <span class="flex items-center gap-1.5"><x-ikon nama="clock" class="size-4" /> {{ $rutin }}</span>
                @endif
                @if ($tempat)
                    <span class="flex items-center gap-1.5"><x-ikon nama="pin" class="size-4" /> {{ $tempat }}</span>
                @endif
            </div>

            @if ($youtubeId)
                <div class="relative mt-8 aspect-video overflow-hidden rounded-2xl bg-black shadow-lg">
                    <iframe class="absolute inset-0 h-full w-full"
                            src="https://www.youtube-nocookie.com/embed/{{ $youtubeId }}?rel=0"
                            title="{{ $judul }}" loading="lazy"
                            allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                </div>
            @elseif ($item->gambarUrl())
                {{-- Poster utuh sesuai ukuran aslinya (tidak dipotong); klik = tampil layar penuh --}}
                <div x-data="{ besar: false }" class="mt-8">
                    <button type="button" @click="besar = true" title="{{ __('situs.detail.perbesar') }}"
                            class="group block w-full cursor-zoom-in overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200">
                        <img src="{{ $item->gambarUrl() }}" alt="{{ $judul }}" fetchpriority="high" decoding="async"
                             class="mx-auto max-h-[85vh] w-auto max-w-full object-contain transition duration-300 group-hover:scale-[1.01]">
                    </button>
                    <div x-show="besar" x-cloak x-transition.opacity @click="besar = false" @keydown.escape.window="besar = false"
                         class="fixed inset-0 z-50 flex cursor-zoom-out items-center justify-center bg-black/90 p-3 sm:p-6"
                         role="dialog" aria-modal="true" aria-label="{{ $judul }}">
                        <img src="{{ $item->gambarUrl() }}" alt="{{ $judul }}" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl">
                        <button type="button" @click.stop="besar = false" aria-label="{{ __('situs.detail.tutup') }}"
                                class="absolute right-4 top-4 flex size-11 items-center justify-center rounded-full bg-white/15 text-2xl leading-none text-white ring-1 ring-white/25 hover:bg-white/25">&times;</button>
                    </div>
                </div>
            @endif

            @if ($ringkasan)
                <p class="mt-8 text-lg leading-relaxed text-slate-600">{{ $ringkasan }}</p>
            @endif

            <x-isi-kaya :html="tr($item->isi)" class="mt-6" />

            @if ($item->agenda_tautan)
                <a href="{{ $item->agenda_tautan }}" target="_blank" rel="noopener noreferrer"
                   class="mt-8 inline-flex rounded-full bg-brand-700 px-6 py-3 font-semibold text-white hover:bg-brand-600">
                    {{ __('situs.detail.daftar') }}
                </a>
            @endif

            <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-6">
                @if ($item->tags->isNotEmpty())
                    <ul class="flex flex-wrap gap-2" aria-label="{{ __('situs.detail.tag') }}">
                        @foreach ($item->tags as $tag)
                            <li class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700">#{{ tr($tag->nama) }}</li>
                        @endforeach
                    </ul>
                @else
                    <span></span>
                @endif
                <a href="https://wa.me/?text={{ rawurlencode($judul.' — '.$urlBagikan) }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-50">
                    <x-ikon nama="share" class="size-4" /> {{ __('situs.detail.bagikan') }}
                </a>
            </div>

            <a href="{{ route('informasi.index', ['kategori' => $kategori->value]) }}" class="mt-6 inline-block text-sm font-medium text-brand-700 hover:underline">
                ← {{ __('situs.detail.kembali') }} {{ $label }}
            </a>
        </article>

        <div class="lg:sticky lg:top-24 lg:self-start">
            <x-sidebar-terbaru :judul="$label.' '.__('situs.list.terbaru')" :daftar="$terkait" />
        </div>
    </div>
</x-layouts.situs>
