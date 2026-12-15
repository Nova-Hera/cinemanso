<?php

use App\Models\Movie;
use App\Support\StudioFixtures;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public bool   $open          = false;
    #[Locked]
    public bool   $fixture       = false;
    #[Locked]
    public int    $movieId       = 0;
    public string $title         = '';
    public string $director      = '';
    public array  $genres        = [];
    #[Locked]
    public array  $legacyGenres  = [];
    public string $releaseDate   = '';
    public string $watchedAt     = '';
    public string $status        = 'watchlist';
    public string $description   = '';
    public string $currentPoster = '';
    public        $poster        = null;

    public function mount(Movie $movie): void
    {
        $this->fixture       = StudioFixtures::protectsMovie($movie->slug);
        $this->movieId       = $movie->id;
        $this->title         = $movie->title;
        $this->director      = $movie->director ?? '';
        $this->genres        = $movie->genres ?? [];
        $this->legacyGenres  = array_values(array_diff(array_filter($this->genres, 'is_string'), Movie::GENRES));
        $this->releaseDate   = $movie->release_date?->format('Y-m-d') ?? '';
        $this->watchedAt     = $movie->watched_at?->format('Y-m-d') ?? '';
        $this->status        = $movie->status;
        $this->description   = $movie->description ?? '';
        $this->currentPoster = $movie->poster ?? '';
    }

    #[On('open-edit-movie')]
    public function openModal(): void
    {
        if (!auth()->check()) return;
        $this->resetValidation();
        $this->open = true;
    }

    public function save(): void
    {
        if (!auth()->check()) return;

        // Recheck the stored values in case another editor removed a legacy genre.
        $movie = Movie::findOrFail($this->movieId);
        $allowed = array_merge(Movie::GENRES, $movie->genres ?? []);

        $this->validate([
            'title'       => 'required|string|max:255',
            'director'    => 'nullable|string|max:255',
            'releaseDate' => 'nullable|date',
            'watchedAt'   => 'nullable|date',
            'status'      => 'required|in:watchlist,watching,watched',
            'description' => 'nullable|string',
            'genres'      => 'array|list',
            'genres.*'    => ['required', 'string', static function ($attribute, $value, $fail) use ($allowed) {
                if (!in_array($value, $allowed, true)) {
                    $fail('Escolha um gênero disponível para este filme.');
                }
            }],
            'poster'      => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:4096',
        ]);

        $posterPath = $movie->poster;
        if ($this->poster) {
            $ext = $this->poster->extension();
            $this->poster->storeAs('posters', $movie->slug . '.' . $ext, 'public');
            $posterPath = 'posters/' . $movie->slug . '.' . $ext;
        }

        $movie->update([
            'title'        => $this->title,
            'director'     => $this->director ?: null,
            'genres'       => $this->genres,
            'release_date' => $this->releaseDate ?: null,
            'watched_at'   => $this->watchedAt ?: null,
            'status'       => $this->status,
            'description'  => $this->description ?: null,
            'poster'       => $posterPath,
        ]);

        $this->open = false;
        $this->redirect(route('movies.show', $movie->slug), navigate: true);
    }

    public function delete(): void
    {
        if (!auth()->check()) return;

        $movie = Movie::findOrFail($this->movieId);
        abort_if(StudioFixtures::protectsMovie($movie->slug), 403, 'Este filme faz parte da amostra do estúdio.');
        $movie->delete();
        $this->redirect(route('movies.index'), navigate: true);
    }

    public function close(): void
    {
        $this->open = false;
    }
}; ?>

