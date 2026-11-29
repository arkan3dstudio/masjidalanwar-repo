<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Situs;
use Illuminate\Contracts\View\View;

class ProfilController extends Controller
{
    public function index(): View
    {
        abort_unless(Situs::halamanTampil('profil'), 404);

        return view('profil.index', ['profil' => Setting::ambil('profil')]);
    }

    public function kepengurusan(): View
    {
        abort_unless(Situs::halamanTampil('kepengurusan'), 404);

        $profil = Setting::ambil('profil');

        // Kelompokkan berdasarkan "kelompok", urutan mengikuti isian di admin.
        $kelompok = collect($profil['kepengurusan'] ?? [])
            ->groupBy(fn (array $orang): string => trim((string) tr($orang['kelompok'] ?? null)));

        return view('profil.kepengurusan', [
            'periode' => $profil['periode'] ?? null,
            'kelompok' => $kelompok,
        ]);
    }
}
