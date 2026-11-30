@extends('front.layout')

@section('content')
    @php
        $template = $page->resolvedTemplate();
        $viewName = $template->viewName();
        $view = "front.templates.{$viewName}";

        if (! view()->exists($view)) {
            $view = 'front.templates.content';
        }
    @endphp

    @include($view, [
        'division' => $division,
        'page' => $page,
        'menu' => $menu ?? [],
    ])
@endsection
