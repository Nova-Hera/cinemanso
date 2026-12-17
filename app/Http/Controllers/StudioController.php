<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Studio;
use App\Support\StudioFixtures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class StudioController extends Controller
{
    public function image(string $folder, string $name): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless(Studio::active(), 404);
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $path = $folder.'/'.$name;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function index(): View
    {
        abort_unless(Studio::active(), 404);

        // Only the local CLI talks to Git. No code or URLs from the report are executed.
        $path = storage_path('app/studio/main-report.json');
        $report = is_file($path) ? json_decode(file_get_contents($path), true) : null;
        if (($report['base'] ?? null) !== config('cinemanso.classic_base')
            || !preg_match('/^[0-9a-f]{40}$/D', (string) ($report['main'] ?? ''))
            || !in_array($report['status'] ?? '', ['current', 'updates', 'diverged', 'behind'], true)
            || !is_array($report['files'] ?? null)
            || !is_string($report['checkedAt'] ?? null)
            || !\DateTimeImmutable::createFromFormat('Y-m-d\\TH:i:s.v\\Z', $report['checkedAt'])) {
            $report = null;
        }

        return view('studio.index', compact('report'));
    }

    public function login(Request $request): RedirectResponse
    {
        $this->enter($request);

        return redirect()->route($request->input('next') === 'wheel' ? 'wheel' : 'studio.index');
    }

    public function ready(Request $request): RedirectResponse
    {
        $this->enter($request);
        StudioFixtures::resetWheel();

        return redirect()->route('wheel');
    }

    public function emptyRoom(Request $request): RedirectResponse
    {
        $this->enter($request);
        StudioFixtures::resetWheel(true);

        return redirect()->route('wheel');
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->enter($request);
        StudioFixtures::resetWheel();

        return redirect()->route('studio.index')->with('studioMessage', 'Roleta reiniciada. Os nove filmes voltaram à lista.');
    }

    private function enter(Request $request): void
    {
        abort_unless(Studio::active(), 404);
        if (Auth::id() !== 1) {
            Auth::login(User::findOrFail(1));
            $request->session()->regenerate();
        }
    }
}
