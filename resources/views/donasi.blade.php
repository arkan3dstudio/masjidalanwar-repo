@php
    $judulHalaman = __('situs.donasi.judul');
    $judul = tr($donasi['judul'] ?? null) ?: $judulHalaman;
    $deskripsi = tr($donasi['deskripsi'] ?? null);
    $catatan = tr($donasi['catatan'] ?? null);
    $qris = media_url($donasi['qris'] ?? null);
    $rekening = $donasi['rekening'] ?? [];
@endphp

<x-layouts.situs :judul="$judulHalaman">
    <x-page-hero :judul="$judulHalaman" :gambar="\App\Support\Situs::banner()"
                 :remah="[['label' => __('situs.common.beranda'), 'url' => route('beranda')], ['label' => $judulHalaman]]" />

    <div class="container-page max-w-4xl py-14">
        <div class="mb-10 text-center">
            <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-gold-500/15 text-gold-600">
                <x-ikon nama="heart" class="size-7" />
            </span>
            <h2 class="section-title">{{ $judul }}</h2>
            @if ($deskripsi)
                <p class="mx-auto mt-3 max-w-2xl whitespace-pre-line text-slate-600">{{ $deskripsi }}</p>
            @endif
        </div>

        @if (! $qris && empty($rekening))
            <p class="rounded-2xl bg-slate-50 p-10 text-center text-slate-500">{{ __('situs.donasi.belum_ada') }}</p>
        @else
            <div class="grid gap-8 {{ $qris && count($rekening) ? 'md:grid-cols-2' : '' }}">
                @if ($qris)
                    <div class="rounded-3xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200">
                        <h3 class="mb-4 font-semibold text-brand-900">{{ __('situs.donasi.qris') }}</h3>
                        <x-gambar :src="$qris" alt="QRIS" contain class="mx-auto aspect-square w-full max-w-xs rounded-xl bg-white" />
                    </div>
                @endif
                @if (count($rekening))
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                        <h3 class="mb-4 font-semibold text-brand-900">{{ __('situs.donasi.rekening') }}</h3>
                        <ul class="space-y-4">
                            @foreach ($rekening as $r)
                                <li class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 p-4">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-500">{{ $r['bank'] ?? '' }}</p>
                                        <p class="font-mono text-lg font-bold tracking-wide text-brand-900">{{ $r['nomor'] ?? '' }}</p>
                                        <p class="text-sm text-slate-600">{{ __('situs.donasi.atas_nama') }} {{ $r['atas_nama'] ?? '' }}</p>
                                    </div>
                                    <button type="button" x-data="salin(@js($r['nomor'] ?? ''))" @click="salin()"
                                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-brand-700 ring-1 ring-brand-200 hover:bg-brand-50"
                                            x-text="selesai ? @js(__('situs.donasi.tersalin')) : @js(__('situs.donasi.salin'))">{{ __('situs.donasi.salin') }}</button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        @if ($catatan)
            <p class="mt-8 whitespace-pre-line text-center text-sm text-slate-500">{{ $catatan }}</p>
        @endif
    </div>
</x-layouts.situs>
