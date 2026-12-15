<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;
use Tests\TestCase;

class LegacyMovieMetadataTest extends TestCase
{
    use RefreshDatabase;

    private const LEGACY = 'Ficção, mistério e ação';

    private function legacyMovie(): Movie
    {
        $id = DB::table('movies')->insertGetId([
            'title' => 'Sessão antiga',
            'slug' => 'sessao-antiga',
            'poster' => '',
            'status' => 'watchlist',
            'genre' => '  '.self::LEGACY.'  ',
        ]);

        return Movie::findOrFail($id);
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_14_000001_complete_movie_metadata.php');
    }

    public function test_backfill_is_repeatable_and_preserves_existing_metadata_on_rollback(): void
    {
        $old = $this->legacyMovie();
        $existing = Movie::create([
            'title' => 'Sessão nova', 'slug' => 'sessao-nova', 'poster' => '',
            'genres' => ['Comédia', 'Drama'], 'streamings' => ['BR' => [['name' => 'Canal Á']]],
        ]);
        DB::table('movies')->where('id', $existing->id)->update(['genre' => 'Aventura']);

        $migration = $this->migration();
        $migration->up();
        $this->assertSame([self::LEGACY], $old->fresh()->genres);
        $migration->up();
        $migration->down();

        $this->assertSame([self::LEGACY], $old->fresh()->genres);
        $this->assertSame($old->genre, $old->fresh()->genre);
        $this->assertSame(['Comédia', 'Drama'], $existing->fresh()->genres);
        $this->assertSame(['BR' => [['name' => 'Canal Á']]], $existing->fresh()->streamings);
    }

    public function test_edit_can_keep_or_remove_a_legacy_genre_without_restoring_it_on_backfill(): void
    {
        $this->actingAs(User::factory()->create());
        $movie = $this->legacyMovie();
        $migration = $this->migration();
        $migration->up();

        Volt::test('edit-movie-modal', ['movie' => $movie->refresh()])
            ->call('openModal')
            ->assertSee(self::LEGACY)
            ->set('title', 'Sessão revisada')
            ->set('genres', [self::LEGACY, 'Comédia'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Sessão revisada', $movie->refresh()->title);
        $this->assertSame([self::LEGACY, 'Comédia'], $movie->genres);
        Volt::test('edit-movie-modal', ['movie' => $movie])
            ->set('genres', [])
            ->call('save')
            ->assertHasNoErrors();

        $migration->up();
        $this->assertSame([], $movie->fresh()->genres);
    }

    public function test_editor_cannot_add_unlisted_genres_or_restore_removed_ones_from_a_stale_form(): void
    {
        $this->actingAs(User::factory()->create());
        $movie = $this->legacyMovie();
        $this->migration()->up();
        $form = Volt::test('edit-movie-modal', ['movie' => $movie->refresh()]);
        $form->set('genres', ['Ficção'])->call('save')->assertHasErrors('genres.0');
        $this->assertSame([self::LEGACY], $movie->fresh()->genres);

        $movie->update(['genres' => ['Drama']]);
        $form->set('genres', [self::LEGACY])->call('save')->assertHasErrors('genres.0');
        $this->assertSame(['Drama'], $movie->fresh()->genres);
    }
}
