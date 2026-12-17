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

        $ranking = null;
        $genreRankings = [];
        $genreTotals = [];
        $genres = $movie->genres;

        if ($movie->rating !== null && $genres) {
            // Compare canonical names in one pass, including legacy JSON with mixed escaping.
            $totalRated = 0;
            $ranking = 1;
            $genreTotals = array_fill_keys($genres, 0);
            $genreRankings = array_fill_keys($genres, 1);
            $rated = Movie::whereNotNull('rating')->select('rating', 'genres')->cursor();
            foreach ($rated as $other) {
                ++$totalRated;
                $higher = (float) $other->rating > (float) $movie->rating;
                if ($higher) {
                    ++$ranking;
                }
                foreach ($other->genres as $genre) {
                    if (isset($genreTotals[$genre])) {
                        ++$genreTotals[$genre];
                        if ($higher) {
                            ++$genreRankings[$genre];
                        }
                    }
                }
            }
        } else {
            $totalRated = Movie::whereNotNull('rating')->count();
            if ($movie->rating !== null) {
                $ranking = Movie::where('rating', '>', $movie->rating)->count() + 1;
            }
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
