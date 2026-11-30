<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PaymentController extends Controller
{
    public function show(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        $division = $this->resolveDivision($prefix);

        if (! $division->has_payment) {
            throw new NotFoundHttpException;
        }

        return view('front.payment', [
            'division' => $division,
            'page' => (object) [
                'title' => 'Payment',
                'meta_title' => 'Payment',
                'meta_description' => null,
                'excerpt' => null,
                'blocks' => [],
            ],
            'menu' => $menus->tree($division, 'main'),
            'status' => null,
        ]);
    }

    public function success(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        return $this->statusPage($menus, $prefix, 'success', 'Payment successful', 'Thank you. Your payment was received and a receipt has been emailed to you.');
    }

    public function cancelled(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        return $this->statusPage($menus, $prefix, 'cancelled', 'Payment cancelled', 'You cancelled the PayPal checkout. No charge was made. You can try again with your Job ID whenever you are ready.');
    }

    public function failed(Request $request, MenuService $menus, ?string $prefix = null): View
    {
        return $this->statusPage($menus, $prefix, 'failed', 'Payment failed', 'We could not complete this payment. Please contact us with your Job ID if you need help.');
    }

    private function statusPage(MenuService $menus, ?string $prefix, string $status, string $title, string $message): View
    {
        $division = $this->resolveDivision($prefix);

        if (! $division->has_payment) {
            throw new NotFoundHttpException;
        }

        return view('front.payment', [
            'division' => $division,
            'page' => (object) [
                'title' => $title,
                'meta_title' => $title,
                'meta_description' => null,
                'excerpt' => null,
                'blocks' => [],
            ],
            'menu' => $menus->tree($division, 'main'),
            'status' => $status,
            'statusTitle' => $title,
            'statusMessage' => $message,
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
