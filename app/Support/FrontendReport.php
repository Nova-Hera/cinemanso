<?php

namespace App\Support;

use App\Models\FrontendEvent;
use App\Models\FrontendStint;
use App\Models\FrontendSwitch;
use Illuminate\Support\Collection;

/**
 * Turns the raw stints, switches and events into the numbers on /admin/frontends.
 * The data is small, so everything is computed in PHP.
 *
 * A "person" is a logged-in user (across devices) or, for anonymous visitors, the browser id;
 * an anonymous browser that later logs in is folded into that user.
 */
class FrontendReport
{
    public const RANGES = ['7' => '7 dias', '30' => '30 dias', '90' => '90 dias', 'all' => 'Tudo'];
    public const BOUNCE = 60;     // switching back within this many seconds counts as a bounce
    public const STICKY_DAYS = 7;

    public static function build(string $range): array
    {
        $since = $range === 'all' ? null : now()->subDays((int) $range);

        $stints = FrontendStint::when($since, fn ($q) => $q->where('started_at', '>=', $since))->orderBy('id')->get();
        $switches = FrontendSwitch::when($since, fn ($q) => $q->where('created_at', '>=', $since))->orderBy('id')->get();
        $events = FrontendEvent::when($since, fn ($q) => $q->where('created_at', '>=', $since))->get();

        $owners = $stints->concat($switches)->whereNotNull('user_id')->pluck('user_id', 'visitor_id');
        $person = fn ($row) => $row->user_id ? 'u'.$row->user_id
            : (isset($owners[$row->visitor_id]) ? 'u'.$owners[$row->visitor_id] : 'v'.$row->visitor_id);

        $stints->each(fn ($s) => $s->setAttribute('person', $person($s)));
        $switches->each(fn ($s) => $s->setAttribute('person', $person($s)));

        $people = self::people($stints, $switches);

        return [
            'totals'     => [
                'people'   => $people->count(),
                'stints'   => $stints->count(),
                'switches' => $switches->count(),
                'hours'    => $stints->sum('active_seconds') / 3600,
            ],
            'preferred'  => self::split($people, 'preferred'),
            'current'    => self::split($people, 'current'),
            'discovery'  => self::share($people->where('tried_gpc')->count(), $people->count()),
            'perPerson'  => self::perFrontend(fn ($f) => $people->pluck("active.$f")->filter()),
            'perDay'     => self::perDay($stints),
            'stintLen'   => self::perFrontend(fn ($f) => $stints->where('frontend', $f)->pluck('active_seconds')->filter()),
            'switchBack' => self::switchBack($switches),
            'pingPong'   => $switches->countBy('person')->filter(fn ($n) => $n >= 3)->count(),
            'sticky'     => self::sticky($stints, $switches),
            'pages'      => self::pages($switches),
            'engagement' => self::engagement($stints, $events),
            'segments'   => self::segments($people),
            'daily'      => self::daily($stints),
        ];
    }

    private static function people(Collection $stints, Collection $switches): Collection
    {
        $switchCounts = $switches->countBy('person');

        return $stints->groupBy('person')->map(function (Collection $rows, string $key) use ($switchCounts) {
            $active = [];
            foreach (Frontend::MODES as $f) {
                $active[$f] = $rows->where('frontend', $f)->sum('active_seconds');
            }
            $preferred = null;
            if ($active['classic'] !== $active['gpc']) {
                $preferred = $active['classic'] > $active['gpc'] ? 'classic' : 'gpc';
            }

            return [
                'active'    => $active,
                'preferred' => $preferred,
                'current'   => $rows->last()->frontend,
                'logged'    => str_starts_with($key, 'u'),
                'mobile'    => $rows->where('is_mobile', true)->count() * 2 > $rows->count(),
                'tried_gpc' => $rows->contains('frontend', 'gpc'),
                'switches'  => $switchCounts[$key] ?? 0,
            ];
        });
    }

    /** Count and share of people per frontend for one field; people with a tie or no time are left out. */
    private static function split(Collection $people, string $field): array
    {
        $counted = $people->pluck($field)->filter();
        $out = [];
        foreach (Frontend::MODES as $f) {
            $n = $counted->filter(fn ($v) => $v === $f)->count();
            $out[$f] = ['count' => $n, 'share' => self::share($n, $counted->count())];
        }

        return $out;
    }

    /** Mean, median and count per frontend of the values the callback returns. */
    private static function perFrontend(callable $values): array
    {
        $out = [];
        foreach (Frontend::MODES as $f) {
            $out[$f] = self::stats($values($f));
        }

        return $out;
    }

    /** Active time per person on each day they used a frontend. */
    private static function perDay(Collection $stints): array
    {
        return self::perFrontend(fn ($f) => $stints->where('frontend', $f)
            ->groupBy(fn ($s) => $s->person.'|'.$s->started_at->toDateString())
            ->map(fn ($rows) => $rows->sum('active_seconds'))
            ->filter()->values());
    }

