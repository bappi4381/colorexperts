<x-mail::message>
# New quote request

**Division:** {{ $quoteRequest->division?->name }}  
**Name:** {{ $quoteRequest->name }}  
**Email:** {{ $quoteRequest->email }}  
**Phone:** {{ $quoteRequest->phone ?: '—' }}  
**Website:** {{ $quoteRequest->website ?: '—' }}  
**Service:** {{ $quoteRequest->service ?: '—' }}  
**Files:** {{ $quoteRequest->getMedia('attachments')->count() }}

## Instructions

{{ $quoteRequest->instructions }}

@if (! empty($quoteRequest->details))
## Details

@foreach ($quoteRequest->details as $key => $value)
- **{{ str_replace('_', ' ', (string) $key) }}:** {{ is_array($value) ? implode(', ', $value) : $value }}
@endforeach
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
