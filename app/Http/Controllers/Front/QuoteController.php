<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class QuoteController extends Controller
{
    public function __invoke(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        $division = $this->resolveDivision($prefix);

        if (! $division->has_quote) {
            throw new NotFoundHttpException;
        }

        return view('front.quote', [
            'division' => $division,
            'page' => (object) [
                'title' => 'Get a Quote',
                'meta_title' => 'Get a Quote',
                'meta_description' => null,
                'excerpt' => null,
                'blocks' => [],
            ],
            'menu' => $menus->tree($division, 'main'),
            'faqItems' => $this->faqItems($division),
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

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function faqItems(Division $division): array
    {
        return [
            [
                'question' => 'What files should I upload?',
                'answer' => 'Upload sample files that represent the work. For large raw footage, share a download link in the instructions box.',
            ],
            [
                'question' => 'How fast do you reply?',
                'answer' => 'We usually reply within the timeframe shown under the form. Complex briefs may take a little longer.',
            ],
            [
                'question' => 'Does '.$division->name.' support quotes?',
                'answer' => $division->has_quote
                    ? 'Yes — submit this form and our team will send pricing and next steps.'
                    : 'This division does not accept quote requests online.',
            ],
        ];
    }
}
