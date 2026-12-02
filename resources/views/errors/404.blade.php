{{-- Halaman 404 mandiri (tidak bergantung pada database agar selalu bisa tampil). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — Masjid Al-Anwar</title>
    <link rel="icon" href="{{ \App\Support\Situs::asetBerversi('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ \App\Support\Situs::asetBerversi('favicon-96.png') }}">
    <meta name="robots" content="noindex">
    @vite(['resources/css/app.css'])
    @if ($temaSitus = \App\Support\TampilanJam::temaSitus())
        {{-- Warna website ikut tema Jam Digital (Admin → Jam Digital → Font & warna) --}}
        <style>body { {!! $temaSitus['variabel'] !!} }</style>
    @endif
</head>
<body class="font-sans">
    <div class="container-page flex min-h-screen flex-col items-center justify-center py-20 text-center">
        <span class="mb-6 flex size-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
            <x-ikon nama="mosque" class="size-8" />
        </span>
        <h1 class="text-3xl font-bold text-brand-900">404</h1>
        <p class="mt-2 text-slate-600">Halaman tidak ditemukan · Page not found</p>
        <a href="/id" class="mt-6 rounded-full bg-brand-700 px-6 py-2.5 font-semibold text-white hover:bg-brand-600">Beranda</a>
    </div>
</body>
</html>
