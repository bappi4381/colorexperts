<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\OrderPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class PayPalController extends Controller
{
    public function return(Request $request, OrderPaymentService $payments, ?string $prefix = null): RedirectResponse
    {
        $division = $this->resolveDivision($prefix);

        if (! $division->has_payment) {
            throw new NotFoundHttpException;
        }

        $paypalOrderId = (string) $request->query('token', '');

        if ($paypalOrderId === '') {
            return redirect()->to($this->statusPath($division, 'failed'));
        }

        try {
            $payments->captureApprovedPayment($paypalOrderId);

            return redirect()->to($this->statusPath($division, 'success'));
        } catch (Throwable $exception) {
            Log::warning('PayPal return capture failed', [
                'paypal_order_id' => $paypalOrderId,
                'message' => $exception->getMessage(),
            ]);

            return redirect()->to($this->statusPath($division, 'failed'));
        }
    }

    public function cancel(Request $request, ?string $prefix = null): RedirectResponse
    {
        $division = $this->resolveDivision($prefix);

        if (! $division->has_payment) {
            throw new NotFoundHttpException;
        }

        return redirect()->to($this->statusPath($division, 'cancelled'));
    }

    private function statusPath(Division $division, string $status): string
    {
        $base = blank($division->url_prefix) ? '/payment' : '/'.$division->url_prefix.'/payment';

        return $base.'/'.$status;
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
