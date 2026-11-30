<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContactController extends Controller
{
    public function __invoke(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        $division = $this->resolveDivision($prefix);

        return view('front.contact', [
            'division' => $division,
            'page' => (object) [
                'title' => 'Contact',
                'meta_title' => 'Contact',
                'meta_description' => null,
                'excerpt' => null,
                'blocks' => [],
            ],
            'menu' => $menus->tree($division, 'main'),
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
