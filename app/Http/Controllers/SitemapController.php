<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use App\Support\Situs;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $entri = [];

        foreach (Situs::BAHASA as $lang) {
            $entri[] = ['loc' => route('beranda', ['lang' => $lang]), 'changefreq' => 'daily', 'priority' => '1.0'];
            foreach (['profil' => 'profil', 'kepengurusan' => 'profil.kepengurusan', 'donasi' => 'donasi'] as $halaman => $rute) {
                if (Situs::halamanTampil($halaman)) {
                    $entri[] = ['loc' => route($rute, ['lang' => $lang]), 'changefreq' => 'monthly'];
                }
            }
            foreach (Situs::kategoriAktif() as $kategori) {
                $entri[] = ['loc' => route('informasi.index', ['lang' => $lang, 'kategori' => $kategori->value]), 'changefreq' => 'daily'];
            }
        }

        Informasi::query()->terbit()->select(['slug', 'kategori', 'updated_at'])
            ->whereIn('kategori', array_column(Situs::kategoriAktif(), 'value'))
            ->orderBy('id')
            ->each(function (Informasi $item) use (&$entri): void {
                foreach (Situs::BAHASA as $lang) {
                    $entri[] = ['loc' => $item->url($lang), 'lastmod' => $item->updated_at?->toAtomString()];
                }
            });

        return response()
            ->view('sitemap', ['entri' => $entri])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $isi = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ]);

        return response($isi)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
