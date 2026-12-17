<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Movie;

class MovieController extends Controller
{
    public function show(Movie $movie) {
        $movie->load('reviews.user', 'addedBy');

        $ratings = $movie->reviews->pluck('rating');
        $media = $movie->rating;
        $mediana = $ratings->median();
        $scores = $movie->modalRatings();
        $moda = count($scores) >= 4 ? 'Multimodal' : implode('; ', array_map(
            fn ($score) => str_replace('.', ',', (string) $score), $scores
        ));

        $totalRated = Movie::whereNotNull('rating')->count();

        if ($movie->rating !== null) {
            $ranking = Movie::whereNotNull('rating')->where('rating', '>', $movie->rating)->count() + 1;

            // Ranked in PHP: MariaDB's JSON_CONTAINS misses a genre stored with other escaping.
            $rated = Movie::whereNotNull('rating')->get(['id', 'rating', 'genres']);
            $genreRankings = [];
            $genreTotals   = [];
            foreach (Movie::canonicalGenres($movie->genres) as $g) {
                $inGenre = $rated->filter(fn (Movie $m) => $m->hasGenre($g));
                $genreRankings[$g] = $inGenre->filter(fn (Movie $m) => (float) $m->rating > (float) $movie->rating)->count() + 1;
                $genreTotals[$g]   = $inGenre->count();
            }
        } else {
            $ranking       = null;
            $genreRankings = [];
            $genreTotals   = [];
        }

        $recent = session()->get('recent_items', []);
        $recent = array_values(array_filter($recent, fn ($i) => !($i['type'] === 'movie' && $i['id'] === $movie->id)));
        array_unshift($recent, ['type' => 'movie', 'id' => $movie->id]);
        session()->put('recent_items', array_slice($recent, 0, 15));

        $userReview = auth()->check() ? $movie->reviews->firstWhere('user_id', auth()->id()) : null;

        return view('movies.show', compact('movie', 'userReview', 'media', 'mediana', 'moda', 'ranking', 'totalRated', 'genreRankings', 'genreTotals'));
    }

    public function updateStatus(Movie $movie, \Illuminate\Http\Request $request)
    {
        if(!auth()->check()) {
            abort(403);
        }
        $request->validate(['status' => 'required|in:watchlist,watching,watched']);
        $movie->update(['status' => $request->status]);
        \App\Support\FrontendAnalytics::event('status');
        return back();
    }
}
