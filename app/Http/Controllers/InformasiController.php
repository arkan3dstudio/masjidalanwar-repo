<?php

namespace App\Http\Controllers;

use App\Enums\Kategori;
use App\Models\Informasi;
use App\Support\Situs;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class InformasiController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(string $kategori): View|RedirectResponse
    {
        $kategori = $this->kategoriAktif($kategori);

        $daftar = Informasi::query()->terbit()->dalamKategori($kategori)
            ->urutTerbaru()
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        // Nomor halaman melebihi jumlah halaman → arahkan ke halaman terakhir.
        if ($daftar->lastPage() > 0 && $daftar->currentPage() > $daftar->lastPage() && $daftar->total() > 0) {
            return redirect()->to($daftar->url($daftar->lastPage()));
        }

        return view('informasi.index', [
            'kategori' => $kategori,
            'daftar' => $daftar,
            'terbaru' => Informasi::query()->terbit()->dalamKategori($kategori)->urutTerbaru()->limit(5)->get(),
        ]);
    }

    public function show(string $kategori, string $slug): View
    {
        $kategori = $this->kategoriAktif($kategori);

        $item = Informasi::query()->terbit()->dalamKategori($kategori)
            ->where('slug', $slug)
            ->with('tags')
            ->firstOrFail();

        return view('informasi.show', [
            'kategori' => $kategori,
            'item' => $item,
            'terkait' => Informasi::query()->terbit()->dalamKategori($kategori)
                ->whereKeyNot($item->getKey())
                ->urutTerbaru()->limit(5)->get(),
        ]);
    }

    /**
     * Kategori dari URL; kategori yang dinonaktifkan admin dianggap tidak ada (404).
     */
    private function kategoriAktif(string $nilai): Kategori
    {
        $kategori = Kategori::from($nilai);

        abort_unless(Situs::kategoriTampil($kategori), 404);

        return $kategori;
    }
}
