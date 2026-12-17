<?php

use App\Models\Movie;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Normalize the mixed spellings and JSON encodings found in older imports.
// Retain the first backup so a retry never discards the original column.
return new class extends Migration
{
    private const BACKUP = 'movies_genres_backup';

    public function up(): void
    {
        if (!Schema::hasColumn('movies', 'genres')) {
            return;
        }

        if (!Schema::hasTable(self::BACKUP)) {
            Schema::create(self::BACKUP, function (Blueprint $table) {
                $table->unsignedBigInteger('movie_id')->primary();
                $table->longText('genres')->nullable();
                $table->timestamp('backed_up_at')->nullable();
            });
        }

        $this->processGenres(restore: false);
    }

    public function down(): void
    {
        if (Schema::hasTable(self::BACKUP) && Schema::hasColumn('movies', 'genres')) {
            $this->processGenres(restore: true);
        }
    }

    private function processGenres(bool $restore): void
    {
        DB::table('movies')->select('id')->chunkById(200, function ($batch) use ($restore) {
            DB::transaction(function () use ($batch, $restore) {
                $ids = $batch->pluck('id');
                $movies = DB::table('movies')->whereIn('id', $ids)
                    ->orderBy('id')->lockForUpdate()->get(['id', 'genres']);
                $backups = DB::table(self::BACKUP)->whereIn('movie_id', $ids)
                    ->get(['movie_id', 'genres'])->keyBy('movie_id');

                foreach ($movies as $movie) {
                    $backup = $backups->get($movie->id);
                    if (!$backup && $restore) {
                        continue;
                    }
                    if (!$backup) {
                        DB::table(self::BACKUP)->insert([
                            'movie_id' => $movie->id, 'genres' => $movie->genres, 'backed_up_at' => now(),
                        ]);
                    }

                    $original = $backup ? $backup->genres : $movie->genres;
                    $normalized = json_encode(Movie::canonicalGenres($original), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    // Compare bytes under the row lock. An editor's later change wins in either direction.
                    $expected = $restore ? $normalized : $original;
                    $replacement = $restore ? $original : $normalized;
                    if ($movie->genres === $expected && $expected !== $replacement) {
                        DB::table('movies')->where('id', $movie->id)->update(['genres' => $replacement]);
                    }
                }
            });
        });
    }
};
