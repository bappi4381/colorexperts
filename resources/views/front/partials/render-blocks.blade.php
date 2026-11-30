@php
    use App\Blocks\BlockRegistry;
    use App\Enums\PageTemplate;

    $blocks = $blocks ?? ($page->blocks ?? []);
    $only = $only ?? null;
    $except = $except ?? [];
    $itBlocked = ($division?->isIt() ?? false) ? PageTemplate::itBlockedBlocks() : [];
    $skipTypes = array_values(array_unique(array_merge($except, $itBlocked)));
    $registry = app(BlockRegistry::class);
@endphp

@foreach ($blocks as $index => $block)
    @php
        $type = $block['type'] ?? null;
        $data = $block['data'] ?? [];
        $view = null;
        $blockInstance = null;

        if (! is_string($type) || $type === '') {
            continue;
        }

        if (is_array($only) && ! in_array($type, $only, true)) {
            continue;
        }

        if (in_array($type, $skipTypes, true)) {
            continue;
        }

        try {
            $blockInstance = $registry->get($type);
            $view = $blockInstance->view();
        } catch (InvalidArgumentException) {
            $view = null;
        }

        $isHidden = $blockInstance?->isHidden(array_merge($data, ['_division' => $division]))
            ?? (bool) ($data['hidden'] ?? false);
    @endphp

    @if (! $isHidden && $view && view()->exists($view))
        @include($view, [
            'data' => $data,
            'division' => $division,
            'page' => $page,
            'index' => $index,
            'isFirst' => $index === 0,
        ])
    @endif
@endforeach
