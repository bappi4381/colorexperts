<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\PortfolioItem;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PortfolioController extends Controller
{
    public function __invoke(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        $division = $this->resolveDivision($prefix);
        $filterSlug = $request->string('division')->toString();

        $filterDivision = null;

        if ($filterSlug !== '') {
            $filterDivision = Division::query()
                ->where('is_active', true)
                ->where(function ($query) use ($filterSlug): void {
                    $query->where('slug', $filterSlug)
                        ->orWhere('url_prefix', $filterSlug);
                })
                ->first();

            if ($filterDivision === null) {
                throw new NotFoundHttpException;
            }
        }

        $itemsQuery = PortfolioItem::query()
            ->with(['division', 'media'])
            ->active()
            ->orderBy('sort_order')
            ->orderBy('title');

        if ($filterDivision) {
            $itemsQuery->where('division_id', $filterDivision->id);
        }

        $items = $itemsQuery->get();

        return view('front.portfolio', [
            'division' => $division,
            'page' => (object) [
                'title' => 'Portfolio',
                'meta_title' => 'Portfolio',
                'meta_description' => 'Selected work from Color Experts.',
                'excerpt' => null,
                'blocks' => [],
            ],
            'menu' => $menus->tree($division, 'main'),
            'items' => $items,
            'divisions' => Division::navigation(),
            'activeFilter' => $filterDivision?->slug,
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
