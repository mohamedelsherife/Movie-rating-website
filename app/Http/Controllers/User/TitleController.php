<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Director;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\Request;

/** Browsing and details pages, shared by movies and TV series. */
class TitleController extends Controller
{
    private const SORTS = ['newest' => 'Newest', 'rating' => 'Highest rated'];

    /**
     * Rating filter. "min" and "below" limit the average score;
     * the options without them list every rated title, ordered by average.
     */
    private const RATINGS = [
        'highest' => ['name' => 'Highest Rated'],
        'high'    => ['name' => 'High Rated (8–10)', 'min' => 8, 'below' => 11],
        'medium'  => ['name' => 'Medium Rated (6–7.9)', 'min' => 6, 'below' => 8],
        'low'     => ['name' => 'Low Rated (below 6)', 'min' => 0, 'below' => 6],
        'lowest'  => ['name' => 'Lowest Rated'],
    ];

    public function index(Request $request, string $type)
    {
        $model = $type === 'movies' ? Movie::class : Series::class;

        // Unusable values in the URL are ignored instead of causing an error.
        $search = is_string($request->search) ? trim($request->search) : '';
        $genreId = is_numeric($request->genre_id) ? (int) $request->genre_id : null;
        $year = is_numeric($request->year) ? (int) $request->year : null;
        $sort = is_string($request->sort) && isset(self::SORTS[$request->sort]) ? $request->sort : 'newest';
        $directorId = is_numeric($request->director_id) ? (int) $request->director_id : null;
        $rating = is_string($request->rating) && isset(self::RATINGS[$request->rating]) ? $request->rating : null;
        $range = isset(self::RATINGS[$rating]['min']) ? self::RATINGS[$rating] : null;

        // "Highest" and "Lowest" bring their own order, which replaces the chosen sorting.
        if ($rating && ! $range) {
            $sort = null;
        }

        $titles = $model::forCards()
            ->with('director') // shown on the cards
            ->when($search !== '', fn ($query) => $query->where('title', 'LIKE', "%{$search}%"))
            ->when($genreId, fn ($query) => $query->whereHas('genres', fn ($q) => $q->whereKey($genreId)))
            ->when($year, fn ($query) => $query->where($model::YEAR_COLUMN, $year))
            ->when($directorId, fn ($query) => $query->where('director_id', $directorId))
            ->when($range, fn ($query) => $query->averageBetween($range['min'], $range['below']))
            ->when($rating === 'highest', fn ($query) => $query->has('ratings')->highestRated())
            ->when($rating === 'lowest', fn ($query) => $query->has('ratings')->lowestRated())
            ->when($sort === 'rating', fn ($query) => $query->highestRated())
            ->when($sort === 'newest', fn ($query) => $query->orderByDesc($model::YEAR_COLUMN))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Only offer genres, directors and years that actually have titles.
        $genres = Genre::has($type)->orderBy('name')->get();
        $directors = Director::has($type)->orderBy('name')->get();
        $ratings = collect(self::RATINGS)->map(fn ($option, $key) => ['id' => $key, 'name' => $option['name']]);
        $years = $model::select($model::YEAR_COLUMN)->distinct()
            ->orderByDesc($model::YEAR_COLUMN)->pluck($model::YEAR_COLUMN);

        return view('user.titles.index', [
            'type' => $type, 'titles' => $titles, 'genres' => $genres, 'years' => $years,
            'search' => $search, 'genreId' => $genreId, 'year' => $year,
            'directors' => $directors, 'directorId' => $directorId,
            'ratings' => $ratings, 'rating' => $rating,
            'sort' => $sort, 'sorts' => self::SORTS,
        ]);
    }

    public function show(Request $request, string $type, Movie|Series $title)
    {
        $title->load(['director', 'genres'])
            ->loadAvg('ratings', 'score')
            ->loadCount('ratings');

        $comments = $title->comments()->with('user')
            ->latest()->orderByDesc('id')
            ->paginate(10)->fragment('comments');

        // Scores given to this title by the people who commented: user id => score.
        $scores = $title->ratings()->whereIn('user_id', $comments->pluck('user_id'))->pluck('score', 'user_id');

        $user = $request->user();
        $myScore = $user ? $title->ratings()->where('user_id', $user->id)->value('score') : null;
        $isFavorite = $title->isFavoriteOf($user);

        return view('user.titles.show', compact('title', 'comments', 'scores', 'myScore', 'isFavorite'));
    }
}
