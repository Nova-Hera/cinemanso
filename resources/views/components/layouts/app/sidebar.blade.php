<!DOCTYPE html>
<html lang="{{ str_replace('_','-',app()->getLocale()) }}" @if(\App\Support\Frontend::emperor()) data-cinema-palette="emperor" class="dark" @endif>
<head>@include('partials.head')</head>
<body class="cm-app @christmas xmas @endchristmas">
<x-christmas.snow/>
@php
    $studio = app()->environment('local') && config('studio.enabled');
    $navigation = [['home','home','Início'], ['movies.index','film','Filmes']];
    if (auth()->check()) {
        $navigation[] = ['wheel','wheel','Roleta'];
        $navigation[] = ['neko','tv','Sala'];
    }
@endphp
<a href="#main" class="cm-skip">Ir ao conteúdo</a>
<header class="cm-head">
    <div class="cm-bar">
        <div class="cut-brand">
            <a href="{{ route('home') }}" wire:navigate><x-app-logo hat/></a>
            <x-frontend-crown />
        </div>
        <nav aria-label="Principal" class="cm-nav">
            @foreach($navigation as [$route,$icon,$label])
                <a wire:navigate href="{{ route($route) }}" @if(request()->routeIs($route) || ($route === 'movies.index' && request()->routeIs('movies.*','reviews.*'))) aria-current="page" @endif>
                    <x-cm-icon :name="$icon"/>{{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="cm-tools">
            @if($studio)
                <a href="{{ route('studio.index') }}" class="cm-dev" title="Painel de testes" aria-label="Estúdio de testes"><x-cm-icon name="dev"/>Dev</a>
            @endif
            <button class="cm-tool" aria-label="Buscar filmes e pessoas" title="Buscar" onclick="Livewire.dispatch('open-search')"><x-cm-icon name="search"/></button>
            @auth
                <button class="cm-add" onclick="Livewire.dispatch('open-new-movie')" aria-label="Novo filme"><x-cm-icon name="plus"/><span>Novo filme</span></button>
                <div class="cm-profile" x-data="{ open: false }" @click.outside="open=false" @keydown.escape.window="open=false">
                    <button aria-label="Menu da conta" :aria-expanded="open" @click="open=!open"><x-cm-avatar :user="auth()->user()"/><x-cm-icon name="down"/></button>
                    <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="cm-menu">
                        <strong>{{ auth()->user()->name }}</strong>
                        <a href="{{ route('users.show',auth()->user()->username) }}" wire:navigate>Meu perfil</a>
                        <a href="{{ route('settings.profile') }}" wire:navigate>Configurações</a>
                        <a href="{{ route('settings.appearance') }}" wire:navigate>Aparência</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sair</button></form>
                        @christmas
                            <div class="cm-greeting"><x-christmas.tree/><span>Boas festas!</span></div>
                        @endchristmas
                    </div>
                </div>
            @else
                <a class="cm-add" wire:navigate href="{{ route('login') }}">Entrar</a>
            @endauth
        </div>
    </div>
    <x-christmas.lights/>
</header>
{{ $slot }}
<livewire:search-modal />
@auth <livewire:new-movie-modal /> @endauth
@fluxScripts
</body>
</html>
