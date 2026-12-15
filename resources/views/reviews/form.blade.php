<form method="POST" class="cine-review-form" enctype="multipart/form-data"
      action="{{ $review ? route('reviews.update', $review->id) : route('reviews.store') }}">
    @csrf
    @if ($review)
        @method('PUT')
    @else
        <input type="hidden" name="movie_id" value="{{ $movie->id }}">
    @endif
    <flux:input type="number" name="rating" max="10" min="0" step="0.1" label="Nota de 0 a 10"
                placeholder="8,5" :value="old('rating', $review?->rating)" required />
    <x-review-editor name="content" label="Sua avaliação" :value="old('content', $review?->content) ?? ''"
                     :existing-image="$review?->image_path" :required="true" />
    @if ($errors->any())
        <div role="alert" class="text-sm text-red-500">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <button type="submit" class="cine-cta">{{ $review ? 'Salvar alterações' : 'Publicar avaliação' }}</button>
</form>
