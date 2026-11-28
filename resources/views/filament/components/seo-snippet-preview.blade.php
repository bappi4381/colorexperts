@php
    $previewTitle = $title ?? 'Page title';
    $previewUrl = $url ?? url('/page-slug');
    $previewDescription = $description ?? 'Add a meta description to control how this page appears in search results.';
@endphp

<div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
    <p class="truncate text-xl text-[#1a0dab] dark:text-blue-400">{{ $previewTitle }}</p>
    <p class="truncate text-sm text-[#006621] dark:text-green-400">{{ $previewUrl }}</p>
    <p class="mt-1 line-clamp-2 text-sm text-[#4d5156] dark:text-gray-300">{{ $previewDescription }}</p>
</div>
