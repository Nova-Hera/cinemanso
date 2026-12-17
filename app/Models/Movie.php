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
        // Keep accent characters on write, matching the normalized JSON stored by the migration.
        'genres'       => 'json:unicode',
        'streamings' => 'array',
    ];

    /**
     * Maps a stored genre to its name in GENRES, ignoring case, accents, spacing
     * and either half of a paired name ("Horror" -> "Terror / Horror").
     * Unknown legacy genres come back trimmed and otherwise unchanged.
     */
    public static function canonicalGenre(string $genre): string
    {
        static $lookup = null;
        $key = fn (string $s) => preg_replace('/\s*\/\s*/', ' / ', preg_replace('/\s+/', ' ', trim(Str::lower(Str::ascii($s)))));

        if ($lookup === null) {
            $lookup = [];
            foreach (self::GENRES as $name) {
                $lookup[$key($name)] = $name;
            }
            foreach (self::GENRES as $name) {
                foreach (preg_split('/\s*[\/()]\s*/', $name, -1, PREG_SPLIT_NO_EMPTY) as $part) {
                    $lookup[$key($part)] ??= $name;
                }
            }
        }

        $genre = trim($genre);
        return $lookup[$key($genre)] ?? $genre;
    }

    /** Canonical, unique, non-empty genre list from any stored shape. */
    public static function canonicalGenres(mixed $genres): array
    {
        // Tolerate double-encoded JSON and plain strings left by older imports.
        for ($i = 0; is_string($genres) && $i < 3; ++$i) {
            $decoded = json_decode($genres, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $genres = [$genres];
                break;
            }
            $genres = $decoded;
        }

        return collect(is_array($genres) ? $genres : [])
            ->filter(fn ($g) => is_string($g) && trim($g) !== '')
            ->map(fn ($g) => self::canonicalGenre($g))
            ->uniqueStrict()->values()->all();
    }

    /** Decode the original column before a plain string or double-encoded list can reach a view. */
    public function getGenresAttribute(mixed $value): array
    {
        return self::canonicalGenres($value);
    }

    public function hasGenre(string $genre): bool
    {
        return in_array(self::canonicalGenre($genre), $this->genres, true);
    }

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
