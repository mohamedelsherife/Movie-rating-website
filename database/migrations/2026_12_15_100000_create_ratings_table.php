<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Each row belongs to one movie OR one series: the other column stays null.
     * Deleting the user, movie or series removes the row automatically.
     */
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')
                  ->cascadeOnDelete();
            $table->foreignId('movie_id')->nullable()->constrained('movies')
                  ->cascadeOnDelete();
            $table->foreignId('series_id')->nullable()->constrained('series')
                  ->cascadeOnDelete();
            $table->unsignedTinyInteger('score'); // 1 to 10
            $table->timestamps();
            $table->unique(['user_id', 'movie_id']);
            $table->unique(['user_id', 'series_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
