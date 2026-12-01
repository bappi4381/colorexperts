<?php

namespace App\Support;

class PathCanonical
{
    /**
     * Top-level path segments that must never receive forced trailing-slash redirects.
     *
     * @return list<string>
     */
    public static function trailingSlashExemptSegments(): array
    {
        return [
            'admin',
            'video',
            'it',
            'blog',
            'portfolio',
            'api',
            'storage',
            'livewire',
            'login',
            'logout',
            'robots.txt',
            'sitemap.xml',
            'up',
            'get-a-quote',
            'contact',
            'upload-files',
            'payment',
            'preview',
            'webhooks',
            'quote',
            'internal',
            'filament',
            'vendor',
            '_debugbar',
            'horizon',
            'telescope',
        ];
    }

    /**
     * Normalize a path or slug for redirect lookup (no leading/trailing slash).
     */
    public static function normalizeKey(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?? $path;
        $path = str_replace('\\', '/', $path);

        return strtolower(trim($path, '/'));
    }

    /**
     * Ensure a site path uses a trailing slash, except bare "/".
     */
    public static function withTrailingSlash(string $path): string
    {
        $query = '';
        $hash = '';

        if (str_contains($path, '#')) {
            [$path, $hash] = explode('#', $path, 2);
            $hash = '#'.$hash;
        }

        if (str_contains($path, '?')) {
            [$path, $query] = explode('?', $path, 2);
            $query = '?'.$query;
        }

        if (preg_match('#^https?://#i', $path) === 1) {
            $parts = parse_url($path);
            $scheme = $parts['scheme'] ?? 'https';
            $host = $parts['host'] ?? '';
            $port = isset($parts['port']) ? ':'.$parts['port'] : '';
            $urlPath = $parts['path'] ?? '/';
            $urlPath = self::withTrailingSlash($urlPath);

            return $scheme.'://'.$host.$port.$urlPath.$query.$hash;
        }

        if ($path === '' || $path === '/') {
            return '/'.$query.$hash;
        }

        $normalized = '/'.trim($path, '/').'/';

        return $normalized.$query.$hash;
    }

    public static function isExemptFromTrailingSlash(string $path): bool
    {
        $key = self::normalizeKey($path);

        if ($key === '') {
            return true;
        }

        $segment = explode('/', $key)[0];

        return in_array($segment, self::trailingSlashExemptSegments(), true);
    }

    /**
     * Absolute redirect target for a stored to_path.
     */
    public static function absoluteUrl(string $toPath, string $schemeAndHttpHost): string
    {
        if (preg_match('#^https?://#i', $toPath) === 1) {
            return $toPath;
        }

        return rtrim($schemeAndHttpHost, '/').self::withTrailingSlash($toPath);
    }

    /**
     * Build an absolute site URL without Laravel UrlGenerator stripping trailing slashes.
     */
    public static function siteUrl(string $path, ?string $root = null): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        $root ??= rtrim((string) config('app.url'), '/');

        if ($path === '' || $path === '/') {
            return $root === '' ? '/' : $root;
        }

        return $root.'/'.ltrim($path, '/');
    }
}