<div>
    @if ($open)
        <div class="cine-modal fixed inset-0 flex items-start justify-center" x-data x-trap.inert.noscroll="true" role="dialog" aria-modal="true" aria-label="Editar filme"
             @keydown.escape.window="$wire.close()">
            <div class="absolute inset-0 bg-black/60" wire:click="close"></div>

            <div class="relative w-full max-w-lg rounded-xl bg-white dark:bg-zinc-900 shadow-2xl border border-zinc-200 dark:border-zinc-700 overflow-hidden flex flex-col max-h-[90vh]">

                <div class="flex items-center justify-between px-5 py-3 border-b border-zinc-200 dark:border-zinc-700 flex-shrink-0">
                    <h2 class="text-base font-semibold">Editar filme</h2>
                    <flux:button size="sm" icon="x-mark" aria-label="Fechar" variant="ghost" inset wire:click="close" />
                </div>

                <form wire:submit="save" class="px-5 py-3 flex flex-col gap-3 overflow-y-auto [scrollbar-width:thin]">

                    <flux:input wire:model="title" label="Título" placeholder="Nome do filme" required autofocus />

                    <div class="grid grid-cols-2 gap-3">
                        <flux:input wire:model="director" label="Diretor" placeholder="Nome do diretor" />
                        <div>
                            <flux:label>Status</flux:label>
                            <select wire:model="status" aria-label="Status"
                                    class="mt-1 h-10 w-full rounded-lg border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-800 px-3 text-sm text-zinc-700 dark:text-zinc-200 focus:outline-none focus:ring-2 focus:ring-[var(--cm-accent)]">
                                <option value="watchlist">Para assistir</option>
                                <option value="watching">Assistindo</option>
                                <option value="watched">Visto</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <flux:input type="date" wire:model="releaseDate" label="Lançamento" />
                        <flux:input type="date" wire:model="watchedAt" label="Assistido em" />
                    </div>

                    <div>
                        <flux:label>Gênero</flux:label>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @foreach ([...\App\Models\Movie::GENRES, ...$legacyGenres] as $g)
                                <label class="cursor-pointer select-none">
                                    <input type="checkbox" wire:model="genres" value="{{ $g }}" class="sr-only peer">
                                    <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium border
                                                 border-zinc-300 dark:border-zinc-600
                                                 text-zinc-600 dark:text-zinc-300
                                                 transition-colors peer-focus-visible:ring-2">
                                        {{ $g }}@if (in_array($g, $legacyGenres, true)) <small>· antigo</small>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @if ($legacyGenres)
                            <p class="mt-1 text-xs text-[var(--cm-muted)]">Desmarque um gênero antigo para removê-lo. Depois de salvar, ele sai da lista de opções.</p>
                        @endif
                        @error('genres.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <flux:textarea wire:model="description" label="Sinopse" placeholder="Breve descrição do filme..." rows="2" />

                    <div>
                        <flux:label>Trocar pôster</flux:label>
                        @if ($currentPoster)
                            <div class="mt-1 mb-2">
                                <img src="{{ \App\Support\Studio::asset($currentPoster) }}" alt="Poster atual"
                                     class="w-12 rounded object-cover" style="aspect-ratio:2/3;" />
                            </div>
                        @endif
                        <input type="file" aria-label="Pôster do filme" wire:model="poster" accept="image/*"
                               class="mt-1 w-full text-sm text-zinc-600 dark:text-zinc-400
                                      file:mr-3 file:rounded-md file:border-0
                                      file:bg-zinc-100 dark:file:bg-zinc-700
                                      file:px-3 file:py-1.5 file:text-sm file:font-medium
                                      file:text-zinc-700 dark:file:text-zinc-200
                                      hover:file:bg-zinc-200 dark:hover:file:bg-zinc-600
                                      file:cursor-pointer" />
                        <div wire:loading wire:target="poster" class="text-xs text-zinc-400 mt-1">Carregando...</div>
                        @error('poster') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    @error('title') <p class="text-xs text-red-500 -mt-2">{{ $message }}</p> @enderror

                    <div class="flex gap-2 mt-1">
                        @if ($fixture)
                            <div class="flex-1">
                                <flux:button type="button" disabled aria-describedby="studio-film-note">Excluir filme</flux:button>
                                <p class="mt-1 text-xs text-[var(--cm-muted)]" id="studio-film-note">A exclusão está desativada porque os testes usam este filme.</p>
                            </div>
                        @else
                        <flux:button type="button"
                                     wire:click="delete"
                                     wire:confirm="Tem certeza que deseja deletar este filme? Esta ação não pode ser desfeita."
                                     class="flex-1"
                                     style="background:rgb(220,38,38);color:#fff;border:none">
                            Excluir filme
                        </flux:button>
                        @endif
                        <flux:button type="submit" class="flex-1" style="background:#ff805b;color:#231413;border:none">
                            Salvar alterações
                        </flux:button>
                    </div>

                </form>
            </div>
        </div>
    @endif
</div>
