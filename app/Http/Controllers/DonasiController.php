<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Situs;
use Illuminate\Contracts\View\View;

class DonasiController extends Controller
{
    public function __invoke(): View
    {
        abort_unless(Situs::halamanTampil('donasi'), 404);

        return view('donasi', ['donasi' => Setting::ambil('donasi')]);
    }
}
