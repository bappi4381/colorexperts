<?php

namespace App\Http\Controllers\Front;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Page;
use App\Models\Post;
use App\Support\PathCanonical;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [];

        foreach (Division::navigation() as $division) {
            $urls[] = [
                'loc' => url($division->homeUrl()),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ];

            $urls[] = [
                'loc' => url($division->blogUrl()),
                'changefreq' => 'daily',
                'priority' => '0.7',
            ];

            $urls[] = [
                'loc' => url($division->portfolioUrl()),
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];

            $urls[] = [
                'loc' => url($division->isIt() || ! $division->has_quote
                    ? (blank($division->url_prefix) ? '/contact' : '/'.$division->url_prefix.'/contact')
                    : $division->primaryCtaUrl()),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        $pages = Page::query()
            ->with('division')
            ->where('status', PageStatus::Published)
            ->where('is_home', false)
            ->orderBy('slug')
            ->get();

        foreach ($pages as $page) {
            if ($page->shouldNoindex()) {
                continue;
            }

            $urls[] = [
                'loc' => PathCanonical::siteUrl($page->publicUrl()),
                'changefreq' => 'weekly',
                'priority' => '0.6',
                'lastmod' => optional($page->updated_at)?->toAtomString(),
            ];
        }

        $posts = Post::query()
            ->published()
            ->orderByDesc('published_at')
            ->get(['slug', 'division_id', 'published_at', 'updated_at']);

        $divisionsById = Division::query()->get()->keyBy('id');
        $defaultDivision = Division::image();

        foreach ($posts as $post) {
            $division = $post->division_id
                ? $divisionsById->get($post->division_id)
                : $defaultDivision;

            if ($division === null) {
                continue;
            }

            $urls[] = [
                'loc' => url($division->blogUrl($post->slug)),
                'changefreq' => 'monthly',
                'priority' => '0.5',
                'lastmod' => optional($post->updated_at ?? $post->published_at)?->toAtomString(),
            ];
        }

        $xml = view('front.sitemap', ['urls' => $urls])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
