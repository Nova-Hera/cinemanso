<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Reviews;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ReviewImageTest extends TestCase
{
    use RefreshDatabase;

    private Movie $movie;
    private const ORIGINAL = 'review-images/original.png';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->movie = Movie::create(['title' => 'Sessão', 'slug' => 'sessao', 'poster' => '']);
        Storage::fake('public');
    }

    private function existingReview(): Reviews
    {
        Storage::disk('public')->put(self::ORIGINAL, 'previous file');
        return Reviews::create([
            'movie_id' => $this->movie->id,
            'user_id' => auth()->id(),
            'content' => 'Antes',
            'rating' => 7,
            'status' => 'published',
            'image_path' => self::ORIGINAL,
        ]);
    }

    private function failUpload(): void
    {
        // The public disk uses throw=false. Simulate its documented failure value.
        $disk = Mockery::mock(Storage::disk('public'))->makePartial();
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('public', $disk);
    }

    private function submission(): array
    {
        return [
            'content' => 'Texto preservado',
            'rating' => '8.5',
            'image' => UploadedFile::fake()->image('new.png'),
        ];
    }

    public function test_failed_upload_on_creation_keeps_the_draft_without_publishing(): void
    {
        $this->failUpload();
        $this->from(route('movies.show', $this->movie->slug))
            ->post(route('reviews.store'), ['movie_id' => $this->movie->id] + $this->submission())
            ->assertSessionHasErrors('image')
            ->assertSessionHasInput('content', 'Texto preservado')
            ->assertSessionHasInput('rating', '8.5');
        $this->assertDatabaseCount('reviews', 0);
        $this->assertNull($this->movie->fresh()->rating);
    }

    public function test_failed_replacement_keeps_original_file_and_text_and_returns_the_draft(): void
    {
        $review = $this->existingReview();
        $disk = Storage::disk('public');
        $this->failUpload();
        $this->from(route('movies.show', $this->movie->slug))
            ->put(route('reviews.update', $review), $this->submission())
            ->assertSessionHasErrors('image')
            ->assertSessionHasInput('content', 'Texto preservado');

        $this->assertSame(self::ORIGINAL, $review->fresh()->image_path);
        $this->assertSame('Antes', $review->fresh()->content);
        $this->assertSame('previous file', $disk->get(self::ORIGINAL));
    }

    public function test_replacement_deletes_old_file_only_after_saving_the_record(): void
    {
        $review = $this->existingReview();
        Reviews::updated(fn () => Storage::disk('public')->assertExists(self::ORIGINAL));
        $this->put(route('reviews.update', $review), $this->submission())
            ->assertRedirect(route('movies.show', $this->movie->slug));
        $review->refresh();
        Storage::disk('public')->assertExists($review->image_path);
        Storage::disk('public')->assertMissing(self::ORIGINAL);
        $this->assertSame('Texto preservado', $review->content);
        $this->assertEquals(8.5, $this->movie->fresh()->rating);
    }

    public function test_cancelled_database_save_removes_only_the_new_file(): void
    {
        $review = $this->existingReview();
        Reviews::updating(fn () => false);
        $this->put(route('reviews.update', $review), $this->submission())
            ->assertSessionHasErrors('content')
            ->assertSessionHasInput('content', 'Texto preservado');
        $this->assertSame(self::ORIGINAL, $review->fresh()->image_path);
        $this->assertSame([self::ORIGINAL], Storage::disk('public')->allFiles());
    }

    public function test_edit_recalculates_the_average_without_changing_another_users_review(): void
    {
        $review = $this->existingReview();
        $other = Reviews::create([
            'movie_id' => $this->movie->id,
            'user_id' => User::factory()->create()->id,
            'content' => 'Outra pessoa', 'rating' => 6, 'status' => 'published',
        ]);

        $this->put(route('reviews.update', $review), ['content' => 'Nova nota', 'rating' => 8.5])
            ->assertRedirect(route('movies.show', $this->movie->slug));
        $this->assertEquals(7.25, $this->movie->fresh()->rating);
        $this->assertEquals(6, $other->fresh()->rating);
        $this->assertSame(self::ORIGINAL, $review->fresh()->image_path);
    }

    public function test_explicit_removal_clears_the_reference_then_deletes_the_file(): void
    {
        $review = $this->existingReview();
        Reviews::updated(fn () => Storage::disk('public')->assertExists(self::ORIGINAL));
        $this->put(route('reviews.update', $review), [
            'content' => 'Sem foto', 'rating' => 7, 'remove_image' => '1',
        ])->assertRedirect(route('movies.show', $this->movie->slug));
        $this->assertNull($review->fresh()->image_path);
        Storage::disk('public')->assertMissing(self::ORIGINAL);
    }
}
