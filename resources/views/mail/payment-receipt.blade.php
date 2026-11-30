<x-mail::message>
# Payment receipt

Thank you for your payment.

**Job ID:** {{ $payment->order->job_id }}  
**Amount:** {{ strtoupper($payment->currency) }} {{ number_format((float) $payment->amount, 2) }}  
**Paid at:** {{ optional($payment->paid_at)->toDayDateTimeString() ?? now()->toDayDateTimeString() }}

If you have questions about this invoice, reply to this email or contact our team.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
