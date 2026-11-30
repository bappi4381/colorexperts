@extends('front.layout')

@section('content')
    <header class="ce-container pb-10 pt-12 md:pt-16">
        <p class="ce-eyebrow">{{ $division->name }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight text-ink md:text-5xl">Upload Files</h1>
        <p class="mt-4 max-w-2xl text-lg text-ink-soft">
            Send files securely with WeTransfer or request an FTP account for larger ongoing transfers.
        </p>
    </header>

    <section class="ce-section ce-section-alt">
        <div class="ce-container space-y-10">
            <x-form-card title="WeTransfer upload">
                <div class="rounded-lg border border-line bg-paper px-4 py-4 text-sm leading-relaxed text-ink-soft">
                    Clicking Upload via WeTransfer opens a new window on the WeTransfer site. It's safe to proceed — complete the transfer there, then return to this page if you still need FTP help.
                </div>

                <div class="mt-6">
                    <a
                        href="{{ $wetransferUrl }}"
                        class="ce-btn-primary inline-flex px-6"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        WeTransfer Upload
                    </a>
                </div>
            </x-form-card>

            <x-form-card title="File upload information">
                <div class="prose prose-slate max-w-none text-[15px] leading-relaxed text-ink-soft">
                    {!! nl2br(e($uploadInformation)) !!}
                </div>

                <div class="mt-8 grid gap-3 sm:grid-cols-3">
                    <a href="{{ $ftpTutorialUrl }}" class="ce-btn-outline inline-flex justify-center px-4 text-center">
                        View FTP Tutorial
                    </a>
                    <a href="#ftp-request" class="ce-btn-outline inline-flex justify-center px-4 text-center">
                        Request for FTP Account
                    </a>
                    <a
                        href="{{ $ftpSoftwareUrl }}"
                        class="ce-btn-outline inline-flex justify-center px-4 text-center"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Download FTP Software
                    </a>
                </div>
            </x-form-card>

            <div id="ftp-request">
                @livewire('ftp-request-form', ['division' => $division], key('ftp-request-'.$division->id))
            </div>
        </div>
    </section>
@endsection
