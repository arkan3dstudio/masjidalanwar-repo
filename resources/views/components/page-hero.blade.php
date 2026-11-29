{{--
    Banner atas halaman: foto dari admin bila ada, selain itu latar ornamen.
    $remah = [['label' => 'Beranda', 'url' => '...'], ['label' => 'Halaman ini']]
--}}
@props(['judul', 'gambar' => null, 'remah' => []])

<section class="relative isolate">
    <x-gambar :src="$gambar" alt="" utama class="absolute inset-0 -z-10 h-full w-full" />
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-brand-900/85 via-brand-900/55 to-brand-900/30"></div>
    <div class="container-page flex min-h-[240px] flex-col justify-end gap-3 py-10 sm:min-h-[300px]">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-white/80">
                @foreach ($remah as $i => $r)
                    <li class="flex items-center gap-1">
                        @if ($i > 0)
                            <x-ikon nama="chevron-right" class="size-3.5" />
                        @endif
                        @isset($r['url'])
                            <a href="{{ $r['url'] }}" class="hover:underline">{{ $r['label'] }}</a>
                        @else
                            <span aria-current="page" class="font-medium text-white">{{ $r['label'] }}</span>
                        @endisset
                    </li>
                @endforeach
            </ol>
        </nav>
        <h1 class="text-3xl font-bold text-white sm:text-5xl">{{ $judul }}</h1>
    </div>
</section>
