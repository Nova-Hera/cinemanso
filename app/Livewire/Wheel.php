<?php

namespace App\Livewire;

use App\Events\WheelSpun;
use App\Events\WheelStateChanged;
use App\Models\Movie;
use App\Models\WheelDraw;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use App\Support\Studio;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Roleta'])]
class Wheel extends Component
{
    public array  $segments       = [];
    public array  $watchlistList  = [];
    public int    $presentCount   = 0;
    public int    $readyCount      = 0;
    public bool   $iAmReady        = false;
    public array  $presentUsers    = [];
    public array  $presentUserIds  = [];
    public ?array $result          = null;
    public ?int   $drawId          = null;
    public ?float $targetAngle     = null;
    public float  $initRotation    = 0.0;
    public bool   $initShowResult  = false;
    public ?int   $lastAnimatedDrawId = null;

    private const RESULT_WINDOW_MIN = 10;   // how long the result card + winning layout stays shown
    private const SPIN_SECONDS = 16;
    private const PRESENCE_SECONDS = 12;
    public int $elapsedMs = 0;

    private array $palette = [
        '#b74137', '#286477', '#82539d', '#aa572b', '#4362a1',
        '#a94068', '#287467', '#a96b20', '#61519b', '#963c36',
    ];

    public function mount(): void
    {
        // A mode switch remounts Livewire. Only carry a live vote through that one redirect.
        $switch = session()->pull('cinema.wheel.switch');
        $cutoff = now()->subSeconds(self::PRESENCE_SECONDS);
        $resume = $switch && $switch['user'] === auth()->id()
            && $switch['at'] >= $cutoff->getTimestamp()
            && DB::table('wheel_votes')->where('user_id', auth()->id())
                ->where('heartbeat_at', '>=', $cutoff)->exists();
        if ($resume) {
            $this->dismissedDrawId = session('cinema.wheel.dismissed');
        } else {
            session()->forget('cinema.wheel.dismissed');
        }

        $this->heartbeat(!$resume);
        $this->publish(new WheelStateChanged());   // tell the others someone joined
        $this->refresh();
    }

    public function poll(): void
    {
        $this->heartbeat();
        $this->refresh();
    }

    #[\Livewire\Attributes\Locked]
    public ?int $dismissedDrawId = null;

    /** Leave the result screen locally without changing anyone else's draw. */
    public function prepareNext(int $drawId): void
    {
        if ($this->drawId === $drawId) {
            $this->dismissedDrawId = $drawId;
            session()->put('cinema.wheel.dismissed', $drawId);
        }
        $this->poll();
    }

    public function clickCenter(): void
    {
        $prevPresent = $this->presentCount;   // count as the user last saw it

        DB::table('wheel_votes')->upsert(
            ['user_id' => auth()->id(), 'ready' => true, 'heartbeat_at' => now()],
            ['user_id'],
            ['ready', 'heartbeat_at']
        );

        $this->loadPresence();

        $allReady    = $this->readyCount >= $this->presentCount && $this->presentCount >= 2;
        $someoneLeft = $this->presentCount < $prevPresent;   // count dropped since last seen

        // Spin only on a deliberate click at a stable full room — never as a side
        // effect of someone leaving. The first click after a leave just settles the
        // now-smaller count; a second, informed click then spins.
        $spun = $allReady && !$someoneLeft && $this->doSpin();

        // A spin announces itself with WheelSpun; any other click only changed the
        // ready count, which the other wheels would otherwise learn on their next poll.
        if (!$spun) {
            $this->publish(new WheelStateChanged());
        }

        // One full refresh per click: it picks up the brand-new draw (and animates it
        // for the clicker right away) or the new ready count.
        $this->refresh($spun);
    }

