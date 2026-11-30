<x-mail::message>
# {{ $contactMessage->type->getLabel() }}

**Division:** {{ $contactMessage->division?->name }}  
**Name:** {{ $contactMessage->name }}  
**Email:** {{ $contactMessage->email }}  
**Phone:** {{ $contactMessage->phone ?: '—' }}  
**Company:** {{ $contactMessage->company ?: '—' }}  
**Job ID:** {{ $contactMessage->job_id ?: '—' }}  
**Subject:** {{ $contactMessage->subject ?: '—' }}

## Message

{{ $contactMessage->message }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
