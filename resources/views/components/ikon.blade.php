{{-- Ikon garis sederhana (SVG orisinal). Pakai: <x-ikon nama="calendar" class="size-4" /> --}}
@props(['nama', 'platform' => null])

<svg {{ $attributes->merge(['class' => 'size-5', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
    @switch($nama)
        @case('calendar')<rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 11h18" />@break
        @case('clock')<circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />@break
        @case('pin')<path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z" /><circle cx="12" cy="10" r="2.5" />@break
        @case('chevron-down')<path d="m6 9 6 6 6-6" />@break
        @case('chevron-right')<path d="m9 6 6 6-6 6" />@break
        @case('arrow-up')<path d="M12 19V5M5 12l7-7 7 7" />@break
        @case('arrow-right')<path d="M5 12h14M13 5l7 7-7 7" />@break
        @case('menu')<path d="M4 6h16M4 12h16M4 18h16" />@break
        @case('close')<path d="M6 6l12 12M18 6 6 18" />@break
        @case('play')<path fill="currentColor" stroke="none" d="M8 5.5v13a1 1 0 0 0 1.5.86l10.4-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z" />@break
        @case('phone')<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2" />@break
        @case('mail')<rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3 7 9 6 9-6" />@break
        @case('mosque')<path d="M12 3c2 2 4 3 4 6H8c0-3 2-4 4-6zM6 21V11h12v10M4 21h16M10 21v-4a2 2 0 0 1 4 0v4M3 21V8M21 21V8" />@break
        @case('heart')<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" />@break
        @case('share')<circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" /><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4" />@break
        @case('sosial')
            @switch($platform)
                @case('instagram')<rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="1" fill="currentColor" />@break
                @case('youtube')<rect x="2" y="5" width="20" height="14" rx="4" /><path d="m10 9 5 3-5 3z" fill="currentColor" />@break
                @case('facebook')<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z" />@break
                @case('tiktok')<path d="M14 3v11a3.5 3.5 0 1 1-3.5-3.5M14 3c.5 3 2.5 5 5.5 5" />@break
                @default<path d="M4 4l16 16M20 4 4 20" />
            @endswitch
            @break
    @endswitch
</svg>
