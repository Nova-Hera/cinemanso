<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\User;
use App\Support\CinemaMode;

class HomeController extends Controller
{
    public function index()
    {
        $recent = session('recent_items', []);

        $recentMovieIds = array_column(array_filter($recent, fn($i) => $i['type'] === 'movie'), 'id');
        $recentUserIds  = array_column(array_filter($recent, fn($i) => $i['type'] === 'user'),  'id');

        // Both layouts need the full catalogue, including recent items.
        $allMovies = Movie::all()->keyBy('id');
        $allUsers = User::orderBy('username')->get()->keyBy('id');

        $items = [];
        foreach ($recent as $entry) {
            if ($entry['type'] === 'movie' && isset($allMovies[$entry['id']])) {
                $items[] = ['type' => 'movie', 'model' => $allMovies[$entry['id']]];
            } elseif ($entry['type'] === 'user' && isset($allUsers[$entry['id']])) {
                $items[] = ['type' => 'user', 'model' => $allUsers[$entry['id']]];
            }
        }

        $recentItems = collect($items);
        request()->attributes->set('cinemanso.recent', $recentItems);

        $sortedMovies = $allMovies->except($recentMovieIds)->sort(function ($a, $b) {
            $aWatched = $a->watched_at !== null;
            $bWatched = $b->watched_at !== null;

            if ($aWatched !== $bWatched) {
                return $aWatched ? -1 : 1;
            }

            if ($aWatched && ! $a->watched_at->eq($b->watched_at)) {
                return $b->watched_at->getTimestamp() <=> $a->watched_at->getTimestamp();
            }

            return strnatcmp($a->sort_title, $b->sort_title);
        });

        $sortedUsers = $allUsers->except($recentUserIds);

        if (CinemaMode::classic()) {
            foreach ($sortedMovies as $movie) {
                $items[] = ['type' => 'movie', 'model' => $movie];
            }
            foreach ($sortedUsers as $user) {
                $items[] = ['type' => 'user', 'model' => $user];
            }

            return view('welcome', compact('items', 'recentItems'));
        }

        $movies = $allMovies->only($recentMovieIds)->values()->concat($sortedMovies);
        $users = $allUsers->only($recentUserIds)->values()->concat($sortedUsers);
        $playing = $movies->where('status', 'watching');
        $next = $movies->where('status', 'watchlist');
        $featured = $playing->sortByDesc('updated_at')->first()
            ?? $next->sortByDesc('created_at')->first()
            ?? $movies->first();

        return view('welcome', compact('movies', 'users', 'recentItems', 'playing', 'next', 'featured'));
    }
}
