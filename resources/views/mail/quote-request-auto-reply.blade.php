<x-mail::message>
# Thanks, {{ $quoteRequest->name }}

We received your quote request for **{{ $quoteRequest->division?->name }}**. Our team will review it and reply soon.

@if (filled($quoteRequest->service))
**Service:** {{ $quoteRequest->service }}
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
