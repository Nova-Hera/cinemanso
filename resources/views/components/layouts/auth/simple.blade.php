<!DOCTYPE html>
<html lang="pt-BR" class="dark" @if(\App\Support\Frontend::emperor()) data-cinema-palette="emperor" @endif>
    <head>
        @include('partials.head')
    </head>
    <body class="cm-entry antialiased">
        <main class="cm-entry__grid">
            <div class="cm-entry__art" aria-hidden="true">
                <x-auth-panorama />
                <span>Cinemanso</span>
            </div>
            <div class="cm-entry__form">
                <a href="{{ route('home') }}" class="cm-entry__logo" aria-label="Cinemanso, início" wire:navigate>
                    <x-app-logo hat />
                </a>
                {{ $slot }}
                <div class="mt-6 text-center"><x-frontend-crown expanded /></div>
            </div>
        </main>
        @fluxScripts
    </body>
</html>
