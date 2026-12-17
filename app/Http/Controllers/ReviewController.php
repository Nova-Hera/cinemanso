<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Reviews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ReviewController extends Controller
{
    private const RULES = [
        'rating'  => 'required|numeric|min:0|max:10',
        'content' => 'required|string',
        'image'   => 'nullable|image|max:4096',
    ];

    public function store(Request $request)
    {
        $request->validate(self::RULES + ['movie_id' => 'required|exists:movies,id']);

        $response = $this->save($request, new Reviews([
            'movie_id' => $request->movie_id,
            'user_id'  => auth()->id(),
            'status'   => 'published',
        ]));
        \App\Support\FrontendAnalytics::event('review');

        return $response;
    }

    public function edit(Reviews $review)
    {
        if ($review->user_id !== auth()->id()) {
            abort(403);
        }

        $review->load('movie');

        return view('reviews.edit', compact('review'));
    }

    public function update(Request $request, Reviews $review)
    {
        if ($review->user_id !== auth()->id()) {
            abort(403);
        }

        $request->validate(self::RULES + ['remove_image' => 'sometimes|boolean']);

        return $this->save($request, $review);
    }

    private function save(Request $request, Reviews $review)
    {
        $movie = Movie::findOrFail($review->movie_id);
        $newImage = null;
        if ($request->hasFile('image')) {
            try {
                $newImage = $request->file('image')->store('review-images', 'public');
                if (!$newImage) {
                    throw new RuntimeException('Could not write review image to the public disk.');
                }
            } catch (Throwable $e) {
                report($e);
                // Validation redirects keep rating and text in old() for retry.
                throw ValidationException::withMessages([
                    'image' => 'Não foi possível salvar a imagem. Anexe-a novamente ou envie só o texto.',
                ]);
            }
        }

        try {
            DB::transaction(function () use ($request, $review, $movie, $newImage) {
                // Serialize reviews of this film before reading the average or replacing a file.
                $movie = Movie::lockForUpdate()->findOrFail($movie->getKey());
                if ($review->exists) {
                    $review = Reviews::where('movie_id', $movie->getKey())
                        ->where('user_id', auth()->id())
                        ->lockForUpdate()->findOrFail($review->getKey());
                }
                $oldImage = $review->image_path;
                $review->rating = $request->rating;
                $review->content = $request->content;
                if ($newImage || $request->boolean('remove_image')) {
                    $review->image_path = $newImage;
                }

                if (!$review->save() || !$movie->update(['rating' => $movie->reviews()->avg('rating')])) {
                    throw new RuntimeException('Review or rating update was cancelled.');
                }

                if ($oldImage && $oldImage !== $review->image_path) {
                    DB::afterCommit(fn () => $this->deleteImage($oldImage));
                }
            });
        } catch (Throwable $e) {
            if ($newImage) {
                $this->deleteImage($newImage);
            }
            report($e);
            throw ValidationException::withMessages([
                'content' => 'A avaliação não foi salva. Confira o texto e tente novamente.',
            ]);
        }

        return redirect()->route('movies.show', $movie->slug);
    }

    private function deleteImage(string $path): void
    {
        // A cleanup error must never undo the successful replacement.
        try {
            if (!Storage::disk('public')->delete($path)) {
                throw new RuntimeException('Could not remove an unused review image.');
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
