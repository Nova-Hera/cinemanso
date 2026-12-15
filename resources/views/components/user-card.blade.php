@props(['username' => null, 'title' => null, 'image' => null, 'wireNavigate' => false])
<a href="{{ route('users.show', ['user' => $username]) }}" @if($wireNavigate) wire:navigate @endif class="cm-person">
    <div class="relative overflow-hidden">
        <x-christmas.snow-cap/>
        <span aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($title ?: $username, 0, 1)) }}</span>
        @if ($image && $image !== 'default-profile.png')
            <img src="{{ \App\Support\Studio::asset($image) }}" alt="" loading="lazy">
        @endif
    </div>
    <h3>{{ $title }}</h3>
    <p>{{ '@'.$username }}</p>
</a>
