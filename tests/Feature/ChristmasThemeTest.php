<?php

namespace Tests\Feature;

use App\Support\ChristmasTheme;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ChristmasThemeTest extends TestCase
{
    public function test_auto_mode_follows_the_season(): void
    {
        config(['app.christmas_theme' => 'auto']);

        $this->assertFalse(ChristmasTheme::active(Carbon::parse('2026-11-30 12:00', ChristmasTheme::TIMEZONE)));
        $this->assertTrue(ChristmasTheme::active(Carbon::parse('2026-12-01 00:00', ChristmasTheme::TIMEZONE)));
        $this->assertTrue(ChristmasTheme::active(Carbon::parse('2026-12-25 12:00', ChristmasTheme::TIMEZONE)));
        $this->assertTrue(ChristmasTheme::active(Carbon::parse('2027-01-06 23:59', ChristmasTheme::TIMEZONE)));
        $this->assertFalse(ChristmasTheme::active(Carbon::parse('2027-01-07 00:00', ChristmasTheme::TIMEZONE)));
    }

    public function test_auto_mode_uses_brasilia_time(): void
    {
        config(['app.christmas_theme' => 'auto']);

        // 1 de dezembro 01:00 em utc ainda é 30 de novembro em brasília
        $this->assertFalse(ChristmasTheme::active(Carbon::parse('2026-12-01 01:00', 'UTC')));
        $this->assertTrue(ChristmasTheme::active(Carbon::parse('2026-12-01 03:00', 'UTC')));
    }

    public function test_on_and_off_override_the_date(): void
    {
        $july = Carbon::parse('2026-07-15 12:00', ChristmasTheme::TIMEZONE);
        $christmas = Carbon::parse('2026-12-25 12:00', ChristmasTheme::TIMEZONE);

        config(['app.christmas_theme' => 'on']);
        $this->assertTrue(ChristmasTheme::active($july));

        config(['app.christmas_theme' => 'off']);
        $this->assertFalse(ChristmasTheme::active($christmas));
    }

    public function test_decorations_render_only_in_season(): void
    {
        config(['app.christmas_theme' => 'auto']);

        Carbon::setTestNow(Carbon::parse('2026-12-12 12:00', ChristmasTheme::TIMEZONE));
        $this->assertStringContainsString('xmas-lights', Blade::render('<x-christmas.lights />'));
        $this->assertStringContainsString('xmas-snowcap', Blade::render('<x-christmas.snow-cap />'));

        Carbon::setTestNow(Carbon::parse('2026-07-15 12:00', ChristmasTheme::TIMEZONE));
        $this->assertStringNotContainsString('xmas-lights', Blade::render('<x-christmas.lights />'));
        $this->assertStringNotContainsString('xmas-snow', Blade::render('<x-christmas.snow />'));

        Carbon::setTestNow();
    }

    public function test_pixel_font_and_body_class_render_only_in_season(): void
    {
        config(['app.christmas_theme' => 'auto']);

        // o partial inteiro usa @vite (precisa de build/hot), então renderiza só o trecho do natal
        $head = file_get_contents(resource_path('views/partials/head.blade.php'));
        $this->assertSame(1, preg_match('/@christmas.*?@endchristmas/s', $head, $match));
        $fontSnippet = $match[0];
        $bodySnippet = '<body class="min-h-screen @christmas xmas @endchristmas">';

        Carbon::setTestNow(Carbon::parse('2026-12-12 12:00', ChristmasTheme::TIMEZONE));
        $this->assertStringContainsString('family=pixelify-sans:500,700', Blade::render($fontSnippet));
        $this->assertStringContainsString('xmas', Blade::render($bodySnippet));

        Carbon::setTestNow(Carbon::parse('2026-07-15 12:00', ChristmasTheme::TIMEZONE));
        $this->assertStringNotContainsString('pixelify', Blade::render($fontSnippet));
        $this->assertStringNotContainsString('xmas', Blade::render($bodySnippet));

        Carbon::setTestNow();
    }
}