    /**
     * Push an event to the other open wheels. A failed push must never fail the
     * user's action — the poll fallback catches up — but it is reported, so a
     * broken broadcaster shows up in the log instead of silently degrading to polling.
     */
    private function publish(object $event): void
    {
        try {
            broadcast($event);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function heartbeat(bool $resetReady = false): void
    {
        Studio::syncGuests();
        DB::table('wheel_votes')->upsert(
            ['user_id' => auth()->id(), 'ready' => false, 'heartbeat_at' => now()],
            ['user_id'],
            $resetReady ? ['ready', 'heartbeat_at'] : ['heartbeat_at']
        );
    }

    /** Who is in the room and who is ready — the cheap half of refresh(). */
    private function loadPresence(): void
    {
        $cutoff = now()->subSeconds(self::PRESENCE_SECONDS);

        $votes = DB::table('wheel_votes')
            ->join('users', 'users.id', '=', 'wheel_votes.user_id')
            ->where('wheel_votes.heartbeat_at', '>=', $cutoff)
            ->select('users.id', 'users.name', 'users.profile_picture', 'wheel_votes.ready')
            ->get();

        $this->presentCount = $votes->count();
        $this->readyCount   = $votes->where('ready', true)->count();
        $this->iAmReady     = $votes->where('id', auth()->id())->where('ready', true)->isNotEmpty();
        $this->presentUsers   = $votes->map(fn ($u) => [
            'name'    => $u->name,
            'mine'    => $u->id === auth()->id(),
            'initials' => collect(explode(' ', $u->name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''),
            'picture' => $u->profile_picture,
            'ready'   => (bool) $u->ready,
        ])->values()->all();
        $this->presentUserIds = $votes->pluck('id')->all();
    }

    private function refresh(bool $justDrawn = false): void
    {
        $this->loadPresence();

        $now    = now();
        $recent = WheelDraw::with('movie')->latest('drawn_at')->latest('id')->first();

        $active = $recent
            && $recent->id !== $this->dismissedDrawId
            && $recent->movie
            && $recent->drawn_at
            && $recent->drawn_at->gt($now->copy()->subMinutes(self::RESULT_WINDOW_MIN));

        // The sidebar list reflects the current watchlist, grouped by user. While a
        // draw is active its movie is kept in the list even though it is already
        // "watching": the row is only dropped by the front-end, on the very state
        // that reveals the result card, so the list can never spoil the spin (and
        // colors stay in sync with the wheel's stored segments meanwhile).
        $drawnMovieId = $active ? $recent->movie_id : null;

        $items = $this->buildWatchlistItems($drawnMovieId);
        // Keep the saved colours if somebody enters or leaves during the result window.
        if ($active && !empty($recent->segments)) {
            $colours = array_column($recent->segments, 'color', 'movie_id');
            foreach ($items as $index => $item) {
                $items[$index]['color'] = $colours[$item['movie_id']] ?? $item['color'];
            }
        }
        $this->watchlistList = $this->watchlistListFrom($items, $drawnMovieId);

        if ($active) {
            $this->result = [
                'id'     => $recent->movie->id,
                'title'  => $recent->movie->title,
                'slug'   => $recent->movie->slug,
                'poster' => $recent->movie->poster,
            ];

            // Show the wheel exactly as it was at spin time so the pointer lands on the winner.
            $this->segments    = !empty($recent->segments) ? $recent->segments : $this->computeLiveSegments($items);
            $this->drawId      = $recent->id;
            $this->targetAngle = $recent->target_angle !== null ? (float) $recent->target_angle : null;

            // New arrivals and polling clients join at the current point of the draw.
            // The SQL timestamp has one-second precision, so don't skip the launch locally.
            $elapsed = $justDrawn ? 0 : max(0, (int) $recent->drawn_at->diffInSeconds($now));
            $fresh = $elapsed < self::SPIN_SECONDS;
            $this->elapsedMs = $fresh ? $elapsed * 1000 : 0;
            $willAnimate = $fresh
                && $this->targetAngle !== null
                && $this->lastAnimatedDrawId !== $recent->id;

            // Late arrivals (draw no longer fresh) see the wheel already resolved on the winner.
            if ($this->targetAngle !== null && !$fresh) {
                $this->initRotation   = fmod(360 - $this->targetAngle, 360);
                $this->initShowResult = true;
            } else {
                $this->initRotation   = 0.0;
                $this->initShowResult = false;
            }

            if ($willAnimate) {
                $this->lastAnimatedDrawId = $recent->id;
                $this->dispatch('wheel-spin', targetAngle: $this->targetAngle, drawId: $recent->id, elapsedMs: $this->elapsedMs);
            }
        } else {
            $this->elapsedMs      = 0;
            $this->result         = null;
            $this->segments       = $this->computeLiveSegments($items);
            $this->drawId         = null;
            $this->targetAngle    = null;
            $this->initRotation   = 0.0;
            $this->initShowResult = false;
        }
    }

    /** Draw a movie and announce it. Returns false when there was nothing to draw. */
    private function doSpin(): bool
    {
        $live = $this->computeLiveSegments($this->buildWatchlistItems());
        if (empty($live)) return false;

        $movie = $this->weightedPick($live);
        if (!$movie) return false;

        $angle = $this->angleForMovie($live, $movie->id);

        $draw = WheelDraw::create([
            'movie_id'     => $movie->id,
            'drawn_at'     => now(),
            'target_angle' => $angle,
            'segments'     => $live,
        ]);

        $movie->update(['status' => 'watching', 'watched_at' => now()->toDateString()]);
        DB::table('wheel_votes')->update(['ready' => false]);

        // Update fairness weights — only for users present during this spin.
        $winnerId = $movie->added_by;
        DB::table('wheel_votes')
            ->whereIn('user_id', $this->presentUserIds)
            ->where('user_id', '!=', $winnerId)
            ->increment('spins_since_last_win');
        if ($winnerId) {
            DB::table('wheel_votes')
                ->where('user_id', $winnerId)
                ->update(['spins_since_last_win' => 0]);
        }

        // Broadcast so every other open wheel spins at the same instant;
        // if the push fails the polling fallback covers it.
        $this->publish(new WheelSpun($draw->id, (float) $angle));

        return true;
    }

    /**
     * The wheel changed on another client: a movie was drawn, or someone joined or
     * flipped ready. Re-sync — refresh() reads the new counts and, for a fresh draw,
     * dispatches the spin animation to this browser.
     */
    protected function getListeners(): array
    {
        // The isolated studio has no Echo socket, so it uses the regular polling fallback.
        return Studio::active() ? [] : [
            'echo:wheel,.WheelSpun' => 'onWheelChanged',
            'echo:wheel,.WheelStateChanged' => 'onWheelChanged',
        ];
    }

    public function onWheelChanged(): void
    {
        $this->refresh();
    }

    private function weightedPick(array $segments): ?Movie
    {
        if (empty($segments)) return null;

        $pool = [];
        foreach ($segments as $seg) {
            $slots = max(1, (int) round($seg['weight'] * 100));
            for ($i = 0; $i < $slots; $i++) {
                $pool[] = $seg['movie_id'];
            }
        }

        $picked = $pool[random_int(0, count($pool) - 1)];
        return Movie::find($picked);
    }

    /**
     * Fetch the present users' watchlist movies grouped by user (added_by, then
     * insertion order) with a stable per-movie color. This grouped order drives
     * the sidebar and the colors; the wheel reshuffles a copy of these items.
     *
     * $includeMovieId keeps one movie that already left the watchlist (the movie
     * of the active draw) in the list, so it stays visible while the wheel spins.
     */
    private function buildWatchlistItems(?int $includeMovieId = null): array
    {
        $watchlist = Movie::query()
            ->whereNotIn('id', Studio::excludedMovieIds())
            ->where(function ($q) use ($includeMovieId) {
                $q->where(fn ($q) => $q->where('status', 'watchlist')
                    ->when(!empty($this->presentUserIds), fn ($q) => $q->whereIn('added_by', $this->presentUserIds)));

                if ($includeMovieId !== null) {
                    $q->orWhere('id', $includeMovieId);
                }
            })
            ->with('addedBy')
            ->orderBy('added_by')
            ->orderBy('id')
            ->get();

        if ($watchlist->isEmpty()) {
            return [];
        }

        // Weights are stored per-user in wheel_votes and only change while the user is present.
        $spinsSinceByUser = DB::table('wheel_votes')
            ->whereIn('user_id', $this->presentUserIds)
            ->pluck('spins_since_last_win', 'user_id')
            ->all();

        $colorIdx = 0;
        $items    = [];

        foreach ($watchlist as $movie) {
            $uid = $movie->added_by ?? 0;

            $spinsSince = $spinsSinceByUser[$uid] ?? 0;
            $weight = min(log($spinsSince + 1, 2) + 1, exp($spinsSince / 10));

            $items[] = [
                'movie_id'  => $movie->id,
                'title'     => $movie->title,
                'slug'      => $movie->slug,
                'poster'    => $movie->poster,
                'user_name' => $movie->addedBy?->name ?? '?',
                'weight'    => $weight,
                'color'     => $this->palette[$colorIdx++ % count($this->palette)],
            ];
        }

        return $items;
    }

    /**
     * The sidebar "Filmes na watchlist" rows — grouped by user, colors matching
     * each movie's slice on the wheel.
     *
     * The row of $drawnMovieId is flagged so the view can hide it in the same
     * breath as it reveals the result card, instead of on a timer of its own.
     */
    private function watchlistListFrom(array $items, ?int $drawnMovieId = null): array
    {
        return array_map(fn ($i) => [
            'movie_id'  => $i['movie_id'],
            'title'     => $i['title'],
            'slug'      => $i['slug'],
            'poster'    => $i['poster'],
            'user_name' => $i['user_name'],
            'color'     => $i['color'],
            'drawn'     => $i['movie_id'] === $drawnMovieId,
        ], $items);
    }

    /**
     * Build the wheel segments from the shared items in a stable, user-independent
     * pseudo-random order (sorted by a hash of the movie id), so a user's movies
     * are scattered around the wheel instead of clustered, while staying stable
     * across the 3s polls.
     */
    private function computeLiveSegments(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        usort($items, fn ($a, $b) => strcmp(md5((string) $a['movie_id']), md5((string) $b['movie_id'])));

        $totalWeight  = array_sum(array_column($items, 'weight'));
        $currentAngle = 0;
        $segments     = [];

        foreach ($items as $item) {
            $span       = min(($item['weight'] / $totalWeight) * 360, 359.9);
            $startAngle = $currentAngle;
            $endAngle   = $currentAngle + $span;
            $midAngle   = $currentAngle + $span / 2;

            // Split title into up to 2 lines for radial display
            $words = explode(' ', $item['title']);
            if (count($words) === 1 || mb_strlen($item['title']) <= 11) {
                $titleLines = [mb_strlen($item['title']) > 12 ? mb_substr($item['title'], 0, 11) . '…' : $item['title']];
            } else {
                $mid = (int) ceil(count($words) / 2);
                $l1  = implode(' ', array_slice($words, 0, $mid));
                $l2  = implode(' ', array_slice($words, $mid));
                $titleLines = [
                    mb_strlen($l1) > 12 ? mb_substr($l1, 0, 11) . '…' : $l1,
                    mb_strlen($l2) > 12 ? mb_substr($l2, 0, 11) . '…' : $l2,
                ];
            }

            $segments[] = [
                'movie_id'    => $item['movie_id'],
                'title'       => $item['title'],
                'user_name'   => $item['user_name'],
                'weight'      => $item['weight'],
                'color'       => $item['color'],
                'centerAngle' => $midAngle,
                'path'        => $this->sectorPath(200, 200, 180, 65, $startAngle, $endAngle),
                'textX'       => round(200 + 122 * sin(deg2rad($midAngle)), 2),
                'textY'       => round(200 - 122 * cos(deg2rad($midAngle)), 2),
                'titleLines'  => $titleLines,
                'fontSize'    => $span > 40 ? 11 : ($span > 22 ? 10 : 9),
                'showText'    => $span > 12,
            ];

            $currentAngle = $endAngle;
        }

        return $segments;
    }

    private function angleForMovie(array $segments, int $movieId): float
    {
        foreach ($segments as $seg) {
            if ($seg['movie_id'] === $movieId) {
                return $seg['centerAngle'];
            }
        }
        return 0;
    }

    private function sectorPath(float $cx, float $cy, float $R, float $r, float $startDeg, float $endDeg): string
    {
        $s = deg2rad($startDeg);
        $e = deg2rad($endDeg);

        $x1 = $cx + $R * sin($s);  $y1 = $cy - $R * cos($s);
        $x2 = $cx + $R * sin($e);  $y2 = $cy - $R * cos($e);
        $x3 = $cx + $r * sin($e);  $y3 = $cy - $r * cos($e);
        $x4 = $cx + $r * sin($s);  $y4 = $cy - $r * cos($s);

        $large = ($endDeg - $startDeg) > 180 ? 1 : 0;

        return sprintf(
            'M %.2f %.2f A %.2f %.2f 0 %d 1 %.2f %.2f L %.2f %.2f A %.2f %.2f 0 %d 0 %.2f %.2f Z',
            $x1, $y1, $R, $R, $large, $x2, $y2,
            $x3, $y3, $r, $r, $large, $x4, $y4
        );
    }

    public function render()
    {
        $history = WheelDraw::query()->select(['id','movie_id','drawn_at'])
            ->with('movie:id,title,poster,slug')->whereHas('movie')
            ->latest('drawn_at')->latest('id')->limit(12)->get();

        return view('livewire.wheel', [
            'history' => $history,
            'palette' => $this->palette,
            'spinMs' => self::SPIN_SECONDS * 1000,
        ]);
    }
}
