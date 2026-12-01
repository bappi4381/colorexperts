<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Models\Division;
use App\Models\Order;
use App\Services\OrderPaymentService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class PaymentForm extends Component
{
    #[Locked]
    public int $divisionId;

    public string $job_id = '';

    public string $website_url = '';

    public bool $lookedUp = false;

    #[Locked]
    public ?int $orderId = null;

    #[Locked]
    public string $amountDisplay = '';

    #[Locked]
    public string $currencyDisplay = '';

    #[Locked]
    public string $clientNameDisplay = '';

    public function mount(Division $division): void
    {
        abort_unless($division->has_payment, 404);

        $this->divisionId = $division->id;
    }

    public function lookup(): void
    {
        if (filled($this->website_url)) {
            return;
        }

        $this->validate([
            'job_id' => ['required', 'string', 'max:64'],
        ]);

        $rateKey = 'payment-lookup:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            throw ValidationException::withMessages([
                'job_id' => 'Too many attempts. Please try again later.',
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $jobId = strtoupper(trim($this->job_id));
        $this->job_id = $jobId;

        $order = Order::query()
            ->with('division')
            ->where('job_id', $jobId)
            ->where('division_id', $this->divisionId)
            ->first();

        if (
            $order === null
            || ! $order->isPayable()
            || ! $order->division?->has_payment
        ) {
            $this->resetLookup();

            throw ValidationException::withMessages([
                'job_id' => 'We could not find a payable invoice for that Job ID.',
            ]);
        }

        $this->orderId = $order->id;
        $this->amountDisplay = number_format((float) $order->amount, 2, '.', '');
        $this->currencyDisplay = strtoupper($order->currency);
        $this->clientNameDisplay = Order::maskClientName((string) $order->client_name);
        $this->lookedUp = true;
    }

    public function resetLookup(): void
    {
        $this->lookedUp = false;
        $this->orderId = null;
        $this->amountDisplay = '';
        $this->currencyDisplay = '';
        $this->clientNameDisplay = '';
    }

    public function pay(OrderPaymentService $payments)
    {
        if (filled($this->website_url)) {
            return;
        }

        if (! $this->lookedUp || $this->orderId === null) {
            throw ValidationException::withMessages([
                'job_id' => 'Look up your Job ID before paying.',
            ]);
        }

        $rateKey = 'payment-pay:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            throw ValidationException::withMessages([
                'job_id' => 'Too many attempts. Please try again later.',
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $order = Order::query()
            ->with('division')
            ->whereKey($this->orderId)
            ->where('division_id', $this->divisionId)
            ->first();

        if ($order === null || ! $order->isPayable()) {
            $this->resetLookup();

            throw ValidationException::withMessages([
                'job_id' => 'We could not find a payable invoice for that Job ID.',
            ]);
        }

        if ($order->status === OrderStatus::Paid) {
            throw ValidationException::withMessages([
                'job_id' => 'This invoice has already been paid.',
            ]);
        }

        $division = $order->division;
        $prefix = $division?->url_prefix;

        $returnUrl = $prefix
            ? url('/'.$prefix.'/payment/paypal/return')
            : url('/payment/paypal/return');
        $cancelUrl = $prefix
            ? url('/'.$prefix.'/payment/paypal/cancel')
            : url('/payment/paypal/cancel');

        if (app()->environment('production')) {
            $returnUrl = preg_replace('#^http://#', 'https://', $returnUrl) ?? $returnUrl;
            $cancelUrl = preg_replace('#^http://#', 'https://', $cancelUrl) ?? $cancelUrl;
        }

        try {
            $checkout = $payments->beginCheckout($order, $returnUrl, $cancelUrl);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'job_id' => 'Unable to start PayPal checkout right now. Please try again shortly.',
            ]);
        }

        return redirect()->away($checkout['approval_url']);
    }

    public function render(SettingsService $settings)
    {
        $division = Division::query()->findOrFail($this->divisionId);
        $payTo = (string) $settings->get(
            'pay_to_name',
            'Color Experts International, Inc',
            $division,
        );

        return view('livewire.payment-form', [
            'division' => $division,
            'payTo' => $payTo,
        ]);
    }
}
