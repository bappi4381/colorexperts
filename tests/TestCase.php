<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Uri;

abstract class TestCase extends BaseTestCase
{
    /**
     * Preserve trailing slashes so CMS canonical-URL tests can hit /{slug}/ routes.
     * Laravel's default helper trims them via url() + trim(..., '/').
     *
     * @param  Uri|string  $uri
     */
    protected function prepareUrlForRequest($uri): string
    {
        $uri = $uri instanceof Uri ? $uri->value() : $uri;
        $preserveTrailingSlash = is_string($uri) && $uri !== '/' && str_ends_with($uri, '/');

        if (str_starts_with($uri, '/')) {
            $uri = substr($uri, 1);
        }

        $url = trim(url($uri), '/');

        if ($preserveTrailingSlash) {
            $url .= '/';
        }

        return $url;
    }
}
