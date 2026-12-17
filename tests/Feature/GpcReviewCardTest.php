<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Reviews;
use App\Models\User;
use App\Support\Frontend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GpcReviewCardTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->withUnencryptedCookie(Frontend::COOKIE, 'gpc');
        $this->author = User::factory()->create(['name' => 'Lia Luz', 'username' => 'lia']);
        $this->movie = Movie::create([
            'title' => 'Última sessão', 'slug' => 'ultima-sessao', 'poster' => '',
            'status' => 'watched', 'added_by' => $this->author->id,
        ]);
    }

    private function review(?string $text, float $rating = 8.5, ?string $image = null): Reviews
    {
        return $this->movie->reviews()->create([
            'user_id' => $this->author->id, 'status' => 'published',
            'rating' => $rating, 'content' => $text, 'image_path' => $image,
        ]);
    }

    public function test_movie_and_profile_share_the_formatted_content_and_original_permalink(): void
    {
        $image = 'review-images/fotograma.png';
        $markup = '<em class="literal">Trecho literal</em>';
        $text = "**Fotografia**\n`Luz na estação|Lia Luz`\n".$markup."\n"
            .str_repeat('A câmera acompanha o trem e o reflexo na janela. ', 40).'Fim da crítica.';
        $this->review($text, 8.5, $image);

        $movie = $this->get('/movies/ultima-sessao')->assertOk()
            ->assertSee('id="review-lia"', false)
            ->assertSee('/user/lia', false)
            ->assertSeeText('Lia Luz');
        $profile = $this->get('/user/lia')->assertOk()
            ->assertSee('/movies/ultima-sessao#review-lia', false)
            ->assertSeeText('Última sessão');

        foreach ([$movie, $profile] as $page) {
            $page->assertSee('data-review-card', false)
                ->assertSeeText('8,5')
                ->assertSee('Fotografia</strong>', false)
                ->assertSeeText('Luz na estação')
                ->assertSee($markup)
                ->assertDontSee($markup, false)
                ->assertSeeText('Fim da crítica.')
                ->assertSee('Ler mais')
                ->assertSee(asset('storage/'.$image), false);
        }
    }

    public function test_legacy_rating_without_comment_does_not_disappear_even_when_zero(): void
    {
        $this->review(null, 0);
        foreach (['/movies/ultima-sessao', '/user/lia'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-review-card', false)
                ->assertSeeText('Apenas a nota')
                ->assertSeeText('0,0');
        }
    }

    public function test_switching_to_classic_keeps_the_same_review_and_anchor_without_gpc_cards(): void
    {
        $this->review('A montagem dá o ritmo.');
        foreach (['gpc', 'classic', 'gpc'] as $mode) {
            $this->withUnencryptedCookie(Frontend::COOKIE, $mode);
            $movie = $this->get('/movies/ultima-sessao')->assertOk()->assertSee('id="review-lia"', false);
            $profile = $this->get('/user/lia')->assertOk()->assertSee('/movies/ultima-sessao#review-lia', false);
            foreach ([$movie, $profile] as $page) {
                $page->assertSeeText('A montagem dá o ritmo.');
                if ($mode === 'classic') {
                    $page->assertDontSee('data-review-card', false);
                } else {
                    $page->assertSee('data-review-card', false);
                }
            }
        }
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_only_the_author_gets_the_edit_form_and_can_change_the_review(): void
    {
        $review = $this->review('Primeira leitura.');
        $edit = route('reviews.update', $review);
        $create = route('reviews.store');
        $payload = ['content' => 'Segunda leitura.', 'rating' => 7.5];

        $this->get('/movies/ultima-sessao')->assertOk()
            ->assertDontSee('action="'.$edit.'"', false)
            ->assertDontSee('action="'.$create.'"', false);
        $this->put($edit, $payload)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get('/movies/ultima-sessao')->assertOk()
            ->assertSee('action="'.$create.'"', false)
            ->assertDontSee('action="'.$edit.'"', false);
        $this->put($edit, $payload)->assertForbidden();
        $this->assertSame('Primeira leitura.', $review->fresh()->content);

        $this->actingAs($this->author);
        $this->get('/movies/ultima-sessao')->assertOk()
            ->assertSee('action="'.$edit.'"', false)
            ->assertDontSee('action="'.$create.'"', false);
        $this->put($edit, $payload)->assertRedirect(route('movies.show', $this->movie->slug));
        $this->get('/user/lia')->assertOk()->assertSeeText('Segunda leitura.')->assertSeeText('7,5');
        $this->assertDatabaseCount('reviews', 1);
    }
}
