<x-layouts.app :title="'Editar avaliação · ' . $review->movie->title">
    <section class="cine-edit">
        <a class="cine-link" href="{{ route('movies.show', $review->movie->slug) }}" wire:navigate><x-cm-icon name="back" /> {{ $review->movie->title }}</a>
        <h1>Editar avaliação</h1>
        @include('reviews.form')
    </section>
</x-layouts.app>
