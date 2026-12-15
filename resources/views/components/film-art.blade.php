@props(['movie'])
@php
    $slug = data_get($movie,'slug');
    $title = data_get($movie,'title');
    $poster = data_get($movie,'poster');
    $url = $poster ? \App\Support\Studio::asset($poster) : null;
    if (!$url && app()->environment('local') && config('studio.enabled') && preg_match('/^[a-z0-9-]+$/D', (string)$slug)) {
        $path = resource_path('studio/art/'.$slug.'.svg');
        if (is_file($path)) $url = 'data:image/svg+xml;base64,'.base64_encode(file_get_contents($path));
    }
@endphp
@if($url)
    <img {{ $attributes->merge(['alt'=>$title,'loading'=>'lazy','decoding'=>'async']) }} src="{{ $url }}">
@else
    <span {{ $attributes->class('cm-empty-art') }} role="img" aria-label="{{ $title }}"><x-cm-icon name="film"/><span>{{ $title }}</span></span>
@endif
