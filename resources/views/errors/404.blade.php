@php
    $division = \App\Models\Division::image() ?? \App\Models\Division::query()->where('is_active', true)->orderBy('sort_order')->first();
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page not found — Color Experts</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --ce-accent: {{ $division?->accent_color ?: '#2563EB' }}; }
        body { margin: 0; font-family: Inter, system-ui, sans-serif; color: #0f172a; background: #fff; }
        .wrap { max-width: 720px; margin: 0 auto; padding: 80px 32px; text-align: center; }
        .eyebrow { font-size: 13px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: var(--ce-accent); }
        h1 { margin: 12px 0 0; font-size: 40px; line-height: 1.1; }
        p { margin: 16px 0 0; color: #475569; font-size: 18px; line-height: 1.6; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 32px; }
        a.primary { display: inline-flex; align-items: center; height: 48px; padding: 0 24px; border-radius: 6px; background: var(--ce-accent); color: #fff; font-weight: 600; text-decoration: none; }
        a.outline { display: inline-flex; align-items: center; height: 48px; padding: 0 24px; border-radius: 6px; border: 1px solid #cbd5e1; color: #0f172a; font-weight: 600; text-decoration: none; background: #fff; }
    </style>
</head>
<body>
    <div class="wrap">
        <p class="eyebrow">404</p>
        <h1>Page not found</h1>
        <p>The page you requested does not exist or has been moved.</p>
        <div class="actions">
            <a class="primary" href="{{ $division?->homeUrl() ?? '/' }}">Back to home</a>
            @if ($division)
                <a class="outline" href="{{ $division->primaryCtaUrl() }}">{{ $division->primaryCtaLabel() }}</a>
            @endif
        </div>
    </div>
</body>
</html>
