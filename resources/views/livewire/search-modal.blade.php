<?php

use App\Models\Movie;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    public bool $open = false;
    public string $query = '';
    public array $movies = [];
    public array $users = [];

    #[On('open-search')]
    public function openModal(): void
    {
        $this->open = true;
        $this->query = '';
        $this->movies = [];
        $this->users = [];
    }

    public function updatedQuery(): void
    {
        if (mb_strlen(trim($this->query)) < 2) {
            $this->movies = [];
            $this->users = [];
            return;
        }

        $q = '%' . trim($this->query) . '%';
        $this->movies = Movie::where('title', 'like', $q)->limit(5)->get(['id', 'title', 'slug', 'poster', 'status'])->toArray();
        $this->users = User::where('name', 'like', $q)->orWhere('username', 'like', $q)->limit(5)->get(['id', 'name', 'username', 'profile_picture'])->toArray();
    }

    public function close(): void
    {
        $this->open = false;
    }
}; ?>

<div>
    @if ($open)
        <div class="cine-modal fixed inset-0 flex items-start justify-center"
             role="dialog" aria-modal="true" aria-label="Busca" x-data x-trap.inert.noscroll="true"
             @keydown.escape.window="$wire.close()">
            <div class="absolute inset-0" wire:click="close"></div>
            <div class="relative w-full max-w-lg overflow-hidden">
                <div class="cine-find">
                    <input type="search" wire:model.live.debounce.200ms="query"
                           placeholder="Buscar filmes ou pessoas" aria-label="Buscar filmes ou pessoas"
                           class="cine-search" x-init="$nextTick(() => $el.focus())" />
                    <button type="button" class="cine-link" aria-label="Fechar busca" wire:click="close"><x-cm-icon name="close" /></button>
                </div>
                <div class="cine-results" aria-live="polite">
                    @if (mb_strlen(trim($query)) < 2)
                        @php($history = \App\Support\RecentEntries::items())
                        @if($history->isNotEmpty())
                            <p>Recém-acessados</p>
                            @foreach($history as $entry)
                                @php($entryModel = $entry['model'])
                                @if($entry['type'] === 'movie')
                                    <a href="{{ route('movies.show', $entryModel->slug) }}" wire:navigate wire:key="recent-movie-{{ $entryModel->id }}">
                                        <x-film-art :movie="$entryModel" class="cine-thumb" />
                                        <strong>{{ $entryModel->title }}</strong><small>Filme</small>
                                    </a>
                                @else
                                    <a href="{{ route('users.show', $entryModel->username) }}" wire:navigate wire:key="recent-person-{{ $entryModel->id }}">
                                        <x-cm-avatar :user="$entryModel" />
                                        <strong>{{ $entryModel->name }}</strong><small>{{ $entryModel->username }}</small>
                                    </a>
                                @endif
                            @endforeach
                        @else
                            <p>Digite pelo menos dois caracteres.</p>
                        @endif
                    @elseif (empty($movies) && empty($users))
                        <p>Nenhum resultado. Tente outra grafia ou parte do nome.</p>
                    @else
                        @if ($movies)
                            <p>Filmes</p>
                            @foreach ($movies as $movie)
                                <a href="{{ route('movies.show', $movie['slug']) }}" wire:navigate wire:key="movie-{{ $movie['id'] }}">
                                    <x-film-art :movie="$movie" class="cine-thumb" />
                                    <strong>{{ $movie['title'] }}</strong>
                                    <small>{{ match($movie['status']) {
                                        'watched' => 'Visto', 'watching' => 'Assistindo', 'watchlist' => 'Para assistir', default => ''
                                    } }}</small>
                                </a>
                            @endforeach
                        @endif
                        @if ($users)
                            <p>Pessoas</p>
                            @foreach ($users as $user)
                                <a href="{{ route('users.show', $user['username']) }}" wire:navigate wire:key="person-{{ $user['id'] }}">
                                    <x-cm-avatar :user="$user" />
                                    <strong>{{ $user['name'] }}</strong>
                                    <small>{{ $user['username'] }}</small>
                                </a>
                            @endforeach
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
