<?php

namespace App\Http\Controllers;

use App\Support\Frontend;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class InterfaceController
{
    // Keep existing links from main working without accepting external redirects.
    public function fromCrown(Request $request, string $mode): RedirectResponse
    {
        $origin = $request->getSchemeAndHttpHost();
        $back = url()->previous();
        $path = str_starts_with($back, $origin.'/') ? substr($back, strlen($origin)) : '/';

        return $this->choose($request, $mode, $path, true);
    }

    public function __invoke(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'mode' => ['required', 'in:classic,gpc', 'string'],
            'palette' => ['sometimes', 'string', 'in:cinema,emperor', 'prohibited_unless:mode,gpc'],
            'return_to' => ['nullable', 'string', 'max:8192'],
        ]);

        $response = $this->choose($request, $input['mode'], $input['return_to'] ?? '/', false);
        if (isset($input['palette'])) {
            $response->cookie(
                Frontend::PALETTE, $input['palette'], 60 * 24 * 365, '/', null,
                $request->isSecure() || config('session.secure'), true, false, 'lax'
            );
        }

        return $response;
    }

    private function choose(Request $request, string $mode, string $path, bool $legacy): RedirectResponse
    {
        $decoded = rawurldecode(explode('?', explode('#', $path, 2)[0], 2)[0]);
        if (preg_match('~^/(livewire|frontend|interface)(/|$)~i', $decoded)
            || !str_starts_with($path, '/') || str_starts_with($decoded, '//')
            || str_contains($decoded, '\\') || preg_match('/[\x00-\x1f\x7f]/', rawurldecode($path))) {
            $path = $decoded = '/';
        }

        if ($request->user() && $decoded === route('wheel', [], false)) {
            $request->session()->put('cinema.wheel.switch', [
                'user' => $request->user()->getKey(),
                'at' => now()->getTimestamp(),
            ]);
        }

        \App\Support\FrontendAnalytics::recordSwitch($request, $mode, $path);
        $redirect = $legacy ? redirect()->to($path) : new RedirectResponse($path, 303);

        return $redirect->cookie(
            Frontend::COOKIE, $mode, 60 * 24 * 365, '/', null,
            $request->isSecure() || config('session.secure'), true, false, 'lax'
        );
    }
}
