<?php

namespace Tests\Feature;

use App\Models\FrontendEvent;
use App\Models\FrontendStint;
use App\Models\FrontendSwitch;
use App\Models\Movie;
use App\Models\User;
use App\Support\Frontend;
use App\Support\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FrontendAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private string $visitor;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.frontend_analytics' => true]);
        $this->visitor = (string) Str::uuid();
    }

    private function beat(string $frontend, bool $pageView = false)
    {
        return $this->withCookie(Visitor::COOKIE, $this->visitor)
            ->post('/analytics/heartbeat', ['frontend' => $frontend, 'pv' => $pageView ? '1' : '0']);
    }

    public function test_disabled_analytics_does_not_identify_or_count_visits(): void
    {
        config(['app.frontend_analytics' => false]);
        $this->get('/')->assertOk()->assertCookieMissing(Visitor::COOKIE)->assertDontSee('name="cm-frontend"', false);
        $this->beat('gpc')->assertNotFound();
        $this->post('/interface', ['mode' => 'classic'])->assertStatus(303);
        \App\Support\FrontendAnalytics::event('status');
        $this->assertSame(0, FrontendStint::count() + FrontendSwitch::count() + FrontendEvent::count());

        config(['app.frontend_analytics' => true, 'studio.enabled' => true]);
        $this->assertFalse(\App\Support\FrontendAnalytics::enabled());
    }

    public function test_switching_palette_is_not_a_frontend_change(): void
    {
        $this->beat('gpc', true);
        $this->post('/interface', ['mode' => 'gpc', 'palette' => 'emperor'])->assertStatus(303);
        $this->assertSame(0, FrontendSwitch::count());
        $this->post('/interface', ['mode' => 'classic', 'return_to' => '/movies?genre=Drama'])->assertStatus(303);
        $this->assertSame('movies.index', FrontendSwitch::sole()->page);
    }

    public function test_pages_give_a_visitor_id_and_the_frontend_meta(): void
    {
        $this->get('/')->assertOk()
            ->assertCookie(Visitor::COOKIE)
            ->assertSee('<meta name="cm-frontend" content="gpc">', false);
    }

    public function test_heartbeats_build_a_stint_and_a_long_gap_starts_another(): void
    {
        $this->beat('gpc', true)->assertNoContent();
        $this->travel(20)->seconds();
        $this->beat('gpc');
        $this->travel(5)->minutes();
        $this->beat('gpc', true); // capped at one beat

        $stint = FrontendStint::sole();
        $this->assertSame('gpc', $stint->frontend);
        $this->assertSame(50, $stint->active_seconds);
        $this->assertSame(2, $stint->page_views);

        $this->travel(31)->minutes();
        $this->beat('gpc');

        $this->assertSame(2, FrontendStint::count());
        $this->assertSame('idle', $stint->fresh()->ended_by);
        $this->assertSame(0, FrontendStint::latest('id')->first()->active_seconds);
    }

    public function test_the_crown_logs_the_switch_and_the_time_spent(): void
    {
        $this->beat('gpc', true);
        $this->travel(30)->seconds();
        $this->beat('gpc');

        $this->withCookie(Visitor::COOKIE, $this->visitor)
            ->withUnencryptedCookie(Frontend::COOKIE, 'gpc')
            ->from('/movies')->get('/frontend/classic')
            ->assertRedirect('/movies');

        $switch = FrontendSwitch::sole();
        $this->assertSame(['gpc', 'classic', 'movies.index', 30],
            [$switch->from, $switch->to, $switch->page, $switch->seconds_on_from]);
        $this->assertSame('switch', FrontendStint::oldest('id')->first()->ended_by);
        $this->assertSame('classic', FrontendStint::latest('id')->first()->frontend);
    }

    public function test_bad_or_bot_heartbeats_are_ignored(): void
    {
        $this->beat('neon')->assertRedirect();
        $this->withHeader('User-Agent', 'Googlebot/2.1')->beat('gpc');

        $this->assertSame(0, FrontendStint::count());
    }

    public function test_status_changes_are_counted_per_frontend(): void
    {
        $user = User::factory()->create();
        $movie = Movie::create([
            'title' => 'Filme', 'slug' => 'filme', 'poster' => 'poster.jpg',
            'status' => 'watchlist', 'added_by' => $user->id,
        ]);

        $this->actingAs($user)->patch(route('movies.updateStatus', $movie), ['status' => 'watched']);

        $this->assertSame(['gpc', 'status'], [FrontendEvent::sole()->frontend, FrontendEvent::sole()->type]);
    }

    public function test_only_admins_see_the_report(): void
    {
        $this->get('/admin/frontends')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/frontends')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $other = (string) Str::uuid();
        FrontendStint::insert([
            ['visitor_id' => $this->visitor, 'user_id' => $admin->id, 'frontend' => 'classic', 'is_mobile' => false,
             'started_at' => now()->subHours(3), 'last_seen_at' => now()->subHours(3), 'active_seconds' => 120, 'page_views' => 3, 'ended_by' => 'switch'],
            ['visitor_id' => $this->visitor, 'user_id' => $admin->id, 'frontend' => 'gpc', 'is_mobile' => false,
             'started_at' => now()->subHours(2), 'last_seen_at' => now()->subHours(2), 'active_seconds' => 600, 'page_views' => 9, 'ended_by' => null],
            ['visitor_id' => $other, 'user_id' => null, 'frontend' => 'classic', 'is_mobile' => true,
             'started_at' => now()->subHour(), 'last_seen_at' => now()->subHour(), 'active_seconds' => 300, 'page_views' => 2, 'ended_by' => null],
        ]);
        FrontendSwitch::insert([
            ['visitor_id' => $this->visitor, 'user_id' => $admin->id, 'from' => 'classic', 'to' => 'gpc',
             'page' => 'home', 'seconds_on_from' => 120, 'created_at' => now()->subHours(3)],
            ['visitor_id' => $this->visitor, 'user_id' => $admin->id, 'from' => 'gpc', 'to' => 'classic',
             'page' => 'movies.index', 'seconds_on_from' => 600, 'created_at' => now()->subHours(3)->addSeconds(40)],
        ]);

        $this->actingAs($admin)->get('/admin/frontends?range=7')->assertOk()
            ->assertSee("Clássico x Gem-Prime's Cut")
            ->assertSee('2min 00s')   // time on classic before switching
            ->assertSee('10min 00s')  // time on gpc
            ->assertSee('movies.index')
            ->assertSee('50%');       // one person prefers each
    }
}
