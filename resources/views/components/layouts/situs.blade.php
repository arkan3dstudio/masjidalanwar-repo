{{-- Kerangka semua halaman publik: <head>, header, isi, footer. --}}
@props(['judul' => null, 'deskripsi' => null, 'gambar' => null, 'jenis' => 'website'])

@php
    $namaMasjid = \App\Support\Situs::namaMasjid();
    $judulLengkap = $judul ? "{$judul} — {$namaMasjid}" : $namaMasjid;
    $deskripsi ??= tr(\App\Support\Situs::pengaturan()['deskripsi'] ?? null);
    $canonical = url()->current();
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judulLengkap }}</title>
    <link rel="icon" href="{{ \App\Support\Situs::asetBerversi('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ \App\Support\Situs::asetBerversi('favicon-96.png') }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\Situs::asetBerversi('apple-touch-icon.png') }}">
    @if ($deskripsi)
        <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($deskripsi), 160) }}">
    @endif
    <link rel="canonical" href="{{ $canonical }}">
    @foreach (\App\Support\Situs::BAHASA as $bahasa)
        <link rel="alternate" hreflang="{{ $bahasa }}" href="{{ \App\Support\Situs::urlBahasa($bahasa) }}">
    @endforeach
    <meta property="og:site_name" content="{{ $namaMasjid }}">
    <meta property="og:title" content="{{ $judulLengkap }}">
    <meta property="og:type" content="{{ $jenis }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'id_ID' }}">
    @if ($gambar)
        <meta property="og:image" content="{{ url($gambar) }}">
    @endif
    <meta name="theme-color" content="{{ \App\Support\TampilanJam::temaSitus()['warnaTema'] ?? '#0b6249' }}">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($temaSitus = \App\Support\TampilanJam::temaSitus())
        {{-- Warna website ikut tema Jam Digital (Admin → Jam Digital → Font & warna) --}}
        <style>body { {!! $temaSitus['variabel'] !!} }</style>
    @endif
</head>
<body class="flex min-h-screen flex-col font-sans">
    <x-header />
    <main class="flex-1">
        {{ $slot }}
    </main>
    <x-footer />

    <button type="button" x-cloak
            x-data="{ tampil: false }"
            x-init="tampil = window.scrollY > 400"
            @scroll.window.passive="tampil = window.scrollY > 400"
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            :class="tampil ? 'opacity-100' : 'pointer-events-none opacity-0'"
            class="fixed bottom-6 right-6 z-40 flex size-11 items-center justify-center rounded-full bg-brand-700 text-white shadow-lg transition hover:bg-brand-600"
            aria-label="{{ __('situs.common.ke_atas') }}">
        <x-ikon nama="arrow-up" />
    </button>
</body>
</html>
