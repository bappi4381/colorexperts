@php
    $division = \App\Models\Division::image() ?? \App\Models\Division::query()->where('is_active', true)->orderBy('sort_order')->first();
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong — Color Experts</title>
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
        a { display: inline-flex; align-items: center; height: 48px; margin-top: 32px; padding: 0 24px; border-radius: 6px; background: var(--ce-accent); color: #fff; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="wrap">
        <p class="eyebrow">500</p>
        <h1>Something went wrong</h1>
        <p>We hit an unexpected error. Please try again in a moment, or contact us if it continues.</p>
        <a href="{{ $division?->homeUrl() ?? '/' }}">Back to home</a>
    </div>
</body>
</html>
