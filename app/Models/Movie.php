<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Movie extends Model
{
    public const GENRES = [
        'Ação', 'Aventura', 'Comédia', 'Drama', 'Romance',
        'Terror / Horror', 'Suspense / Thriller', 'Ficção Científica',
        'Fantasia', 'Animação', 'Documentário', 'Musical',
        'Crime / Policial', 'Guerra', 'Western (Faroeste)',
    ];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'director',
        'poster',
        'release_date',
        'genres',
        'watched_at',
        'rating',
        'status',
        'added_by',
        'streamings',
        'imdb_id',
    ];

    protected $casts = [
        'release_date' => 'date',
        'watched_at'   => 'date',
        'genres'       => 'array',
        'streamings' => 'array',
    ];

    /**
     * Chave de ordenação alfabética que ignora acentos e caixa.
     * Ex.: "Ávatar" -> "avatar", "Ação" -> "acao".
     */
    public function getSortTitleAttribute(): string
    {
        return Str::lower(Str::ascii($this->title));
    }

    /** Most common scores, preserving decimals on SQLite and MySQL alike. */
    public function modalRatings(): array
    {
        $counts = $this->reviews->countBy(fn ($review) => (string) (float) $review->rating);
        if ($counts->isEmpty()) {
            return [];
        }

        $max = $counts->max();
        return $counts->filter(fn ($n) => $n === $max)->keys()
            ->map(fn ($score) => (float) $score)->sortDesc()->values()->all();
    }

    public function reviews()
    {
        return $this->hasMany(Reviews::class);
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
