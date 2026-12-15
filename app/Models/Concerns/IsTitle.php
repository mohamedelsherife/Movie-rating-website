<?php

namespace App\Models\Concerns;

use App\Models\Comment;
use App\Models\Favorite;
use App\Models\Rating;
use App\Models\User;

/**
 * Everything movies and TV series share on the user side.
 * The table name ("movies" / "series") is also the {type} in URLs
 * and the poster folder in storage.
 */
trait IsTitle
{
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    /** Genres, average rating and number of ratings: what a title card shows. */
    public function scopeForCards($query)
    {
        return $query->with('genres')
            ->withAvg('ratings', 'score')
            ->withCount('ratings');
    }

    /** Use after forCards(). Titles without ratings come last. */
    public function scopeHighestRated($query)
    {
        return $query->orderByDesc('ratings_avg_score')
            ->orderByDesc('ratings_count')
            ->orderBy('title');
    }

    /** Average score with one decimal ("8.4"), or null when nobody has rated it yet. */
    public function averageRating(): ?string
    {
        return $this->ratings_avg_score === null
            ? null
            : number_format((float) $this->ratings_avg_score, 1);
    }

    public function isFavoriteOf(?User $user): bool
    {
        return $user !== null && $this->favorites()->where('user_id', $user->id)->exists();
    }

    public function typeLabel(): string
    {
        return $this->getTable() === 'movies' ? 'Movie' : 'TV series';
    }

    public function url(): string
    {
        return route('titles.show', $this->routeParams());
    }

    /** Parameters for the routes that contain {type}/{title}. */
    public function routeParams(): array
    {
        return ['type' => $this->getTable(), 'title' => $this->id];
    }

    public function posterUrl(): ?string
    {
        return $this->poster ? asset('storage/' . $this->getTable() . '/' . $this->poster) : null;
    }
}
