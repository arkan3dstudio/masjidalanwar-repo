@props(['judul', 'daftar'])

@if ($daftar->isNotEmpty())
    <aside class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="mb-4 border-l-4 border-gold-500 pl-3 text-lg font-bold text-brand-900">{{ $judul }}</h2>
        <ul class="divide-y divide-slate-100">
            @foreach ($daftar as $item)
                <li class="py-3 first:pt-0 last:pb-0">
                    <a href="{{ $item->url() }}" class="group block">
                        <span class="line-clamp-2 font-medium text-slate-800 group-hover:text-brand-600">{{ tr($item->judul) }}</span>
                        @if ($item->tanggal)
                            <span class="mt-0.5 block text-xs text-slate-500">{{ \App\Support\Situs::tanggal($item->tanggal) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </aside>
@endif
