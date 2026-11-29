@php
    use App\Enums\Kategori;
    use App\Support\Situs;

    $pengaturan = Situs::pengaturan();
    $kontak = $pengaturan['kontak'] ?? [];
    $deskripsi = tr($pengaturan['deskripsi'] ?? null);
    $sosial = $pengaturan['sosial'] ?? [];
    $maps = $pengaturan['maps_embed_url'] ?? null;
@endphp

<footer class="pattern-islamic mt-20 text-white/85">
    <div class="bg-brand-900/85">
        <div class="container-page grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-4">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-white/10 text-gold-300">
                        <x-ikon nama="mosque" class="size-[26px]" />
                    </span>
                    <span class="text-lg font-bold text-white">{{ Situs::namaMasjid() }}</span>
                </div>
                @if ($deskripsi)
                    <p class="text-sm leading-relaxed text-white/75">{{ $deskripsi }}</p>
                @endif
                @if (count($sosial))
                    <ul class="flex gap-2">
                        @foreach ($sosial as $s)
                            <li>
                                <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $s['platform'] }}"
                                   class="flex size-10 items-center justify-center rounded-full bg-white/10 hover:bg-gold-500">
                                    <x-ikon nama="sosial" :platform="$s['platform']" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <h2 class="mb-4 font-semibold text-gold-300">{{ __('situs.footer.tautan') }}</h2>
                <ul class="space-y-2 text-sm">
                    @if (\App\Support\Situs::halamanTampil('profil'))
                        <li><a href="{{ route('profil') }}" class="hover:text-white">{{ __('situs.nav.tentang') }}</a></li>
                    @endif
                    @foreach (array_filter([Kategori::Agenda, Kategori::Berita, Kategori::Layanan], \App\Support\Situs::kategoriTampil(...)) as $k)
                        <li><a href="{{ route('informasi.index', ['kategori' => $k->value]) }}" class="hover:text-white">{{ $k->label() }}</a></li>
                    @endforeach
                    @if (\App\Support\Situs::halamanTampil('donasi'))
                        <li><a href="{{ route('donasi') }}" class="hover:text-white">{{ __('situs.nav.donasi') }}</a></li>
                    @endif
                </ul>
            </div>

            <div>
                <h2 class="mb-4 font-semibold text-gold-300">{{ __('situs.footer.hubungi') }}</h2>
                <ul class="space-y-3 text-sm">
                    @if (filled($kontak['alamat'] ?? null))
                        <li class="flex gap-2"><x-ikon nama="pin" class="mt-0.5 size-5 shrink-0" /> <span class="whitespace-pre-line">{{ $kontak['alamat'] }}</span></li>
                    @endif
                    @if (filled($kontak['telepon'] ?? null))
                        <li class="flex gap-2"><x-ikon nama="phone" class="size-5 shrink-0" /> <a href="tel:{{ $kontak['telepon'] }}" class="hover:text-white">{{ $kontak['telepon'] }}</a></li>
                    @endif
                    @if (filled($kontak['whatsapp'] ?? null))
                        <li class="flex gap-2"><x-ikon nama="phone" class="size-5 shrink-0" /> <a href="https://wa.me/{{ $kontak['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-white">WhatsApp</a></li>
                    @endif
                    @if (filled($kontak['email'] ?? null))
                        <li class="flex gap-2"><x-ikon nama="mail" class="size-5 shrink-0" /> <a href="mailto:{{ $kontak['email'] }}" class="hover:text-white">{{ $kontak['email'] }}</a></li>
                    @endif
                </ul>
            </div>

            <div>
                <h2 class="mb-4 font-semibold text-gold-300">{{ __('situs.footer.lokasi') }}</h2>
                @if ($maps && str_starts_with($maps, 'https://www.google.com/maps/embed?'))
                    <iframe src="{{ $maps }}" title="{{ __('situs.footer.lokasi') }} {{ Situs::namaMasjid() }}"
                            class="h-48 w-full rounded-xl border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                @else
                    <p class="text-sm text-white/60">—</p>
                @endif
            </div>
        </div>
        <div class="border-t border-white/10 py-5 text-center text-xs text-white/60">
            © {{ now()->year }} {{ Situs::namaMasjid() }}. {{ __('situs.footer.hak_cipta') }}.
        </div>
    </div>
</footer>
