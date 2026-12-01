@php
    /** @var list<array{title: string, url: string|null}> $trail */
    $trail = $trail ?? [];
@endphp

@if (count($trail) > 0)
    <nav class="ce-container pt-8 pb-2" aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-2 text-sm text-ink-soft">
            @foreach ($trail as $index => $crumb)
                <li class="flex items-center gap-2">
                    @if ($index > 0)
                        <span aria-hidden="true">/</span>
                    @endif
                    @if (! empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}" class="hover:text-ink hover:underline underline-offset-2">
                            {{ $crumb['title'] }}
                        </a>
                    @else
                        <span class="font-medium text-ink" aria-current="page">{{ $crumb['title'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
