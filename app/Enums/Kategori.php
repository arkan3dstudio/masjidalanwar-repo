<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Satu sumber kebenaran untuk kategori konten: dipakai admin, routing, menu, dan sitemap.
 */
enum Kategori: string implements HasLabel
{
    case Berita = 'berita';
    case Agenda = 'agenda';
    case Artikel = 'artikel';
    case Kajian = 'kajian';
    case Pengumuman = 'pengumuman';
    case Buletin = 'buletin';
    case Video = 'video';
    case Layanan = 'layanan';

    /**
     * Label kategori sesuai bahasa (default: bahasa aktif).
     */
    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return match ($this) {
            self::Berita => $locale === 'en' ? 'News' : 'Berita',
            self::Agenda => $locale === 'en' ? 'Events' : 'Agenda',
            self::Artikel => $locale === 'en' ? 'Articles' : 'Artikel',
            self::Kajian => $locale === 'en' ? 'Lectures' : 'Kajian',
            self::Pengumuman => $locale === 'en' ? 'Announcements' : 'Pengumuman',
            self::Buletin => $locale === 'en' ? 'Bulletin' : 'Buletin',
            self::Video => $locale === 'en' ? 'Videos' : 'Video',
            self::Layanan => $locale === 'en' ? 'Services' : 'Layanan',
        };
    }

    public function getLabel(): string
    {
        return $this->label('id');
    }
}
