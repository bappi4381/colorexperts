@extends('front.layout')

@section('content')
    <header class="ce-container pb-10 pt-12 md:pt-16">
        <p class="ce-eyebrow">{{ $division->name }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight text-ink md:text-5xl">Get a Quote</h1>
        <p class="mt-4 max-w-2xl text-lg text-ink-soft">
            Tell us what you need and we will reply with pricing and next steps.
        </p>
    </header>

    <section class="ce-section ce-section-alt">
        <div class="ce-container">
            @livewire('quote-form', ['division' => $division], key('quote-form-'.$division->id))
        </div>
    </section>

    <x-block-section :data="['section_title' => 'Useful instructions', 'eyebrow' => 'FAQ']" data-type="faq" class="block-faq">
        <x-section-header eyebrow="FAQ" title="Useful instructions" />
        <div class="mx-auto mt-10 max-w-3xl divide-y divide-line border-y border-line">
            @foreach ($faqItems as $item)
                <details class="group py-5">
                    <summary class="cursor-pointer list-none text-lg font-semibold tracking-tight text-ink">
                        {{ $item['question'] }}
                    </summary>
                    <div class="mt-3 text-[15px] leading-relaxed text-ink-soft">
                        {{ $item['answer'] }}
                    </div>
                </details>
            @endforeach
        </div>
    </x-block-section>
@endsection
