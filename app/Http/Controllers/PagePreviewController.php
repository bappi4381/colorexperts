<?php

namespace App\Http\Controllers;

use App\Blocks\BlockRegistry;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PagePreviewController extends Controller
{
    public function __invoke(Request $request, Page $page, BlockRegistry $blocks): View
    {
        abort_unless($request->user()?->hasAnyRole(['Super Admin', 'Editor']), 403);

        return view('pages.preview', [
            'page' => $page,
            'blocks' => $page->blocks ?? [],
            'registry' => $blocks,
        ]);
    }
}
