<?php

namespace Tests\Feature;

use App\Livewire\Wheel;
use App\Models\Movie;
use App\Models\User;
use App\Support\Frontend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The classic frontend is the production default; phpunit.xml boots the GPC one. */
class ClassicFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        // The view paths are chosen while the app boots, so pick classic before that.
        $this->setDefault('classic');

        return parent::createApplication();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->setDefault('gpc');
    }

    private function setDefault(string $mode): void
    {
        putenv("FRONTEND_DEFAULT=$mode");
        $_ENV['FRONTEND_DEFAULT'] = $_SERVER['FRONTEND_DEFAULT'] = $mode;
    }

    public function test_classic_pages_render_with_the_crown(): void
    {
        $this->assertSame('classic', Frontend::mode());

        $user = User::factory()->create();
        $movie = Movie::create([
            'title' => 'Filme Clássico', 'slug' => 'filme-classico', 'poster' => 'poster.jpg',
            'status' => 'watchlist', 'added_by' => $user->id,
        ]);
        $this->actingAs($user);

        foreach (['/', '/movies', '/movies/'.$movie->slug, '/user/'.$user->username, '/wheel',
                  '/settings/profile', '/settings/password', '/settings/appearance'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('build/assets/classic-', false)
                ->assertSee(route('frontend.switch', 'gpc'), false);
        }

        Livewire::test(Wheel::class)->assertOk();
    }

    public function test_the_crown_stores_the_choice_and_returns(): void
    {
        $this->from('/movies')->get('/frontend/gpc')
            ->assertRedirect('/movies')
            ->assertPlainCookie(Frontend::COOKIE, 'gpc');

        $this->get('/frontend/nope')->assertNotFound();
    }
}
