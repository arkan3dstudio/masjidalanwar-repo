@php
    use App\Support\Situs;

    $namaMasjid = Situs::namaMasjid();
    $deskripsi = tr($pengaturan['deskripsi'] ?? null);
    $visi = tr($profil['visi'] ?? null);
    $misi = collect($profil['misi'] ?? [])->map(fn ($m) => tr($m['butir'] ?? null))->filter()->take(4);
    $salam = tr($pengaturan['salam'] ?? null) ?: __('situs.home.salam');
    $judulCadangan = tr($pengaturan['judul_sambutan'] ?? null) ?: __('situs.home.selamat_datang').' '.$namaMasjid;
    $subjudulCadangan = tr($pengaturan['tagline'] ?? null);
@endphp

<x-layouts.situs :gambar="$slides->first()['src'] ?? null">

    {{-- Hero: slider gambar dari admin, atau ornamen bila belum ada --}}
    <section class="relative isolate flex min-h-[78vh] items-center justify-center overflow-hidden"
             x-data="heroCarousel({{ $slides->count() }})">
        @forelse ($slides as $i => $slide)
            <img src="{{ $slide['src'] }}" alt=""
                 class="absolute inset-0 -z-20 h-full w-full object-cover transition-opacity duration-1000 {{ $i === 0 ? '' : 'opacity-0' }}"
                 :class="{ 'opacity-0': index !== {{ $i }} }"
                 @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
        @empty
            <div class="pattern-islamic absolute inset-0 -z-20"></div>
        @endforelse
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-brand-900/40 via-brand-900/50 to-brand-900/80"></div>

        <div class="container-page text-center text-white">
            <p class="mb-3 text-sm font-semibold uppercase tracking-[0.3em] text-gold-300">{{ $salam }}</p>
            @if ($slides->isEmpty())
                <h1 class="text-4xl font-bold drop-shadow sm:text-6xl">{{ $judulCadangan }}</h1>
                @if ($subjudulCadangan)
                    <p class="mx-auto mt-4 max-w-2xl text-lg text-white/90">{{ $subjudulCadangan }}</p>
                @endif
            @else
                @foreach ($slides as $i => $slide)
                    <div @if ($i > 0) x-cloak @endif x-show="index === {{ $i }}">
                        <h1 class="text-4xl font-bold drop-shadow sm:text-6xl">{{ $slide['judul'] ?: $judulCadangan }}</h1>
                        @if ($sub = ($slide['subjudul'] ?: $subjudulCadangan))
                            <p class="mx-auto mt-4 max-w-2xl text-lg text-white/90">{{ $sub }}</p>
                        @endif
                    </div>
                @endforeach
                @if ($slides->count() > 1)
                    <div class="mt-8 flex justify-center gap-2">
                        @foreach ($slides as $i => $slide)
                            <button type="button" @click="index = {{ $i }}" aria-label="Slide {{ $i + 1 }}"
                                    :aria-current="index === {{ $i }}"
                                    :class="{ 'w-8 bg-gold-400': index === {{ $i }}, 'w-2 bg-white/60': index !== {{ $i }} }"
                                    class="h-2 rounded-full transition-all {{ $i === 0 ? 'w-8 bg-gold-400' : 'w-2 bg-white/60' }}"></button>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>

        <a href="#konten" aria-label="{{ __('situs.home.gulir') }}"
           class="absolute bottom-6 left-1/2 -translate-x-1/2 animate-bounce text-white/80 motion-reduce:animate-none">
            <x-ikon nama="chevron-down" class="size-8" stroke-width="2" />
        </a>
    </section>

    @if ($jamSholat)
        <x-jam-sholat :data="$jamSholat" />
    @endif

    {{-- Tentang + Visi Misi (bisa dimatikan; jangkar #konten tetap ada untuk tombol gulir hero) --}}
    @unless ($tampilTentang)
        <div id="konten" class="scroll-mt-24"></div>
    @else
    <section id="konten" class="container-page scroll-mt-24 py-16 sm:py-20">
        <div class="grid items-center gap-10 lg:grid-cols-2">
            <x-gambar :src="media_url($profil['gambar_sejarah'] ?? null)" :alt="$namaMasjid" class="aspect-[4/3] w-full rounded-3xl shadow-xl" />
            <div>
                <x-judul-seksi :judul="__('situs.home.tentang_kami')" />
                @if ($deskripsi)
                    <p class="mb-6 text-lg leading-relaxed text-slate-600">{{ $deskripsi }}</p>
                @endif
                @if ($visi)
                    <div class="mb-4 rounded-2xl bg-brand-50 p-5">
                        <h3 class="mb-1 font-semibold text-brand-800">{{ __('situs.home.visi') }}</h3>
                        <p class="text-slate-700">{{ $visi }}</p>
                    </div>
                @endif
                @if ($misi->isNotEmpty())
                    <div class="rounded-2xl bg-slate-50 p-5">
                        <h3 class="mb-2 font-semibold text-brand-800">{{ __('situs.home.misi') }}</h3>
                        <ol class="list-decimal space-y-1 pl-5 text-slate-700">
                            @foreach ($misi as $butir)
                                <li>{{ $butir }}</li>
                            @endforeach
                        </ol>
                    </div>
                @endif
                @if (\App\Support\Situs::halamanTampil('profil'))
                    <a href="{{ route('profil') }}" class="mt-6 inline-flex items-center gap-1 font-semibold text-brand-700 hover:text-brand-600">
                        {{ __('situs.home.selengkapnya') }} <x-ikon nama="arrow-right" class="size-4" />
                    </a>
                @endif
            </div>
        </div>
    </section>
    @endunless

    {{-- Bagian per kategori konten: hanya yang dicentang di Pengaturan Situs → Beranda (dan kategorinya aktif).
         Semua memakai kartu poster: gambar utuh, tinggi kartu mengikuti gambar, disusun dalam kolom. --}}
    @foreach ($seksi as $i => $bagian)
        <section @class(['py-16 sm:py-20', 'bg-slate-50' => $i % 2 === 0])>
            <div class="container-page">
                <x-judul-seksi :judul="__('situs.home.seksi.'.$bagian['kategori']->value)"
                               :url="route('informasi.index', ['kategori' => $bagian['kategori']->value])"
                               :label-tautan="__('situs.home.lihat_semua')" />
                <div class="columns-1 gap-6 sm:columns-2 lg:columns-4">
                    @foreach ($bagian['item'] as $item)
                        <x-kartu.poster :item="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endforeach

</x-layouts.situs>
