<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('tr')) {
    /**
     * Ambil teks sesuai bahasa aktif dari nilai dua bahasa {"id": "...", "en": "..."}.
     * Bila versi bahasa itu kosong, dipakai versi Indonesia (fallback).
     *
     * @param  array<string, string|null>|string|null  $value
     */
    function tr(array|string|null $value, ?string $locale = null): ?string
    {
        if (! is_array($value)) {
            return filled($value) ? $value : null;
        }

        $locale ??= app()->getLocale();
        $text = $value[$locale] ?? null;

        if (blank($text) || $text === '<p></p>') {
            $text = $value[config('app.fallback_locale', 'id')] ?? null;
        }

        return filled($text) && $text !== '<p></p>' ? $text : null;
    }
}

if (! function_exists('media_url')) {
    /**
     * URL publik untuk file hasil upload admin (disk "uploads" → /uploads/...).
     */
    function media_url(?string $path): ?string
    {
        return filled($path) ? Storage::disk('uploads')->url($path) : null;
    }
}
