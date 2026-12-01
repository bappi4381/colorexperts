<?php

namespace App\Http\Controllers\Front;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\MenuService;
use App\Support\CurrentDivision;
use App\Support\PathCanonical;
use App\Support\ReservedSlugs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PageController extends Controller
{
    public function __invoke(Request $request, MenuService $menus, string $slug): View|RedirectResponse
    {
        if (ReservedSlugs::contains($slug)) {
            throw new NotFoundHttpException;
        }

        $page = Page::query()
            ->with('division')
            ->where('slug', $slug)
            ->where('status', PageStatus::Published)
            ->first();

        if ($page === null) {
            throw new NotFoundHttpException;
        }

        if ($page->is_home) {
            return new RedirectResponse(PathCanonical::siteUrl($page->publicUrl()));
        }

        $division = CurrentDivision::fromPage($page);

        return view('front.page', [
            'division' => $division,
            'page' => $page,
            'menu' => $menus->tree($division, 'main'),
        ]);
    }
}
