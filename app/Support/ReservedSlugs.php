<?php

namespace App\Support;

class ReservedSlugs
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            'admin',
            'video',
            'it',
            'blog',
            'portfolio',
            'api',
            'storage',
            'login',
            'logout',
            'robots.txt',
            'sitemap.xml',
            'up',
        ];
    }

    public static function contains(string $slug): bool
    {
        return in_array(strtolower($slug), self::all(), true);
    }
}
