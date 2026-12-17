<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One continuous stretch of a visitor on one frontend (classic or gpc).
        Schema::create('frontend_stints', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('frontend', 8);
            $table->boolean('is_mobile')->default(false);
            $table->timestamp('started_at');
            $table->timestamp('last_seen_at');
            $table->unsignedInteger('active_seconds')->default(0);
            $table->unsignedInteger('page_views')->default(0);
            $table->string('ended_by', 8)->nullable(); // switch or idle
            $table->index(['visitor_id', 'id']);
            $table->index('started_at');
        });

        // Every click on the crown.
        Schema::create('frontend_switches', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from', 8);
            $table->string('to', 8);
            $table->string('page')->nullable(); // route name (or path) the crown was clicked on
            $table->unsignedInteger('seconds_on_from')->nullable(); // active time of the stint being left
            $table->timestamp('created_at')->index();
        });

        // Actions worth comparing between frontends (reviews, status changes).
        Schema::create('frontend_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('frontend', 8);
            $table->string('type', 32);
            $table->timestamp('created_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('frontend_events');
        Schema::dropIfExists('frontend_switches');
        Schema::dropIfExists('frontend_stints');
    }
};
