<?php

namespace App\Support;

class Youtube
{
    private const ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    /**
     * Ambil ID video dari berbagai bentuk URL YouTube; null bila tidak valid.
     */
    public static function parseId(?string $input): ?string
    {
        $value = trim((string) $input);
        if ($value === '') {
            return null;
        }
        if (preg_match(self::ID_PATTERN, $value)) {
            return $value;
        }

        $parts = parse_url($value);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return null;
        }

        $host = preg_replace('/^(www\.|m\.)/', '', strtolower($parts['host']));
        $path = $parts['path'] ?? '';
        $id = null;

        if ($host === 'youtu.be') {
            $id = ltrim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            if ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = is_string($query['v'] ?? null) ? $query['v'] : null;
            } elseif (preg_match('#^/(embed|shorts|live)/([^/?\#]+)#', $path, $match)) {
                $id = $match[2];
            }
        }

        return $id !== null && preg_match(self::ID_PATTERN, $id) ? $id : null;
    }

    public static function thumbnail(string $id, string $size = 'hqdefault'): string
    {
        return "https://i.ytimg.com/vi/{$id}/{$size}.jpg";
    }
}
