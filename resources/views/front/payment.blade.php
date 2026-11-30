@extends('front.layout')

@section('content')
    <header class="ce-container pb-10 pt-12 md:pt-16">
        <p class="ce-eyebrow">{{ $division->name }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight text-ink md:text-5xl">
            {{ $statusTitle ?? 'Payment' }}
        </h1>
        <p class="mt-4 max-w-2xl text-lg text-ink-soft">
            @if ($status ?? null)
                {{ $statusMessage }}
            @else
                Enter the Job ID from your quote or invoice. The amount is loaded from our records and cannot be changed.
            @endif
        </p>
    </header>

    <section class="ce-section ce-section-alt">
        <div class="ce-container">
            @if ($status ?? null)
                <x-form-card>
                    <div class="rounded-lg border border-line bg-paper px-5 py-6 text-center">
                        <h2 class="text-2xl font-bold tracking-tight text-ink">{{ $statusTitle }}</h2>
                        <p class="mt-3 text-ink-soft">{{ $statusMessage }}</p>
                        <div class="mt-6">
                            <a
                                href="{{ blank($division->url_prefix) ? '/payment' : '/'.$division->url_prefix.'/payment' }}"
                                class="ce-btn-primary inline-flex px-6"
                            >
                                Back to payment
                            </a>
                        </div>
                    </div>
                </x-form-card>
            @else
                @livewire('payment-form', ['division' => $division], key('payment-form-'.$division->id))
            @endif
        </div>
    </section>
@endsection
