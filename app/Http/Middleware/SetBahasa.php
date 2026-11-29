<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengatur bahasa dari awalan URL (/id/... atau /en/...).
 */
class SetBahasa
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bahasa = (string) $request->route('lang');

        app()->setLocale($bahasa);
        Carbon::setLocale($bahasa);

        // route('...') otomatis memakai bahasa aktif tanpa perlu menulis 'lang' setiap kali.
        URL::defaults(['lang' => $bahasa]);

        // Parameter {lang} dibuang agar tidak ikut masuk ke argumen controller.
        $request->route()->forgetParameter('lang');

        return $next($request);
    }
}
