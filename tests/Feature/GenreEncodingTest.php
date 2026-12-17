<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use App\Support\Frontend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;
use Tests\TestCase;

class GenreEncodingTest extends TestCase
{
    use RefreshDatabase;

    private function rawMovie(string $slug, ?string $genres, ?float $rating): int
    {
        return DB::table('movies')->insertGetId([
            'title' => $slug, 'slug' => $slug, 'poster' => '', 'status' => 'watched',
            'genres' => $genres, 'rating' => $rating,
        ]);
    }

    public function test_canonical_genres_accept_any_stored_shape(): void
    {
        $this->assertSame(['Terror / Horror'], Movie::canonicalGenres('["Terror / Horror"]'));
        $this->assertSame(['Terror / Horror'], Movie::canonicalGenres('["Terror \\/ Horror"]'));
        $this->assertSame(['Ação', 'Comédia'], Movie::canonicalGenres('["A\\u00e7\\u00e3o"," comedia "]'));
        $this->assertSame(['Terror / Horror'], Movie::canonicalGenres(json_encode('["horror"]')));
        $this->assertSame(['Western (Faroeste)', 'Ficção Científica'], Movie::canonicalGenres(['Faroeste', 'ficcao cientifica']));
        $this->assertSame(['Algo antigo'], Movie::canonicalGenres(['  Algo antigo ']));
        $this->assertSame([], Movie::canonicalGenres(null));
    }

    public function test_rankings_and_filter_count_movies_whatever_their_encoding(): void
    {
        $this->rawMovie('a-baba-2', '["Terror / Horror"]', 3.5);
        $this->rawMovie('outro', '["Terror \\/ Horror","A\\u00e7\\u00e3o"]', 4.0);
        $this->rawMovie('terceiro', json_encode('["Horror"]'), 2.0);

        $this->get('/movies/a-baba-2')->assertOk()
            ->assertViewHas('genreRankings', ['Terror / Horror' => 2])
            ->assertViewHas('genreTotals', ['Terror / Horror' => 3]);

        $this->get('/movies?genre='.urlencode('Terror / Horror'))->assertOk()
            ->assertViewHas('movies', fn ($movies) => $movies->count() === 3);
        $this->get('/movies?genre='.urlencode('Ação'))->assertOk()
            ->assertViewHas('movies', fn ($movies) => $movies->pluck('slug')->all() === ['outro']);
    }

    public function test_migration_backs_up_and_normalizes_genres(): void
    {
        $id = $this->rawMovie('mix', '["A\\u00e7\\u00e3o","horror","Ação"]', null);
        $empty = $this->rawMovie('vazio', null, null);
        $migration = require database_path('migrations/2026_12_16_000001_normalize_movie_genres.php');

        $migration->up();
        $this->assertSame('["Ação","Terror \\/ Horror"]', DB::table('movies')->where('id', $id)->value('genres'));
        $this->assertSame('[]', DB::table('movies')->where('id', $empty)->value('genres'));
        $this->assertSame(['Ação', 'Terror / Horror'], Movie::find($id)->genres);

        $migration->up();
        $this->assertSame('["A\\u00e7\\u00e3o","horror","Ação"]', DB::table('movies_genres_backup')->where('movie_id', $id)->value('genres'));

        $migration->down();
        $this->assertSame('["A\\u00e7\\u00e3o","horror","Ação"]', DB::table('movies')->where('id', $id)->value('genres'));
        $this->assertNull(DB::table('movies')->where('id', $empty)->value('genres'));
    }

    public function test_legacy_text_and_double_encoded_genres_render_and_edit_before_backfill(): void
    {
        $this->actingAs(User::factory()->create());
        $raw = json_encode('["Horror", "Terror / Horror", "Filme noir"]');
        $id = $this->rawMovie('antigo', $raw, 8.0);
        $text = $this->rawMovie('texto', '  terror  ', 8.0);
        $this->rawMovie('outro', '["Faroeste"]', 9.0);
        $this->assertSame(['Terror / Horror'], Movie::findOrFail($text)->genres);

        foreach (['gpc', 'classic'] as $mode) {
            $this->withUnencryptedCookie(Frontend::COOKIE, $mode);
            $this->get('/')->assertOk();
            $this->get('/movies/antigo')->assertOk()
                ->assertSeeText('Filme noir')
                ->assertDontSee('genre=Filme%20noir', false)
                ->assertViewHas('ranking', 2)
                ->assertViewHas('genreRankings', ['Terror / Horror' => 1, 'Filme noir' => 1])
                ->assertViewHas('genreTotals', ['Terror / Horror' => 2, 'Filme noir' => 1]);
            $this->get('/movies?genre=horror')->assertOk()
                ->assertViewHas('currentGenre', 'Terror / Horror')
                ->assertViewHas('movies', fn ($movies) => $movies->pluck('slug')->all() === ['antigo', 'texto']);
        }

        $this->assertSame($raw, DB::table('movies')->where('id', $id)->value('genres'));
        Volt::test('edit-movie-modal', ['movie' => Movie::findOrFail($id)])
            ->call('openModal')
            ->assertSet('genres', ['Terror / Horror', 'Filme noir'])
            ->assertSet('legacyGenres', ['Filme noir'])
            ->set('genres', ['Terror / Horror', 'Filme noir', 'Ação'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['Terror / Horror', 'Filme noir', 'Ação'], Movie::findOrFail($id)->genres);
    }

    public function test_retry_and_rollback_preserve_edits_and_the_first_backup(): void
    {
        $id = $this->rawMovie('editado', '["horror"]', null);
        $empty = $this->rawMovie('removido', '["acao"]', null);
        $migration = require database_path('migrations/2026_12_16_000001_normalize_movie_genres.php');
        $migration->up();
        Movie::findOrFail($id)->update(['genres' => ['Comédia', 'Drama']]);
        Movie::findOrFail($empty)->update(['genres' => []]);
        $migration->up();
        $migration->down();

        $this->assertSame(['Comédia', 'Drama'], Movie::findOrFail($id)->genres);
        $this->assertSame([], Movie::findOrFail($empty)->genres);
        $this->assertDatabaseHas('movies_genres_backup', ['movie_id' => $id, 'genres' => '["horror"]']);
    }

    public function test_saved_genres_use_the_same_encoding_as_json_contains(): void
    {
        $movie = Movie::create(['title' => 'Novo', 'slug' => 'novo', 'poster' => '', 'genres' => ['Ação', 'Terror / Horror']]);
        $this->assertSame('["Ação","Terror \\/ Horror"]', DB::table('movies')->where('id', $movie->id)->value('genres'));
    }
}
