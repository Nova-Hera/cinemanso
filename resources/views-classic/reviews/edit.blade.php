<x-layouts.app :title="'Editar review — ' . $review->movie->title">
    <div class="flex flex-col gap-6" style="max-width:36rem;">

        <div>
            <a href="{{ route('movies.show', $review->movie->slug) }}"
               class="text-sm text-zinc-500 dark:text-zinc-400 hover:underline"
               wire:navigate>
                ← {{ $review->movie->title }}
            </a>
            <h1 class="text-2xl font-bold tracking-tight mt-2">Editar review</h1>
        </div>

        <form method="POST" enctype="multipart/form-data" action="{{ route('reviews.update', $review->id) }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            <flux:input
                type="number"
                name="rating"
                max="10" min="0" step="0.1"
                label="Nota"
                :value="old('rating', $review->rating)"
                required
            />

            <x-review-editor
                name="content"
                :value="old('content', $review->content) ?? ''"
                :existing-image="$review->image_path"
                label="Review"
                :rows="6"
                :required="true"
            />

            @if ($errors->any())
                <div class="text-sm text-red-500" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="flex gap-3">
                <flux:button
                    type="submit"
                    variant="primary"
                    style="background:rgb(0,123,24);color:#fff;border:none"
                >
                    Salvar
                </flux:button>
                <flux:button href="{{ route('movies.show', $review->movie->slug) }}" wire:navigate variant="ghost">Cancelar</flux:button>
            </div>
        </form>

    </div>
</x-layouts.app>
