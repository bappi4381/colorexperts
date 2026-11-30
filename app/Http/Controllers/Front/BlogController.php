<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Post;
use App\Models\PostCategory;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BlogController extends Controller
{
    public function index(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        $division = $this->resolveDivision($prefix);
        $categorySlug = $request->string('category')->toString();

        $categories = PostCategory::query()
            ->whereHas('posts', function ($query) use ($division): void {
                $query->published()->forDivisionOrShared($division);
            })
            ->orderBy('name')
            ->get();

        $postsQuery = Post::query()
            ->with(['category', 'media'])
            ->published()
            ->forDivisionOrShared($division)
            ->orderByDesc('published_at');

        if ($categorySlug !== '') {
            $postsQuery->whereHas('category', fn ($query) => $query->where('slug', $categorySlug));
        }

        $posts = $postsQuery->paginate(9)->withQueryString();

        return view('front.blog.index', [
            'division' => $division,
            'page' => (object) [
                'title' => 'Blog',
                'meta_title' => 'Blog',
                'meta_description' => 'Articles and updates from '.$division->name.'.',
                'excerpt' => null,
                'blocks' => [],
            ],
            'menu' => $menus->tree($division, 'main'),
            'posts' => $posts,
            'categories' => $categories,
            'activeCategory' => $categorySlug,
        ]);
    }

    public function show(MenuService $menus, string $slug): View
    {
        return $this->showArticle($menus, $slug, null);
    }

    public function showForDivision(MenuService $menus, string $prefix, string $slug): View
    {
        return $this->showArticle($menus, $slug, $prefix);
    }

    private function showArticle(MenuService $menus, string $slug, ?string $prefix): View
    {
        $division = $this->resolveDivision($prefix);

        $post = Post::query()
            ->with(['category', 'media', 'division'])
            ->published()
            ->forDivisionOrShared($division)
            ->where('slug', $slug)
            ->first();

        if ($post === null) {
            throw new NotFoundHttpException;
        }

        $related = Post::query()
            ->with(['category', 'media'])
            ->published()
            ->forDivisionOrShared($division)
            ->whereKeyNot($post->id)
            ->when($post->category_id, fn ($query) => $query->where('category_id', $post->category_id))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('front.blog.show', [
            'division' => $division,
            'page' => (object) [
                'title' => $post->title,
                'meta_title' => $post->meta_title ?: $post->title,
                'meta_description' => $post->meta_description ?: $post->excerpt,
                'excerpt' => $post->excerpt,
                'blocks' => [],
                'og_image' => $post->getFirstMediaUrl('featured_image') ?: null,
            ],
            'menu' => $menus->tree($division, 'main'),
            'post' => $post,
            'related' => $related,
        ]);
    }

    private function resolveDivision(?string $prefix): Division
    {
        if ($prefix === null || $prefix === '') {
            $division = Division::image();
        } elseif ($prefix === 'video') {
            $division = Division::video();
        } elseif ($prefix === 'it') {
            $division = Division::it();
        } else {
            throw new NotFoundHttpException;
        }

        if ($division === null || ! $division->is_active) {
            throw new NotFoundHttpException;
        }

        return $division;
    }
}
