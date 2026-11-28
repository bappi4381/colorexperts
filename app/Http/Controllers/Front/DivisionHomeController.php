<?php

namespace App\Http\Controllers\Front;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\MenuService;
use App\Support\CurrentDivision;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DivisionHomeController extends Controller
{
    public function __invoke(Request $request, MenuService $menus): View
    {
        $prefix = match ($request->path()) {
            '/', '' => null,
            'video' => 'video',
            'it' => 'it',
            default => null,
        };

        $division = CurrentDivision::fromRoutePrefix($prefix);

        $page = Page::query()
            ->with('division')
            ->where('division_id', $division->id)
            ->where('is_home', true)
            ->where('status', PageStatus::Published)
            ->firstOrFail();

        return view('front.page', [
            'division' => $division,
            'page' => $page,
            'menu' => $menus->tree($division, 'main'),
        ]);
    }
}
