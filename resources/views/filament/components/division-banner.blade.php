@php
    $divisionContext = app(\App\Services\DivisionContext::class);
    $label = $divisionContext->label();
    $accent = $divisionContext->accentColor();
@endphp

<div
    class="mb-4 flex items-center gap-x-3 rounded-xl border px-4 py-3 text-sm font-medium"
    style="border-color: {{ $accent }}33; background-color: {{ $accent }}14; color: {{ $accent }};"
>
    <span
        class="inline-flex h-2.5 w-2.5 shrink-0 rounded-full"
        style="background-color: {{ $accent }};"
    ></span>
    <span>You are editing in: {{ $label }}</span>
</div>
