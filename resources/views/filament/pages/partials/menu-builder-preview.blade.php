@if ($nodes === [])
    <p class="text-sm text-gray-500">No visible items.</p>
@else
    <ul class="list-disc space-y-1 pl-5 text-sm">
        @foreach ($nodes as $node)
            <li>
                {{ $node['title'] ?: '(untitled)' }}
                <span class="text-xs text-gray-400">({{ $node['type'] }})</span>
                @if (! empty($node['children']))
                    @include('filament.pages.partials.menu-builder-preview', ['nodes' => $node['children']])
                @endif
            </li>
        @endforeach
    </ul>
@endif
