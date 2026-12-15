<?php

namespace App\Models;

use App\Models\Concerns\IsTitle;
use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    use IsTitle;

    /** Column used by the year filter and the "newest" sorting. */
    public const YEAR_COLUMN = 'release_year';

    protected $table = 'movies';

    protected $fillable = [
        'title',
        'director_id',
        'release_year',
        'description',
        'poster',
    ];

    public function director()
    {
        return $this->belongsTo(Director::class);
    }

    public function genres()
    {
        return $this->belongsToMany(Genre::class, 'movie_genres')->withTimestamps();
    }

    /** Same name as on Series, so cards and pages can treat both alike. */
    public function yearsLabel(): string
    {
        return (string) $this->release_year;
    }
}
