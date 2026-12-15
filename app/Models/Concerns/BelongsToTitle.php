<?php

namespace App\Models\Concerns;

use App\Models\Movie;
use App\Models\Series;
use App\Models\User;

/** Shared by ratings, comments and favorites: one user, one movie OR one series. */
trait BelongsToTitle
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }

    public function series()
    {
        return $this->belongsTo(Series::class);
    }

    /** The movie or series this row is about. */
    public function title(): Movie|Series
    {
        return $this->movie_id ? $this->movie : $this->series;
    }
}
