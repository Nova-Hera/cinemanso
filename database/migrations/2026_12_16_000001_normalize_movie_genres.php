<?php

use App\Models\Movie;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Genres were stored in mixed JSON encodings ("Ação" vs "Ação",
 * "Terror \/ Horror" vs "Terror / Horror"), some double-encoded or as legacy
 * free text. MariaDB compares JSON strings byte by byte, so those movies were
 * missing from genre filters and rankings ("1º de 0").
 *
 * Every original value is copied to movies_genres_backup first; down() restores it.
 */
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

        $now = now();
        DB::table('movies')->select('id', 'genres')->orderBy('id')->chunk(200, function ($movies) use ($now) {
            foreach ($movies as $movie) {
                // Keep the first backup if the migration is ever re-run.
                DB::table(self::BACKUP)->insertOrIgnore([
                    'movie_id' => $movie->id, 'genres' => $movie->genres, 'backed_up_at' => $now,
                ]);

                $genres = json_encode(Movie::canonicalGenres($movie->genres), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                if ($genres !== $movie->genres) {
                    DB::table('movies')->where('id', $movie->id)->update(['genres' => $genres]);
                }
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable(self::BACKUP)) {
            return;
        }

        DB::table(self::BACKUP)->orderBy('movie_id')->each(function ($row) {
            DB::table('movies')->where('id', $row->movie_id)->update(['genres' => $row->genres]);
        });
    }
};
