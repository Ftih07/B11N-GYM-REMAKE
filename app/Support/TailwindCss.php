<?php

namespace App\Support;

use InvalidArgumentException;

/** URL CSS Tailwind hasil build per halaman (public/css/tw, dibuat `sail npm run build:css`). */
class TailwindCss
{
    private static ?array $pages = null;

    public static function url(string $page): string
    {
        self::$pages ??= json_decode((string) @file_get_contents(public_path('css/tw/manifest.json')), true)['pages'] ?? [];

        $version = self::$pages[$page]
            ?? throw new InvalidArgumentException("CSS Tailwind [{$page}] belum di-build. Jalankan: ./vendor/bin/sail npm run build:css");

        return asset("css/tw/{$page}.css").'?v='.$version;
    }
}
