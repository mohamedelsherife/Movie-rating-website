<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_demo' => 'boolean',
        ];
    }

    /** Address of the profile picture: the uploaded one, else the Google one, else null (default avatar). */
    public function avatarUrl(): ?string
    {
        $file = $this->avatar ?: $this->google_avatar;

        return $file ? asset('storage/avatars/' . $file) : null;
    }

    /**
     * Users with at least one rating or review, most active first. Adds movie_ratings_count,
     * series_ratings_count, comments_count, activity_count (all three together) and activity_rank.
     * Everything is counted in one query. Equal totals: more reviews first, then the older account.
     */
    public function scopeRanked(Builder $query): Builder
    {
        $ratings = Rating::selectRaw('user_id, COUNT(movie_id) AS movie_ratings, COUNT(series_id) AS series_ratings')->groupBy('user_id');
        $comments = Comment::selectRaw('user_id, COUNT(*) AS comments')->groupBy('user_id');

        $counted = static::query()
            ->leftJoinSub($ratings, 'r', 'r.user_id', '=', 'users.id')
            ->leftJoinSub($comments, 'c', 'c.user_id', '=', 'users.id')
            ->where(fn ($q) => $q->whereNotNull('r.user_id')->orWhereNotNull('c.user_id'))
            ->select('users.*')
            ->selectRaw('COALESCE(r.movie_ratings, 0) AS movie_ratings_count')
            ->selectRaw('COALESCE(r.series_ratings, 0) AS series_ratings_count')
            ->selectRaw('COALESCE(c.comments, 0) AS comments_count');

        $total = 'movie_ratings_count + series_ratings_count + comments_count';
        $numbered = static::query()->fromSub($counted, 'users')
            ->select('users.*')
            ->selectRaw("{$total} AS activity_count")
            ->selectRaw("ROW_NUMBER() OVER (ORDER BY {$total} DESC, comments_count DESC, id) AS activity_rank");

        return $query->fromSub($numbered, 'users')->orderBy('activity_rank');
    }

    /** Two lists for one profile page, so each one has its own page parameter. */
    public function activityPages(): array
    {
        return [
            'ratings' => $this->ratings()->with(['movie', 'series'])
                ->latest('updated_at')->orderByDesc('id')
                ->paginate(8, pageName: 'ratings')->withQueryString()->fragment('ratings'),
            'comments' => $this->comments()->with(['movie', 'series'])
                ->latest()->orderByDesc('id')
                ->paginate(8, pageName: 'reviews')->withQueryString()->fragment('reviews'),
        ];
    }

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
}
