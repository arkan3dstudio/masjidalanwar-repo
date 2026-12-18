{{-- Widget jadwal sholat hari ini + hitung mundur (beranda). $data dari JadwalSholat::dataTampilan(today()). --}}
@props(['data'])

<section class="bg-brand-800 pattern-islamic text-white">
    <div class="container-page py-8"
         x-data="jamDigital(@js([...$data, 'beep' => false, 'muatUlangJam' => 0, 'slides' => [], 'teksBerjalan' => []]))">
        <template x-if="adaJadwal">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-center">
                <div class="shrink-0 lg:w-72">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gold-300">{{ __('situs.jam.jadwal_hari_ini') }}</h2>
                    <p class="mt-1 text-4xl font-bold tabular-nums">
                        <span x-text="jamUtama"></span><span class="ml-1 text-xl text-gold-300" x-text="detik"></span>
                    </p>
                    <p class="text-sm text-white/80" x-text="tanggalMasehi"></p>
                    <p class="text-sm text-gold-300" x-text="tanggalHijriah"></p>
                    <p class="mt-2 text-sm">
                        <span x-text="teksStatus"></span>
                        <span class="font-bold tabular-nums text-gold-300" x-text="sisa"></span>
                    </p>
                </div>

                <ul class="grid flex-1 grid-cols-4 gap-2 sm:grid-cols-[repeat(var(--n-jadwal,7),minmax(0,1fr))]" :style="{ '--n-jadwal': daftar.length || 7 }">
                    <template x-for="w in daftar" :key="w.nama">
                        <li class="rounded-xl px-2 py-3 text-center transition"
                            :class="{ 'bg-gold-500 text-brand-900 shadow-lg': w.berikutnya, 'bg-black/25': !w.berikutnya }">
                            <p class="text-xs font-semibold sm:text-sm" x-text="w.label"></p>
                            <p class="text-lg font-bold tabular-nums sm:text-xl" x-text="w.jam"></p>
                        </li>
                    </template>
                </ul>

                @if (\App\Support\Situs::halamanTampil('jam_digital'))
                    <a href="{{ route('jam-digital') }}" target="_blank" rel="noopener"
                       class="inline-flex shrink-0 items-center gap-2 self-start rounded-lg bg-white/10 px-4 py-2 text-sm font-medium hover:bg-white/20 lg:self-center"
                       title="{{ __('situs.jam.buka_layar') }}">
                        <x-ikon nama="clock" class="size-4" /> {{ __('situs.jam.judul') }}
                    </a>
                @endif
            </div>
        </template>
    </div>
</section>
