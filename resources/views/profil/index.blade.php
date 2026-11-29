@php
    use App\Support\Situs;

    $judul = __('situs.nav.tentang');
    $sejarah = tr($profil['sejarah'] ?? null);
    $visi = tr($profil['visi'] ?? null);
    $misi = collect($profil['misi'] ?? [])->map(fn ($m) => tr($m['butir'] ?? null))->filter()->values();
    $gambar = media_url($profil['gambar_sejarah'] ?? null);
    $tab = 'border-b-2 border-transparent py-3 text-slate-600 hover:border-gold-500 hover:text-brand-700';
@endphp

<x-layouts.situs :judul="$judul">
    <x-page-hero :judul="$judul" :gambar="Situs::banner()"
                 :remah="[['label' => __('situs.common.beranda'), 'url' => route('beranda')], ['label' => $judul]]" />

    <nav class="sticky top-[72px] z-30 border-b border-slate-100 bg-white/95 backdrop-blur" aria-label="{{ __('situs.nav.profil') }}">
        <div class="container-page flex gap-6 overflow-x-auto text-sm font-semibold">
            <a href="#sejarah" class="{{ $tab }}">{{ __('situs.nav.sejarah') }}</a>
            <a href="#visi-misi" class="{{ $tab }}">{{ __('situs.nav.visi_misi') }}</a>
            @if (\App\Support\Situs::halamanTampil('kepengurusan'))
                <a href="{{ route('profil.kepengurusan') }}" class="{{ $tab }}">{{ __('situs.nav.kepengurusan') }}</a>
            @endif
        </div>
    </nav>

    <section id="sejarah" class="container-page scroll-mt-32 py-14">
        <h2 class="section-title mb-8">{{ __('situs.nav.sejarah') }}</h2>
        <div class="grid gap-10 lg:grid-cols-[1fr_380px]">
            @if ($sejarah)
                <x-isi-kaya :html="$sejarah" />
            @else
                <p class="text-slate-500">{{ __('situs.profil.belum_ada') }}</p>
            @endif
            @if ($gambar)
                <x-gambar :src="$gambar" :alt="Situs::namaMasjid()" class="aspect-[4/5] w-full rounded-3xl lg:sticky lg:top-36" />
            @endif
        </div>
    </section>

    <section id="visi-misi" class="scroll-mt-32 bg-slate-50 py-14">
        <div class="container-page grid gap-8 lg:grid-cols-2">
            <div class="rounded-3xl bg-brand-800 p-8 text-white">
                <h2 class="mb-4 text-2xl font-bold text-gold-300">{{ __('situs.home.visi') }}</h2>
                <p class="text-lg leading-relaxed">{{ $visi ?: __('situs.profil.belum_ada') }}</p>
            </div>
            <div class="rounded-3xl bg-white p-8 ring-1 ring-slate-200">
                <h2 class="mb-4 text-2xl font-bold text-brand-900">{{ __('situs.home.misi') }}</h2>
                @if ($misi->isNotEmpty())
                    <ol class="space-y-3">
                        @foreach ($misi as $i => $butir)
                            <li class="flex gap-3">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-gold-500 text-sm font-bold text-white">{{ $i + 1 }}</span>
                                <span class="pt-0.5 text-slate-700">{{ $butir }}</span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-slate-500">{{ __('situs.profil.belum_ada') }}</p>
                @endif
            </div>
        </div>
        @if (\App\Support\Situs::halamanTampil('kepengurusan'))
            <div class="container-page mt-8">
                <a href="{{ route('profil.kepengurusan') }}" class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:text-brand-600">
                    {{ __('situs.nav.kepengurusan') }} <x-ikon nama="arrow-right" class="size-4" />
                </a>
            </div>
        @endif
    </section>
</x-layouts.situs>
