@extends('front.layout')

@section('content')
    <header class="ce-container pb-10 pt-12 md:pt-16">
        <p class="ce-eyebrow">{{ $division->name }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight text-ink md:text-5xl">Contact Us</h1>
        <p class="mt-4 max-w-2xl text-lg text-ink-soft">
            Tell us about your project and we will reply with next steps.
        </p>
    </header>

    <section class="ce-section ce-section-alt">
        <div class="ce-container">
            @livewire('contact-form', ['division' => $division], key('contact-form-'.$division->id))
        </div>
    </section>
@endsection
