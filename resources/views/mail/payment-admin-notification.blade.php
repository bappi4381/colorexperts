<x-mail::message>
# Payment received

**Job ID:** {{ $payment->order->job_id }}  
**Division:** {{ $payment->order->division?->name }}  
**Client:** {{ $payment->order->client_name }} ({{ $payment->order->client_email }})  
**Amount:** {{ strtoupper($payment->currency) }} {{ number_format((float) $payment->amount, 2) }}  
**PayPal order:** {{ $payment->paypal_order_id }}  
**Capture:** {{ $payment->paypal_capture_id ?: '—' }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
