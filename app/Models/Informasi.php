<?php

namespace App\Models;

use App\Enums\Kategori;
use App\Enums\StatusKonten;
use App\Support\Youtube;
use Database\Factories\InformasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Satu model untuk semua konten. Kolom judul/ringkasan/isi/agenda_tempat berisi dua bahasa.
 *
 * @property array<string, string|null> $judul
 * @property array<string, string|null>|null $ringkasan
 * @property array<string, string|null>|null $isi
 * @property array<string, string|null>|null $agenda_tempat
 * @property Kategori $kategori
 * @property StatusKonten $status
 */
#[Fillable([
    'judul', 'slug', 'kategori', 'sub_kategori', 'tanggal', 'gambar', 'ringkasan', 'isi',
    'agenda_mulai', 'agenda_selesai', 'agenda_tempat', 'agenda_tautan', 'waktu_rutin', 'youtube_url',
    'meta_judul', 'meta_deskripsi', 'status', 'tampil_beranda',
])]
class Informasi extends Model
{
    /** @use HasFactory<InformasiFactory> */
    use HasFactory;

    protected $table = 'informasi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'judul' => 'array',
            'ringkasan' => 'array',
            'isi' => 'array',
            'agenda_tempat' => 'array',
            'waktu_rutin' => 'array',
            'tanggal' => 'datetime',
            'agenda_mulai' => 'datetime',
            'agenda_selesai' => 'datetime',
            'kategori' => Kategori::class,
            'status' => StatusKonten::class,
            'tampil_beranda' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Slug kosong → dibuat otomatis dari judul bahasa Indonesia, dijamin unik.
        static::saving(function (Informasi $informasi): void {
            $base = Str::limit(Str::slug($informasi->slug ?: ($informasi->judul['id'] ?? '')) ?: 'konten', 120, '');
            $slug = $base;
            $counter = 2;
            while (static::query()->where('slug', $slug)->whereKeyNot($informasi->getKey())->exists()) {
                $slug = Str::limit($base, 115, '').'-'.$counter++;
            }
            $informasi->slug = $slug;
        });
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Pengunjung hanya melihat konten berstatus terbit.
     */
    #[Scope]
    protected function terbit(Builder $query): void
    {
        $query->where('status', StatusKonten::Published);
    }

    /**
     * Urut terbaru menurut tanggal; konten tanpa tanggal (mis. kajian) memakai waktu dibuat.
     */
    #[Scope]
    protected function urutTerbaru(Builder $query): void
    {
        $query->orderByRaw('COALESCE(tanggal, created_at) DESC');
    }

    /**
     * Konten yang diizinkan tampil di beranda (saklar per konten di admin).
     */
    #[Scope]
    protected function diBeranda(Builder $query): void
    {
        $query->where('tampil_beranda', true);
    }

    #[Scope]
    protected function dalamKategori(Builder $query, Kategori $kategori): void
    {
        $query->where('kategori', $kategori);
    }

    public function youtubeId(): ?string
    {
        return $this->kategori === Kategori::Video ? Youtube::parseId($this->youtube_url) : null;
    }

    /**
     * Waktu & tempat acara (agenda/kajian), mis. "Ahad, 6 Desember 2026 · 06:00 · Ruang Utama Masjid"
     * atau untuk kajian pekanan "Setiap Ahad, ba'da Subuh · Serambi Masjid".
     * Bagian yang tidak diisi dilewati (tanggal tidak pernah dikarang); null bila semuanya kosong.
     */
    public function keteranganWaktu(): ?string
    {
        $mulai = $this->agenda_mulai?->locale(app()->getLocale());

        $bagian = array_filter([
            $mulai ? __('situs.jam.hari')[$mulai->dayOfWeek].', '.$mulai->translatedFormat('j F Y') : null,
            $mulai?->format('H:i'),
            tr($this->waktu_rutin),
            tr($this->agenda_tempat),
        ]);

        return $bagian === [] ? null : implode(' · ', $bagian);
    }

    public function gambarUrl(): ?string
    {
        return media_url($this->gambar);
    }

    /**
     * Gambar untuk kartu: gambar utama, atau thumbnail YouTube untuk video.
     */
    public function gambarKartu(): ?string
    {
        if ($url = $this->gambarUrl()) {
            return $url;
        }

        return ($id = $this->youtubeId()) ? Youtube::thumbnail($id) : null;
    }

    public function url(?string $locale = null): string
    {
        return route('informasi.show', [
            'lang' => $locale ?? app()->getLocale(),
            'kategori' => $this->kategori->value,
            'slug' => $this->slug,
        ]);
    }
}
