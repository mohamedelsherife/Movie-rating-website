<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Series;

class HomeController extends Controller
{
    /** Cards per section: fills the 6, 3 and 2 column layouts without gaps. */
    private const PER_SECTION = 6;

    public function __invoke()
    {
        $topMovies = $this->topRated(Movie::class);
        $topSeries = $this->topRated(Series::class);

        // concat (not merge): a movie and a series can have the same id.
        $recent = $this->latest(Movie::class)->concat($this->latest(Series::class))
            ->sortByDesc('created_at')
            ->take(self::PER_SECTION);

        // Featured: the best rated title, or the newest one while nothing is rated yet.
        $featured = $topMovies->concat($topSeries)
            ->sortBy([['ratings_avg_score', 'desc'], ['ratings_count', 'desc']])
            ->first()
            ?? $recent->first(fn ($title) => $title->poster)
            ?? $recent->first();

        $featured?->loadMissing('director');

        return view('user.home', compact('topMovies', 'topSeries', 'recent', 'featured'));
    }

    private function topRated(string $model)
    {
        return $model::forCards()->has('ratings')->highestRated()
            ->take(self::PER_SECTION)->get();
    }

    private function latest(string $model)
    {
        return $model::forCards()->latest()->orderByDesc('id')
            ->take(self::PER_SECTION)->get();
    }
}
