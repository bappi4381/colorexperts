<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview: {{ $page->title }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; padding: 2rem; background: #f8fafc; color: #0f172a; }
        .preview-banner { background: #0f172a; color: #fff; padding: 0.75rem 1rem; margin: -2rem -2rem 2rem; }
        .block { background: #fff; border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 1.25rem; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="preview-banner">
        Preview — {{ $page->title }} ({{ $page->status?->getLabel() ?? $page->status }})
    </div>

    <h1>{{ $page->title }}</h1>

    @forelse ($blocks as $block)
        @php
            $type = $block['type'] ?? null;
            $data = $block['data'] ?? $block;
            unset($data['type']);
        @endphp

        @if ($type && array_key_exists($type, $registry->all()))
            @include($registry->get($type)->view(), ['data' => $data, 'page' => $page])
        @else
            <section class="block">
                <pre>{{ json_encode($block, JSON_PRETTY_PRINT) }}</pre>
            </section>
        @endif
    @empty
        <p>This page has no blocks yet.</p>
    @endforelse
</body>
</html>
