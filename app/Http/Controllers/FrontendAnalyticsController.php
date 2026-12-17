<?php

namespace App\Http\Controllers;

use App\Support\Frontend;
use App\Support\FrontendAnalytics;
use App\Support\FrontendReport;
use Illuminate\Http\Request;

class FrontendAnalyticsController extends Controller
{
    /** Sent by resources/js/frontend-analytics.js while a tab is visible and in use. */
    public function heartbeat(Request $request)
    {
        abort_unless(FrontendAnalytics::enabled(), 404);
        $data = $request->validate([
            'frontend' => 'required|in:'.implode(',', Frontend::MODES),
            'pv'       => 'sometimes|boolean',
        ]);

        if ($data['frontend'] !== Frontend::mode()) {
            return response()->noContent();
        }

        FrontendAnalytics::heartbeat($request, $data['frontend'], (bool) ($data['pv'] ?? false));

        return response()->noContent();
    }

    /** Admin-only: classic vs Gem-Prime's Cut usage. */
    public function index(Request $request)
    {
        abort_unless(FrontendAnalytics::enabled(), 404);
        abort_unless(auth()->user()?->is_admin, 403);

        $range = (string) $request->query('range', '30');
        if (!array_key_exists($range, FrontendReport::RANGES)) {
            $range = '30';
        }

        return view('admin.frontends', [
            'range'  => $range,
            'report' => FrontendReport::build($range),
        ]);
    }
}
