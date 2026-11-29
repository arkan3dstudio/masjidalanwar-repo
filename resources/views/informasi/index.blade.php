@php $judul = $kategori->label(); @endphp

<x-layouts.situs :judul="$judul">
    <x-page-hero :judul="$judul" :gambar="\App\Support\Situs::banner($kategori)"
                 :remah="[['label' => __('situs.common.beranda'), 'url' => route('beranda')], ['label' => $judul]]" />

    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_320px]">
        <div class="space-y-5">
            @forelse ($daftar as $item)
                <x-kartu.daftar :item="$item" />
            @empty
                <p class="rounded-2xl bg-slate-50 p-10 text-center text-slate-500">{{ __('situs.list.kosong') }}</p>
            @endforelse
            <div class="pt-4">
                <x-paginasi :paginator="$daftar" />
            </div>
        </div>
        <div class="lg:sticky lg:top-24 lg:self-start">
            <x-sidebar-terbaru :judul="$judul.' '.__('situs.list.terbaru')" :daftar="$terbaru" />
        </div>
    </div>
</x-layouts.situs>