    /**
     * How long people stay on a frontend before switching back to the other one:
     * active time (seconds_on_from) and wall-clock time between the two crown clicks.
     */
    private static function switchBack(Collection $switches): array
    {
        $out = [];
        foreach (Frontend::MODES as $f) {
            $out[$f] = [
                'active' => self::stats($switches->where('from', $f)->pluck('seconds_on_from')->filter(fn ($v) => $v !== null)),
                'wall'   => collect(),
            ];
        }

        $bounces = 0;
        $returns = 0;
        foreach ($switches->groupBy('person') as $rows) {
            $rows = $rows->values();
            for ($i = 1; $i < $rows->count(); ++$i) {
                $went = $rows[$i - 1];
                $back = $rows[$i];
                if ($back->from !== $went->to) {
                    continue;
                }
                $seconds = max(0, $went->created_at->diffInSeconds($back->created_at));
                $out[$went->to]['wall']->push($seconds);
                ++$returns;
                if ($seconds <= self::BOUNCE) {
                    ++$bounces;
                }
            }
        }

        foreach (Frontend::MODES as $f) {
            $out[$f]['wall'] = self::stats($out[$f]['wall']);
        }
        $out['returns'] = $returns;
        $out['bounces'] = $bounces;
        $out['bounceRate'] = self::share($bounces, $switches->count());

        return $out;
    }

    /** Of the people who first switched to GPC at least a week ago and came back later, how many are on GPC now. */
    private static function sticky(Collection $stints, Collection $switches): array
    {
        $cutoff = now()->subDays(self::STICKY_DAYS);
        $eligible = 0;
        $stayed = 0;

        foreach ($switches->where('to', 'gpc')->groupBy('person') as $key => $rows) {
            $first = $rows->min('created_at');
            if ($first->gt($cutoff)) {
                continue;
            }
            $later = $stints->where('person', $key)->filter(fn ($s) => $s->started_at->gte($first->copy()->addDays(self::STICKY_DAYS)));
            if ($later->isEmpty()) {
                continue;
            }
            ++$eligible;
            if ($later->last()->frontend === 'gpc') {
                ++$stayed;
            }
        }

        return ['eligible' => $eligible, 'stayed' => $stayed, 'share' => self::share($stayed, $eligible)];
    }

    /** Pages where people clicked the crown, per direction. */
    private static function pages(Collection $switches): Collection
    {
        return $switches
            ->groupBy(fn ($s) => $s->from.'|'.($s->page ?? '?'))
            ->map(function ($rows, $key) {
                [$from, $page] = explode('|', $key, 2);

                return ['from' => $from, 'page' => $page, 'count' => $rows->count()];
            })
            ->sortByDesc('count')->take(10)->values();
    }

    /** Page views and actions per active hour on each frontend. */
    private static function engagement(Collection $stints, Collection $events): array
    {
        $types = $events->pluck('type')->unique()->sort()->values();
        $out = ['types' => $types];
        foreach (Frontend::MODES as $f) {
            $hours = $stints->where('frontend', $f)->sum('active_seconds') / 3600;
            $rate = fn ($n) => $hours > 0 ? $n / $hours : null;
            $row = [
                'hours'     => $hours,
                'pageViews' => $rate($stints->where('frontend', $f)->sum('page_views')),
                'events'    => [],
            ];
            foreach ($types as $type) {
                $row['events'][$type] = $rate($events->where('frontend', $f)->where('type', $type)->count());
            }
            $out[$f] = $row;
        }

        return $out;
    }

    private static function segments(Collection $people): array
    {
        $groups = [
            'Logados'  => $people->where('logged', true),
            'Anônimos' => $people->where('logged', false),
            'Desktop'  => $people->where('mobile', false),
            'Celular'  => $people->where('mobile', true),
        ];

        $out = [];
        foreach ($groups as $label => $group) {
            $row = ['people' => $group->count(), 'preferred' => self::split($group, 'preferred')];
            foreach (Frontend::MODES as $f) {
                $row['mean'][$f] = self::stats($group->pluck("active.$f")->filter())['mean'];
            }
            $out[$label] = $row;
        }

        return $out;
    }

    /** Active minutes per day on each frontend. */
    private static function daily(Collection $stints): array
    {
        $days = $stints->groupBy(fn ($s) => $s->started_at->toDateString())->sortKeys()
            ->map(function ($rows) {
                $out = [];
                foreach (Frontend::MODES as $f) {
                    $out[$f] = $rows->where('frontend', $f)->sum('active_seconds') / 60;
                }

                return $out;
            });

        return [
            'days' => $days,
            'max'  => max(1, $days->flatten()->max() ?? 0),
        ];
    }

    private static function stats(Collection $values): array
    {
        $values = $values->map(fn ($v) => (float) $v)->sort()->values();
        $n = $values->count();
        if ($n === 0) {
            return ['count' => 0, 'mean' => null, 'median' => null];
        }
        $mid = intdiv($n, 2);

        return [
            'count'  => $n,
            'mean'   => $values->avg(),
            'median' => $n % 2 ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2,
        ];
    }

    private static function share(int $part, int $whole): ?float
    {
        return $whole > 0 ? $part / $whole : null;
    }

    public static function duration(?float $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        $s = (int) round($seconds);
        if ($s < 60) {
            return $s.'s';
        }
        if ($s < 3600) {
            return intdiv($s, 60).'min '.str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT).'s';
        }

        return intdiv($s, 3600).'h '.str_pad((string) intdiv($s % 3600, 60), 2, '0', STR_PAD_LEFT).'min';
    }

    public static function percent(?float $share): string
    {
        return $share === null ? '—' : number_format($share * 100, 0, ',', '.').'%';
    }

    public static function label(string $frontend): string
    {
        return $frontend === 'gpc' ? "Gem-Prime's Cut" : 'Clássico';
    }
}
