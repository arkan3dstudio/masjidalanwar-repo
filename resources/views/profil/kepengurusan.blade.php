@php $judul = __('situs.nav.kepengurusan'); @endphp

<x-layouts.situs :judul="$judul">
    <x-page-hero :judul="$judul" :gambar="\App\Support\Situs::banner()"
                 :remah="[
                     ['label' => __('situs.common.beranda'), 'url' => route('beranda')],
                     ['label' => __('situs.nav.profil'), 'url' => \App\Support\Situs::halamanTampil('profil') ? route('profil') : null],
                     ['label' => $judul],
                 ]" />

    <div class="container-page py-14">
        @if ($periode)
            <p class="mb-10 text-center text-lg text-slate-600">{{ __('situs.profil.periode') }} {{ $periode }}</p>
        @endif

        @if ($kelompok->isEmpty())
            <p class="rounded-2xl bg-slate-50 p-10 text-center text-slate-500">{{ __('situs.profil.struktur_kosong') }}</p>
        @else
            <div class="space-y-14">
                @foreach ($kelompok as $namaKelompok => $anggota)
                    <section>
                        @if ($namaKelompok !== '')
                            <h2 class="section-title mb-6 text-center">{{ $namaKelompok }}</h2>
                        @endif
                        <ul class="flex flex-wrap justify-center gap-6">
                            @foreach ($anggota as $orang)
                                <li class="w-44 text-center">
                                    <x-gambar :src="media_url($orang['foto'] ?? null)" :alt="$orang['nama'] ?? ''" class="mx-auto mb-3 size-32 rounded-full ring-4 ring-brand-50" />
                                    <p class="font-semibold text-brand-900">{{ $orang['nama'] ?? '' }}</p>
                                    <p class="text-sm text-slate-500">{{ tr($orang['jabatan'] ?? null) }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.situs>
