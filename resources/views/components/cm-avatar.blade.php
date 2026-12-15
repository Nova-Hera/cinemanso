@props(['user'])
@php
    $name = data_get($user, 'name', '?');
    $photo = data_get($user, 'profile_picture') ?: data_get($user, 'picture');
    $letters = collect(explode(' ', trim($name)))->take(2)->map(fn($part) => mb_substr($part,0,1))->join('');
    $tone = ['#783f32','#2c5b5d','#60467f','#774060'][crc32($name) % 4];
@endphp
<span {{ $attributes->class('cm-avatar') }} style="--avatar:{{ $tone }}" role="img" aria-label="{{ $name }}">
    {{ mb_strtoupper($letters) }}
    @if($photo && $photo !== 'default-profile.png')
        <img src="{{ \App\Support\Studio::asset($photo) }}" alt="" onerror="this.hidden=true">
    @endif
</span>
