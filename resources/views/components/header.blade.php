@php
    use App\Support\Situs;

    $pengaturan = Situs::pengaturan();
    $logo = media_url($pengaturan['logo'] ?? null);
    $tagline = tr($pengaturan['tagline'] ?? null);
    $linkClass = fn (bool $aktif): string => 'block rounded-lg px-3 py-2 text-[15px] font-medium transition '.($aktif ? 'text-brand-700' : 'text-slate-700 hover:text-brand-700');
@endphp

<header class="sticky top-0 z-50 border-b border-slate-100 bg-white/95 backdrop-blur">
    <div class="container-page relative flex h-[72px] items-center justify-between gap-4"
         x-data="{ menuMobile: false, dropdown: null }"
         @click.outside="dropdown = null"
         @keydown.escape.window="dropdown = null; menuMobile = false">

        <a href="{{ route('beranda') }}" class="flex items-center gap-3" aria-label="{{ Situs::namaMasjid() }}">
            @if ($logo)
                <x-gambar :src="$logo" alt="" utama class="size-11 rounded-lg" />
            @else
                <span class="flex size-11 items-center justify-center rounded-xl bg-brand-700 text-gold-300">
                    <x-ikon nama="mosque" class="size-[26px]" />
                </span>
            @endif
            <span class="leading-tight">
                <span class="block text-lg font-bold text-brand-900">{{ Situs::namaMasjid() }}</span>
                @if ($tagline)
                    <span class="hidden text-xs text-slate-500 sm:block">{{ $tagline }}</span>
                @endif
            </span>
        </a>

        <div class="flex items-center gap-2">
            <button type="button" class="rounded-lg p-2 text-slate-700 lg:hidden"
                    @click="menuMobile = !menuMobile"
                    :aria-expanded="menuMobile"
                    aria-controls="nav-menu"
                    :aria-label="menuMobile ? @js(__('situs.nav.tutup_menu')) : @js(__('situs.nav.buka_menu'))">
                <x-ikon nama="menu" class="size-6" x-show="!menuMobile" />
                <x-ikon nama="close" class="size-6" x-show="menuMobile" x-cloak />
            </button>

            <nav id="nav-menu"
                 :class="{ 'hidden': !menuMobile }"
                 class="absolute inset-x-0 top-full hidden max-h-[calc(100vh-72px)] overflow-y-auto border-t border-slate-100 bg-white px-4 pb-6 pt-2 shadow-lg lg:static lg:block lg:max-h-none lg:overflow-visible lg:border-0 lg:p-0 lg:shadow-none">
                <ul class="flex flex-col gap-1 lg:flex-row lg:items-center">
                    @foreach (Situs::menu() as $i => $item)
                        @isset($item['anak'])
                            @php $anakAktif = collect($item['anak'])->contains(fn ($a) => Situs::aktif($a['url'])); @endphp
                            <li class="relative">
                                <button type="button"
                                        class="{{ $linkClass($anakAktif) }} flex w-full items-center justify-between gap-1 lg:w-auto"
                                        :aria-expanded="dropdown === {{ $i }}"
                                        @click="dropdown = dropdown === {{ $i }} ? null : {{ $i }}">
                                    {{ $item['label'] }}
                                    <x-ikon nama="chevron-down" class="size-4 transition" ::class="dropdown === {{ $i }} && 'rotate-180'" />
                                </button>
                                <ul x-show="dropdown === {{ $i }}" x-cloak
                                    class="ml-3 border-l border-slate-100 pl-2 lg:absolute lg:left-0 lg:top-full lg:ml-0 lg:mt-2 lg:w-56 lg:rounded-xl lg:border-0 lg:bg-white lg:p-2 lg:shadow-xl lg:ring-1 lg:ring-slate-200">
                                    @foreach ($item['anak'] as $anak)
                                        <li><a href="{{ $anak['url'] }}" class="{{ $linkClass(Situs::aktif($anak['url'])) }}">{{ $anak['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            <li>
                                <a href="{{ $item['url'] }}" class="{{ $linkClass(Situs::aktif($item['url'])) }}"
                                   @if (Situs::aktif($item['url'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                            </li>
                        @endisset
                    @endforeach
                    @if (Situs::halamanTampil('donasi'))
                        <li class="mt-2 lg:ml-2 lg:mt-0">
                            <a href="{{ route('donasi') }}" class="inline-flex rounded-full bg-gold-500 px-5 py-2 text-[15px] font-semibold text-white shadow-sm hover:bg-gold-600">
                                {{ __('situs.nav.donasi') }}
                            </a>
                        </li>
                    @endif
                    <li class="mt-3 flex items-center gap-1 lg:ml-3 lg:mt-0" aria-label="{{ __('situs.common.bahasa') }}">
                        @foreach (Situs::BAHASA as $bahasa)
                            <a href="{{ Situs::urlBahasa($bahasa) }}" hreflang="{{ $bahasa }}" lang="{{ $bahasa }}"
                               @if ($bahasa === app()->getLocale()) aria-current="true" @endif
                               class="rounded-md px-2 py-1 text-xs font-bold uppercase {{ $bahasa === app()->getLocale() ? 'bg-brand-700 text-white' : 'text-slate-500 hover:text-brand-700' }}">{{ $bahasa }}</a>
                        @endforeach
                    </li>
                </ul>
            </nav>
        </div>
    </div>
</header>
