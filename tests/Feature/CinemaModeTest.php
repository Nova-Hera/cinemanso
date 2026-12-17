<?php

namespace Tests\Feature;

use App\Livewire\Wheel;
use App\Models\Movie;
use App\Models\User;
use App\Models\WheelDraw;
use App\Support\Frontend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CinemaModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.neko.url' => '', 'broadcasting.default' => 'null']);
        Http::preventStrayRequests();
    }

    public static function modes(): iterable
    {
        yield 'GPC' => ['gpc'];
        yield 'Clássico' => ['classic'];
    }

    private function page(string $uri, string $mode): TestResponse
    {
        return $this->get($uri)
            ->assertOk()
            ->assertSee('name="cinemanso-interface" content="'.$mode.'"', false)
            ->assertSee('action="'.route('interface.switch').'"', false);
    }

    public function test_default_bad_or_tampered_preference_falls_back_to_gpc(): void
    {
        $this->page('/', 'gpc')->assertSee('class="cine-home"', false);

        $this->withUnencryptedCookie(Frontend::COOKIE, 'unknown');
        $this->page('/', 'gpc');

        $this->withUnencryptedCookie(Frontend::COOKIE, 'CLASSIC');
        $this->page('/', 'gpc');
    }

    public function test_switch_round_trip_preserves_authentication_history_query_and_fragment(): void
    {
        $user = User::factory()->create();
        $history = [['type' => 'user', 'id' => $user->id]];
        $this->actingAs($user)->withSession(['recent_items' => $history]);

        foreach (['classic', 'gpc'] as $mode) {
            $returnTo = '/movies?genre=A%C3%A7%C3%A3o&sort=mediana#lista';
            $response = $this->post('/interface', ['mode' => $mode, 'return_to' => $returnTo])
                ->assertStatus(303)
                ->assertHeader('Location', $returnTo)
                ->assertPlainCookie(Frontend::COOKIE, $mode)
                ->assertSessionHas('recent_items', $history);

            // Replay the exact cookie delivered to the browser, including its lifetime and HttpOnly flag.
            $cookie = $response->getCookie(Frontend::COOKIE, false);
            $this->assertTrue($cookie->isHttpOnly());
            $this->assertGreaterThan(time(), $cookie->getExpiresTime());
            $this->withUnencryptedCookie(Frontend::COOKIE, $cookie->getValue());
            $this->page('/', $mode)->assertSee(route('users.show', $user->username), false);
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_only_a_fresh_mode_switch_preserves_a_live_vote(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $vote = DB::table('wheel_votes')->where('user_id', $user->id);
        DB::table('wheel_votes')->insert(['user_id' => $user->id, 'ready' => true, 'heartbeat_at' => now()]);

        $this->post('/interface', ['mode' => 'classic', 'return_to' => '/wheel'])->assertStatus(303);
        $this->withUnencryptedCookie(Frontend::COOKIE, 'classic');
        $this->page('/wheel', 'classic');
        $this->assertTrue((bool) $vote->value('ready'));
        $this->assertDatabaseCount(WheelDraw::class, 0);

        $this->page('/wheel', 'classic');
        $this->assertFalse((bool) $vote->value('ready'), 'The first redirect consumes the handoff.');

        (clone $vote)->update(['ready' => true, 'heartbeat_at' => now()->subSeconds(15)]);
        $this->post('/interface', ['mode' => 'gpc', 'return_to' => '/wheel'])->assertStatus(303);
        $this->withUnencryptedCookie(Frontend::COOKIE, 'gpc');
        $this->page('/wheel', 'gpc');
        $this->assertFalse((bool) $vote->value('ready'));
    }

    public function test_dismissed_result_does_not_reopen_on_an_immediate_switch(): void
    {
        $user = User::factory()->create();
        $movie = Movie::create([
            'title' => 'Filme', 'slug' => 'filme', 'poster' => '', 'status' => 'watching',
            'added_by' => $user->id,
        ]);
        $draw = WheelDraw::create([
            'movie_id' => $movie->id, 'drawn_at' => now()->subMinute(), 'target_angle' => 90,
        ]);

        $this->actingAs($user);
        \Livewire\Livewire::test(Wheel::class)->call('prepareNext', $draw->id)
            ->assertSet('dismissedDrawId', $draw->id);
        $this->post('/interface', ['mode' => 'classic', 'return_to' => '/wheel'])->assertStatus(303);
        $this->withUnencryptedCookie(Frontend::COOKIE, 'classic');
        $this->page('/wheel', 'classic')->assertSee('data-resolved="0"', false);
        $this->assertDatabaseCount(WheelDraw::class, 1);
    }

    public function test_crown_links_from_main_keep_their_contract_with_safe_redirects(): void
    {
        $this->from('https://outside.test/any')->get('/frontend/gpc')
            ->assertRedirect('/')->assertPlainCookie('cm_frontend', 'gpc');
        $this->from('/livewire/update')->get('/frontend/classic')
            ->assertRedirect('/')->assertPlainCookie('cm_frontend', 'classic');
        $this->from('/movies?sort=moda')->get('/frontend/gpc')->assertRedirect('/movies?sort=moda');
    }

    public function test_emperor_palette_keeps_the_same_page_and_never_restyles_classic(): void
    {
        $response = $this->post('/interface', ['mode' => 'gpc', 'palette' => 'emperor', 'return_to' => '/movies?sort=moda#lista']);
        $response->assertStatus(303)->assertHeader('Location', '/movies?sort=moda#lista')
            ->assertPlainCookie(Frontend::COOKIE, 'gpc')->assertCookie(Frontend::PALETTE, 'emperor');
        $this->withCookie(Frontend::PALETTE, 'emperor')->withUnencryptedCookie(Frontend::COOKIE, 'gpc');
        // Livewire replaces <html> attributes on every wire:navigate, without rerunning head scripts.
        foreach (['/', '/movies', '/login'] as $path) {
            $html = $this->page($path, 'gpc')->getContent();
            $this->assertMatchesRegularExpression('/<html\\b[^>]*data-cinema-palette="emperor"/', $html);
        }
        $this->page('/', 'gpc')->assertSee('Tema da GPC');
        $this->withUnencryptedCookie(Frontend::COOKIE, 'classic');
        $this->page('/', 'classic')->assertDontSee('data-cinema-palette', false)->assertDontSee('Tema da GPC');
        $this->post('/interface', ['mode' => 'classic', 'palette' => 'emperor'])->assertSessionHasErrors('palette');
        $this->post('/interface', ['mode' => 'gpc', 'palette' => 'invalid'])->assertSessionHasErrors('palette');
        $this->post('/interface', ['mode' => 'gpc', 'palette' => 'cinema'])->assertCookie(Frontend::PALETTE, 'cinema');
    }

    public function test_invalid_choice_is_rejected_and_return_path_must_be_local(): void
    {
        $this->get('/interface')->assertStatus(405);
        $this->post('/interface', ['mode' => 'unknown'])
            ->assertSessionHasErrors('mode')
            ->assertCookieMissing(Frontend::COOKIE);

        foreach (['https://outside.test', '//outside.test', '/\\outside.test', '/%2foutside.test',
                  '/%5coutside.test', "/movies?x=%0D%0A", 'javascript:void(0)'] as $path) {
            $this->post('/interface', ['mode' => 'classic', 'return_to' => $path])
                ->assertStatus(303)
                ->assertHeader('Location', '/');
        }
    }

    #[DataProvider('modes')]
    public function test_guest_views_render_the_selected_volt_form_without_opening_member_routes(string $mode): void
    {
        $this->withUnencryptedCookie(Frontend::COOKIE, $mode);
        $this->page('/login', $mode)
            ->assertSee('wire:submit="login"', false)
            ->assertSeeText($mode === 'classic' ? 'Logar na sua conta' : 'Entrar');

        foreach (['/register', '/forgot-password', '/reset-password/test-token'] as $uri) {
            $this->page($uri, $mode);
        }

        foreach (['/neko', '/wheel', '/settings/profile', '/dashboard'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
        $this->assertGuest();
    }

    #[DataProvider('modes')]
    public function test_member_can_open_settings_and_shared_room_and_join_without_a_draw(string $mode): void
    {
        $this->actingAs(User::factory()->create())->withUnencryptedCookie(Frontend::COOKIE, $mode);
        foreach (['/dashboard', '/settings/profile', '/settings/password', '/settings/appearance',
                  '/confirm-password', '/neko'] as $uri) {
            $this->page($uri, $mode);
        }

        $this->page('/wheel', $mode)
            ->assertSee($mode === 'classic' ? 'data-classic-wheel' : 'class="cw"', false)
            ->assertSee('wheel-spin.window', false)
            ->assertSee('clickCenter', false);
        $this->assertDatabaseCount(WheelDraw::class, 0);
    }

    #[DataProvider('modes')]
    public function test_catalogue_filters_ranking_old_review_links_and_recent_items_share_the_same_data(string $mode): void
    {
        $user = User::factory()->create(['username' => 'cinefilo']);
        $this->actingAs($user)->withUnencryptedCookie(Frontend::COOKIE, $mode);
        foreach ([
            ['Alfa', 'Drama', 'watchlist', 8.1],
            ['Beta', 'Drama', 'watchlist', 8.9],
            ['Gama', 'Drama', 'watched', 9.5],
            ['Delta', 'Ação', 'watchlist', 9.8],
        ] as [$title, $genre, $status, $score]) {
            $movie = Movie::create([
                'title' => $title, 'slug' => strtolower($title), 'poster' => '',
                'status' => $status, 'genres' => [$genre], 'added_by' => $user->id,
                'rating' => $score,
            ]);
            $movie->reviews()->create([
                'user_id' => $user->id, 'content' => null, 'rating' => $score, 'status' => 'published',
            ]);
        }

        $this->page('/movies?status=watchlist&genre=Drama&sort=moda', $mode)
            ->assertSee($mode === 'classic' ? 'filter-select' : 'cine-catalog', false)
            ->assertSeeInOrder(['/movies/beta', '/movies/alfa'], false)
            ->assertDontSee('/movies/gama', false)
            ->assertDontSee('/movies/delta', false);

        $this->get('/reviews/beta/cinefilo')->assertRedirect('/movies/beta#review-cinefilo');
        $this->page('/movies/beta', $mode)
            ->assertSee('id="review-cinefilo"', false)
            ->assertSessionHas('recent_items.0.type', 'movie');
        $this->page('/user/cinefilo', $mode)
            ->assertSessionHas('recent_items.0.type', 'user')
            ->assertSessionHas('recent_items.1.type', 'movie');
        $this->page('/', $mode)
            ->assertSee('/movies/beta', false)
            ->assertSee('/user/cinefilo', false);
    }
}
