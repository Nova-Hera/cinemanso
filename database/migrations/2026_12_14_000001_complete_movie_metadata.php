<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some installations already have these columns. The original
        // add_streamings migration was empty and new databases only had genre.
        foreach (['genres', 'streamings'] as $column) {
            if (!Schema::hasColumn('movies', $column)) {
                Schema::table('movies', fn (Blueprint $table) => $table->json($column)->nullable());
            }
        }

        if (Schema::hasColumn('movies', 'genre')) {
            DB::table('movies')->whereNull('genres')->whereNotNull('genre')
                ->select('id', 'genre')->chunkById(200, function ($movies) {
                    foreach ($movies as $movie) {
                        if (trim($movie->genre) !== '') {
                            DB::table('movies')->where('id', $movie->id)->whereNull('genres')
                                ->update(['genres' => json_encode([trim($movie->genre)], JSON_THROW_ON_ERROR)]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // Forward-compatible, nullable columns can predate this migration.
        // Removing either on rollback would erase existing user data.
    }
};
