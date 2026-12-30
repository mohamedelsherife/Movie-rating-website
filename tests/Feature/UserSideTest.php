<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Comment;
use App\Models\Director;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Rating;
use App\Models\Series;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserSideTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Movie $movie;
    private Series $series;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Sara Ali', 'email' => 'sara@example.com']);

        // The movie and the series share id 1 on purpose: they must never be mixed up.
        $this->movie = $this->makeMovie('Inception', 2010, 'Sci-Fi');
        $this->series = Series::create([
            'title' => 'Severance', 'director_id' => Director::findOrCreateByName('Ben Stiller')->id,
            'start_year' => 2022, 'seasons' => 2, 'episodes' => 19,
        ]);
        $this->series->genres()->sync([Genre::findOrCreateByName('Drama')->id]);
    }

    private function makeMovie(string $title, int $year, string $genre): Movie
    {
        $movie = Movie::create([
            'title' => $title, 'release_year' => $year,
            'director_id' => Director::findOrCreateByName('Christopher Nolan')->id,
        ]);
        $movie->genres()->sync([Genre::findOrCreateByName($genre)->id]);

        return $movie;
    }

    private function rate(Movie|Series $title, int $score, ?User $user = null): void
    {
        $title->ratings()->create(['user_id' => ($user ?? User::factory()->create())->id, 'score' => $score]);
    }

    public function test_movies_and_series_pages_show_the_director_on_the_cards(): void
    {
        foreach (['movies' => 'Christopher Nolan', 'series' => 'Ben Stiller'] as $type => $director) {
            $directorLine = '<p class="movie-director"><i class="fa-solid fa-video" aria-hidden="true"></i> ' . $director . '</p>';

            $response = $this->get(route('titles.index', $type))->assertOk()
                ->assertSeeInOrder(['class="movie-title"', $directorLine, 'class="genre-list"', 'class="score'], false);
            $this->assertTrue($response->viewData('titles')->first()->relationLoaded('director'));
        }

        // The home page shows it too, in every section.
        $this->rate($this->movie, 9);
        $this->rate($this->series, 8);
        $home = $this->get(route('home'))->assertOk();
        foreach (['Christopher Nolan', 'Ben Stiller'] as $director) {
            $this->assertSame(2, substr_count($home->getContent(), 'aria-hidden="true"></i> ' . $director . '</p>'));
        }
        foreach (['topMovies', 'topSeries', 'recent'] as $section) {
            $this->assertTrue($home->viewData($section)->every->relationLoaded('director'));
        }
    }

    // ---------- Authentication ----------

    public function test_visitor_can_register_and_lands_on_the_homepage(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('name="password_confirmation"', false);

        $this->post(route('register.submit'), [
            'name' => 'New User', 'email' => 'new@example.com',
            'password' => 'secret-123', 'password_confirmation' => 'secret-123',
        ])->assertRedirect(route('home'));

        $user = User::firstWhere('email', 'new@example.com');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertGuest('admin');
        $this->assertTrue(Hash::check('secret-123', $user->password));
    }

    public function test_registration_is_validated(): void
    {
        $this->post(route('register.submit'), [])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post(route('register.submit'), [
            'name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'short', 'password_confirmation' => 'other',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertSame(1, User::count());
        $this->assertGuest('web');
    }

    public function test_user_can_log_in_with_remember_me_and_log_out(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('name="remember"', false);

        $this->post(route('login.submit'), ['email' => 'sara@example.com', 'password' => 'password', 'remember' => '1'])
            ->assertRedirect(route('home'))
            ->assertCookie(auth('web')->getRecallerName());
        $this->assertAuthenticatedAs($this->user, 'web');

        // Already logged in: the login page leads home.
        $this->get(route('login'))->assertRedirect(route('home'));

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest('web');
    }

    public function test_wrong_password_is_rejected_and_attempts_are_limited(): void
    {
        $attempt = fn () => $this->from(route('login'))
            ->post(route('login.submit'), ['email' => 'sara@example.com', 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        for ($i = 0; $i < 5; $i++) {
            $attempt();
        }

        $attempt();
        $this->assertStringContainsString('Too many attempts', session('errors')->first('login'));
        $this->assertGuest('web');
    }

    public function test_login_returns_to_the_page_that_was_requested(): void
    {
        $this->get(route('favorites.index'))->assertRedirect(route('login'));

        $this->post(route('login.submit'), ['email' => 'sara@example.com', 'password' => 'password'])
            ->assertRedirect(route('favorites.index'));
    }

    public function test_login_opened_from_a_details_page_returns_there(): void
    {
        $this->from($this->movie->url())->get(route('login'))->assertOk();

        $this->post(route('login.submit'), ['email' => 'sara@example.com', 'password' => 'password'])
            ->assertRedirect($this->movie->url());
    }

    public function test_protected_features_require_login(): void
    {
        foreach ([
            ['get', route('favorites.index')],
            ['get', route('profile.show')],
            ['get', route('profile.edit')],
            ['put', route('profile.update')],
            ['put', route('profile.password')],
            ['put', route('ratings.update', $this->movie->routeParams())],
            ['post', route('comments.store', $this->movie->routeParams())],
            ['post', route('favorites.store', $this->series->routeParams())],
            ['delete', route('favorites.destroy', $this->series->routeParams())],
            ['put', route('comments.update', 1)],
            ['delete', route('comments.destroy', 1)],
        ] as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }
    }

    public function test_users_cannot_reach_the_admin_panel_and_admins_are_not_users(): void
    {
        $this->actingAs($this->user, 'web');
        foreach ([route('admin.dashboard'), route('admin.movies.index'), route('admin.series.create')] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
        $this->delete(route('admin.movies.destroy', $this->movie->id))->assertRedirect(route('admin.login'));
        $this->assertModelExists($this->movie);

        // The admin page asked for above must not become the page after a user login.
        $this->post(route('logout'));
        $this->get(route('admin.dashboard'));
        $this->post(route('login.submit'), ['email' => 'sara@example.com', 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->post(route('logout'));

        $this->actingAs(Admin::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret']), 'admin');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->app['auth']->shouldUse('web'); // a real request starts with the default guard
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    // ---------- Pages ----------

    public function test_navigation_depends_on_login(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee(route('login'))->assertSee(route('register'))
            ->assertDontSee(route('favorites.index'))->assertDontSee(route('logout'));

        $this->actingAs($this->user)->get(route('home'))->assertOk()
            ->assertSee(route('favorites.index'))->assertSee(route('profile.show'))->assertSee(route('logout'))
            ->assertDontSee(route('register'));
    }

    public function test_profile_is_in_the_account_menu_and_not_in_the_main_links(): void
    {
        $html = $this->actingAs($this->user)->get(route('home'))->assertOk()->getContent();

        $links = Str::betweenFirst($html, '<ul class="nav-links">', '</ul>');
        $this->assertStringContainsString('Favorites', $links);
        $this->assertStringNotContainsString('My Profile', $links);

        $menu = Str::betweenFirst($html, 'data-account-menu', '</details>');
        foreach (['Sara Ali', route('profile.show'), route('profile.edit'), route('logout'), 'method="POST"', 'name="_token"'] as $part) {
            $this->assertStringContainsString($part, $menu);
        }

        $this->get(route('logout'))->assertStatus(405); // POST only
        auth('web')->logout();
        $this->get(route('home'))->assertDontSee('data-account-menu', false);
    }

    public function test_homepage_works_without_any_titles(): void
    {
        Movie::query()->delete();
        Series::query()->delete();

        $this->get(route('home'))->assertOk()->assertDontSee('Recently added');
    }

    public function test_homepage_orders_by_average_and_features_the_best_title(): void
    {
        $second = $this->makeMovie('Oppenheimer', 2023, 'Drama');
        $this->makeMovie('Unrated Movie', 2024, 'Drama');
        $this->rate($this->movie, 6);
        $this->rate($second, 9);
        $this->rate($second, 8);
        $this->rate($this->series, 8);

        $this->get(route('home'))->assertOk()
            ->assertViewHas('topMovies', fn ($movies) => $movies->pluck('title')->all() === ['Oppenheimer', 'Inception'])
            ->assertViewHas('topSeries', fn ($series) => $series->pluck('title')->all() === ['Severance'])
            ->assertViewHas('featured', fn ($title) => $title->is($second))
            ->assertViewHas('recent', fn ($recent) => $recent->count() === 4)
            ->assertSee('8.5');
    }

    public function test_movies_can_be_searched_filtered_and_sorted(): void
    {
        $drama = $this->makeMovie('Oppenheimer', 2023, 'Drama');
        $this->rate($this->movie, 9);

        $titles = fn (array $query) => $this->get(route('titles.index', ['type' => 'movies'] + $query))
            ->assertOk()->viewData('titles')->pluck('title')->all();

        $this->assertSame(['Oppenheimer', 'Inception'], $titles([])); // newest first
        $this->assertSame(['Inception', 'Oppenheimer'], $titles(['sort' => 'rating']));
        $this->assertSame(['Inception'], $titles(['search' => 'cept']));
        $this->assertSame(['Inception'], $titles(['year' => 2010]));
        $this->assertSame(['Oppenheimer'], $titles(['genre_id' => $drama->genres->first()->id]));
        $this->assertSame([], $titles(['search' => 'cept', 'year' => 2023]));
        // Unusable values are ignored.
        $this->assertCount(2, $titles(['search' => ['x'], 'year' => 'abc', 'genre_id' => ['1'], 'sort' => 'nope']));
    }

    /** Titles on the movies page for this query, in order. */
    private function movieTitles(array $query): array
    {
        return $this->get(route('titles.index', ['type' => 'movies'] + $query))
            ->assertOk()->viewData('titles')->pluck('title')->all();
    }

    public function test_movies_can_be_filtered_by_director(): void
    {
        $director = Director::findOrCreateByName('Greta Gerwig');
        $this->makeMovie('Barbie', 2023, 'Comedy')->update(['director_id' => $director->id]);

        $this->assertSame(['Barbie'], $this->movieTitles(['director_id' => $director->id]));
        $this->assertSame([], $this->movieTitles(['director_id' => 9999]));
        $this->assertCount(2, $this->movieTitles(['director_id' => ['x']]));

        // Only directors with movies are offered: Ben Stiller has a series only.
        $this->get(route('titles.index', 'movies'))->assertViewHas('directors',
            fn ($directors) => $directors->pluck('name')->all() === ['Christopher Nolan', 'Greta Gerwig']);
    }

    public function test_movies_can_be_filtered_and_sorted_by_rating(): void
    {
        // Inception stays without ratings. The series shares its id and must not count.
        $this->rate($this->series, 9);
        foreach (['Low' => [5], 'Medium' => [6], 'Almost' => [8, 8, 7], 'High' => [8], 'Top' => [10, 9]] as $title => $scores) {
            $movie = $this->makeMovie($title, 2000, 'Drama');
            foreach ($scores as $score) {
                $this->rate($movie, $score);
            }
        }
        // Average 7.95+ is shown as 8.0, so it belongs to "High".
        $rounded = $this->makeMovie('Rounded', 2001, 'Drama');
        foreach ([...array_fill(0, 24, 8), 7] as $score) {
            $this->rate($rounded, $score);
        }

        $this->assertSame(['Top', 'High', 'Rounded', 'Almost', 'Medium', 'Low'], $this->movieTitles(['rating' => 'highest']));
        $this->assertSame(['Low', 'Medium', 'Almost', 'Rounded', 'High', 'Top'], $this->movieTitles(['rating' => 'lowest']));
        $this->assertSame(['Top', 'High', 'Rounded'], $this->movieTitles(['rating' => 'high', 'sort' => 'rating']));
        $this->assertSame(['Rounded', 'Top', 'High'], $this->movieTitles(['rating' => 'high']));
        $this->assertSame(['Almost', 'Medium'], $this->movieTitles(['rating' => 'medium']));
        $this->assertSame(['Low'], $this->movieTitles(['rating' => 'low']));
        // The rating order wins over another sorting; unusable values are ignored.
        $this->assertSame('Low', $this->movieTitles(['rating' => 'lowest', 'sort' => 'rating'])[0]);
        $this->assertCount(7, $this->movieTitles(['rating' => 'nope']));
        $this->assertCount(7, $this->movieTitles(['rating' => ['high']]));
    }

    public function test_movie_filters_work_together_and_can_be_cleared(): void
    {
        $other = Director::findOrCreateByName('Greta Gerwig');
        $match = $this->makeMovie('Match', 2020, 'Drama');
        $this->rate($match, 9);
        // Each of these differs from the match in exactly one filter.
        $this->rate($this->makeMovie('Wrong year', 2021, 'Drama'), 9);
        $this->rate($this->makeMovie('Wrong genre', 2020, 'Comedy'), 9);
        $this->rate($this->makeMovie('Wrong rating', 2020, 'Drama'), 3);
        $wrongDirector = $this->makeMovie('Wrong director', 2020, 'Drama');
        $wrongDirector->update(['director_id' => $other->id]);
        $this->rate($wrongDirector, 9);

        $query = [
            'genre_id' => $match->genres->first()->id, 'year' => 2020,
            'director_id' => $match->director_id, 'rating' => 'high',
        ];
        $this->assertSame(['Match'], $this->movieTitles($query));

        $this->get(route('titles.index', ['type' => 'movies', 'sort' => 'rating'] + $query))
            ->assertSee('<a href="' . route('titles.index', 'movies') . '" class="clear-link">', false)
            ->assertSee('Clear filters');
        $this->assertCount(6, $this->movieTitles([]));
        $this->get(route('titles.index', 'movies'))->assertDontSee('Clear filters');
    }

    public function test_pagination_keeps_the_movie_filters(): void
    {
        for ($i = 1; $i <= 23; $i++) {
            $this->rate($this->makeMovie("Movie {$i}", 2020, 'Drama'), $i % 3 + 8);
        }
        $query = ['director_id' => $this->movie->director_id, 'year' => 2020, 'rating' => 'highest'];

        $first = $this->get(route('titles.index', ['type' => 'movies'] + $query))->assertOk()->viewData('titles');
        parse_str(parse_url($first->nextPageUrl(), PHP_URL_QUERY), $next);
        $this->assertEquals($query + ['page' => 2], $next);
        $this->assertSame(23, $first->total());

        $second = $this->movieTitles($next);
        $this->assertCount(3, $second);
        $this->assertCount(23, array_unique([...$first->pluck('title'), ...$second]));
    }

    /** Titles on the series page for this query, in order. */
    private function seriesTitles(array $query): array
    {
        return $this->get(route('titles.index', ['type' => 'series'] + $query))
            ->assertOk()->viewData('titles')->pluck('title')->all();
    }

    private function makeSeries(string $title, int $year, string $genre, string $director, ?int $score = null): Series
    {
        $series = Series::create([
            'title' => $title, 'start_year' => $year, 'seasons' => 1,
            'director_id' => Director::findOrCreateByName($director)->id,
        ]);
        $series->genres()->sync([Genre::findOrCreateByName($genre)->id]);
        if ($score) {
            $this->rate($series, $score);
        }

        return $series;
    }

    public function test_series_can_be_filtered_by_director(): void
    {
        $dark = $this->makeSeries('Dark', 2017, 'Sci-Fi', 'Baran bo Odar');

        $this->assertSame(['Dark'], $this->seriesTitles(['director_id' => $dark->director_id]));
        $this->assertSame([], $this->seriesTitles(['director_id' => $this->movie->director_id]));
        // Only directors with series are offered: Christopher Nolan has a movie only.
        $this->get(route('titles.index', 'series'))->assertViewHas('directors',
            fn ($directors) => $directors->pluck('name')->all() === ['Baran bo Odar', 'Ben Stiller']);
    }

    public function test_series_can_be_filtered_and_sorted_by_rating(): void
    {
        // Severance stays without ratings. The movie shares its id and must not count.
        $this->rate($this->movie, 9);
        foreach (['Low' => 5, 'Medium' => 7, 'High' => 8, 'Top' => 10] as $title => $score) {
            $this->makeSeries($title, 2000, 'Drama', 'Someone', $score);
        }

        $this->assertSame(['Top', 'High', 'Medium', 'Low'], $this->seriesTitles(['rating' => 'highest']));
        $this->assertSame(['Low', 'Medium', 'High', 'Top'], $this->seriesTitles(['rating' => 'lowest']));
        $this->assertSame(['Top', 'High'], $this->seriesTitles(['rating' => 'high']));
        $this->assertSame(['Medium'], $this->seriesTitles(['rating' => 'medium']));
        $this->assertSame(['Low'], $this->seriesTitles(['rating' => 'low']));
        $this->assertCount(5, $this->seriesTitles([]));
    }

    public function test_series_filters_work_together_and_can_be_cleared(): void
    {
        $match = $this->makeSeries('Match', 2020, 'Drama', 'Someone', 9);
        // Each of these differs from the match in exactly one filter.
        $this->makeSeries('Wrong year', 2021, 'Drama', 'Someone', 9);
        $this->makeSeries('Wrong genre', 2020, 'Comedy', 'Someone', 9);
        $this->makeSeries('Wrong director', 2020, 'Drama', 'Another', 9);
        $this->makeSeries('Wrong rating', 2020, 'Drama', 'Someone', 3);

        $query = [
            'genre_id' => $match->genres->first()->id, 'year' => 2020,
            'director_id' => $match->director_id, 'rating' => 'high',
        ];
        $this->assertSame(['Match'], $this->seriesTitles($query));
        $this->get(route('titles.index', ['type' => 'series'] + $query))
            ->assertSee('<a href="' . route('titles.index', 'series') . '" class="clear-link">', false);
    }

    public function test_pagination_keeps_the_series_filters(): void
    {
        for ($i = 1; $i <= 23; $i++) {
            $series = $this->makeSeries("Series {$i}", 2020, 'Drama', 'Someone', $i % 3 + 8);
        }
        $query = [
            'genre_id' => $series->genres->first()->id, 'year' => 2020,
            'director_id' => $series->director_id, 'rating' => 'lowest',
        ];

        $first = $this->get(route('titles.index', ['type' => 'series'] + $query))->assertOk()->viewData('titles');
        parse_str(parse_url($first->nextPageUrl(), PHP_URL_QUERY), $next);
        $this->assertEquals($query + ['page' => 2], $next);
        $this->assertCount(23, array_unique([...$first->pluck('title'), ...$this->seriesTitles($next)]));
    }

    public function test_series_page_lists_only_series(): void
    {
        $this->get(route('titles.index', 'series'))->assertOk()
            ->assertSee('Severance')->assertDontSee('Inception');
        $this->get(route('titles.index', ['type' => 'series', 'year' => 2022]))->assertSee('Severance');
        $this->get(route('titles.index', ['type' => 'series', 'year' => 1999]))->assertDontSee('Severance');
    }

    public function test_details_pages_show_the_right_title(): void
    {
        $this->assertSame($this->movie->id, $this->series->id);

        $this->get($this->movie->url())->assertOk()
            ->assertSee('Inception')->assertSee('Christopher Nolan')->assertSee('2010')->assertSee('Sci-Fi')
            ->assertSee('Log in to rate');
        $this->get($this->series->url())->assertOk()
            ->assertSee('Severance')->assertSee('Ben Stiller')->assertSee('2022 – Present');

        $this->get('/movies/999')->assertNotFound();
        $this->get('/movies/abc')->assertNotFound();
        $this->get('/books/1')->assertNotFound();
    }

    // ---------- Ratings ----------

    public function test_user_has_one_rating_per_title_and_can_change_it(): void
    {
        $this->rate($this->movie, 10);
        $this->actingAs($this->user);
        $url = route('ratings.update', $this->movie->routeParams());

        $this->put($url, ['score' => 5])->assertRedirect($this->movie->url());
        $this->get($this->movie->url())->assertSee('7.5')->assertSee('2 ratings')->assertSee('Your rating: 5/10');

        $this->put($url, ['score' => 8]);
        $this->assertSame(2, $this->movie->ratings()->count());
        $this->get($this->movie->url())->assertSee('9.0')->assertSee('Your rating: 8/10');

        // The series with the same id is not affected.
        $this->assertSame(0, $this->series->ratings()->count());
    }

    public function test_score_must_be_a_whole_number_from_1_to_10(): void
    {
        $this->actingAs($this->user);

        foreach ([0, 11, -1, 7.5, 'ten', null] as $score) {
            $this->put(route('ratings.update', $this->series->routeParams()), ['score' => $score])
                ->assertSessionHasErrors('score');
        }
        $this->assertSame(0, Rating::count());
    }

    public function test_database_rejects_duplicate_ratings(): void
    {
        $this->rate($this->series, 5, $this->user);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->rate($this->series, 6, $this->user);
    }

    // ---------- Comments ----------

    public function test_user_can_write_edit_and_delete_a_comment(): void
    {
        $this->actingAs($this->user);

        $this->post(route('comments.store', $this->movie->routeParams()), ['body' => 'Great <b>movie</b>'])
            ->assertRedirect($this->movie->url() . '#comments');
        $comment = Comment::sole();
        $this->get($this->movie->url())
            ->assertSee('Sara Ali')->assertSee('Great <b>movie</b>') // escaped
            ->assertSee(now()->format('M j, Y'))->assertSee(route('comments.update', $comment));

        $this->from($this->movie->url())
            ->put(route('comments.update', $comment), ['edit_body' => 'Even better'])
            ->assertRedirect($this->movie->url() . '#comments');
        $this->assertSame('Even better', $comment->fresh()->body);

        $this->delete(route('comments.destroy', $comment));
        $this->assertModelMissing($comment);
    }

    public function test_comment_cannot_be_empty_or_too_long(): void
    {
        $this->actingAs($this->user);
        $comment = $this->movie->comments()->create(['user_id' => $this->user->id, 'body' => 'Original']);

        foreach (['', '   ', str_repeat('a', 2001)] as $body) {
            $this->post(route('comments.store', $this->movie->routeParams()), ['body' => $body])->assertSessionHasErrors('body');
            $this->put(route('comments.update', $comment), ['edit_body' => $body])->assertSessionHasErrors('edit_body');
        }
        $this->assertSame('Original', Comment::sole()->body);
    }

    public function test_user_cannot_touch_the_comments_of_others(): void
    {
        $comment = $this->movie->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'Not yours']);
        $this->actingAs($this->user);

        $this->get($this->movie->url())->assertSee('Not yours')->assertDontSee(route('comments.update', $comment));
        $this->put(route('comments.update', $comment), ['edit_body' => 'Hacked'])->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->assertSame('Not yours', $comment->fresh()->body);
    }

    public function test_comment_is_edited_in_place_with_json(): void
    {
        $this->actingAs($this->user);
        $own = $this->movie->comments()->create(['user_id' => $this->user->id, 'body' => 'Original']);
        $other = $this->movie->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'Not yours']);

        $this->putJson(route('comments.update', $own), ['edit_body' => 'Changed'])
            ->assertOk()->assertExactJson(['body' => 'Changed', 'edited' => true]);
        $this->putJson(route('comments.update', $own), ['edit_body' => ''])->assertJsonValidationErrors('edit_body');
        $this->putJson(route('comments.update', $other), ['edit_body' => 'Hacked'])->assertForbidden();

        $this->assertSame(['Changed', 'Not yours'], [$own->fresh()->body, $other->fresh()->body]);
    }

    public function test_comment_menu_is_only_on_own_comments_and_scores_are_shown(): void
    {
        $other = User::factory()->create();
        $this->rate($this->movie, 4, $other);
        $this->rate($this->series, 2, $this->user); // another title: must not show up here
        $this->movie->comments()->create(['user_id' => $other->id, 'body' => 'From someone else']);
        $this->movie->comments()->create(['user_id' => $this->user->id, 'body' => 'From me']);

        $html = $this->actingAs($this->user)->get($this->movie->url())->assertOk()
            ->assertViewHas('scores', fn ($scores) => $scores->all() === [$other->id => 4])->getContent();
        $this->assertSame(2, substr_count($html, 'data-comment>'));
        $this->assertSame(1, substr_count($html, 'data-comment-edit>'));

        auth('web')->logout();
        $this->get($this->movie->url())->assertSee('From me')->assertDontSee('data-comment-edit>', false);
    }

    // ---------- Favorites ----------

    public function test_favorites_are_unique_private_and_removable(): void
    {
        $this->series->favorites()->create(['user_id' => User::factory()->create()->id]); // someone else's
        $this->actingAs($this->user);
        $url = route('favorites.store', $this->movie->routeParams());

        $this->get($this->movie->url())->assertSee('Add to Favorites');
        $this->post($url);
        $this->post($url);
        $this->assertSame(1, $this->user->favorites()->count());

        $this->get($this->movie->url())->assertSee('In your favorites');
        $this->get(route('favorites.index'))->assertOk()->assertSee('Inception')->assertDontSee('Severance');

        // Removing only ever removes the user's own favorite.
        $this->delete(route('favorites.destroy', $this->movie->routeParams()));
        $this->delete(route('favorites.destroy', $this->series->routeParams()));
        $this->assertSame(0, $this->user->favorites()->count());
        $this->assertSame(1, Favorite::count());
    }

    public function test_deleting_a_title_in_the_admin_panel_removes_its_activity(): void
    {
        $this->rate($this->movie, 7, $this->user);
        $this->movie->comments()->create(['user_id' => $this->user->id, 'body' => 'Nice']);
        $this->movie->favorites()->create(['user_id' => $this->user->id]);
        $this->rate($this->series, 7, $this->user);

        $this->actingAs(Admin::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret']), 'admin');
        $this->delete(route('admin.movies.destroy', $this->movie->id))->assertRedirect(route('admin.movies.index'));

        $this->assertSame([1, 0, 0], [Rating::count(), Comment::count(), Favorite::count()]);
        $this->actingAs($this->user, 'web')->get(route('profile.show'))->assertOk()->assertSee('Severance');
    }

    // ---------- Profile ----------

    public function test_profile_shows_own_ratings_and_reviews(): void
    {
        $this->rate($this->movie, 7, $this->user);
        $this->series->comments()->create(['user_id' => $this->user->id, 'body' => 'My own review']);
        $this->series->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'Foreign review']);

        $this->actingAs($this->user)->get(route('profile.show'))->assertOk()
            ->assertSee('Sara Ali')->assertSee('sara@example.com')
            ->assertSee('Inception')->assertSee('My own review')->assertDontSee('Foreign review');
    }

    public function test_user_can_update_the_profile(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->actingAs($this->user)->get(route('profile.edit'))->assertOk();

        $this->put(route('profile.update'), ['name' => '', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors(['name', 'email']);

        // Keeping the same email is fine; extra fields are ignored.
        $this->put(route('profile.update'), ['name' => 'Sara M.', 'email' => 'sara@example.com', 'password' => 'injected'])
            ->assertRedirect(route('profile.show'));
        $this->assertSame('Sara M.', $this->user->fresh()->name);
        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
    }

    public function test_user_can_upload_change_and_remove_a_profile_picture(): void
    {
        Storage::fake('public');
        $other = User::factory()->create();
        $this->movie->comments()->create(['user_id' => $this->user->id, 'body' => 'Nice']);
        $this->actingAs($this->user);

        $this->get(route('profile.show'))->assertSee('Upload picture')->assertDontSee('storage/avatars');

        $this->put(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg')])
            ->assertRedirect(route('profile.show'));
        $first = $this->user->fresh()->avatar;
        Storage::disk('public')->assertExists('avatars/' . $first);
        $this->get(route('profile.show'))->assertSee($this->user->fresh()->avatarUrl())->assertSee('Change picture');

        // Visitors see it next to the comment.
        auth('web')->logout();
        $this->get($this->movie->url())->assertSee('storage/avatars/' . $first);
        $this->actingAs($this->user->fresh());

        $this->put(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('new.png')]);
        $second = $this->user->fresh()->avatar;
        Storage::disk('public')->assertMissing('avatars/' . $first);
        Storage::disk('public')->assertExists('avatars/' . $second);

        $this->delete(route('profile.avatar.destroy'))->assertRedirect(route('profile.show'));
        $this->assertNull($this->user->fresh()->avatar);
        $this->assertNull($other->fresh()->avatar);
        $this->assertSame([], Storage::disk('public')->files('avatars'));
    }

    public function test_profile_picture_is_validated_and_needs_login(): void
    {
        Storage::fake('public');
        $this->put(route('profile.avatar'))->assertRedirect(route('login'));
        $this->delete(route('profile.avatar.destroy'))->assertRedirect(route('login'));

        $this->actingAs($this->user);
        foreach ([
            null,
            'not-a-file',
            UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            new UploadedFile(__FILE__, 'fake.jpg', 'image/jpeg', null, true), // PHP code named .jpg (a fake file would not check the content)
            UploadedFile::fake()->image('animation.gif'),
            UploadedFile::fake()->image('huge.jpg')->size(2049),
        ] as $file) {
            $this->put(route('profile.avatar'), ['avatar' => $file])->assertSessionHasErrors('avatar');
        }

        // The profile form cannot set it either.
        $this->put(route('profile.update'), ['name' => 'Sara', 'email' => 'sara@example.com', 'avatar' => '../x.jpg']);
        $this->assertNull($this->user->fresh()->avatar);
        $this->assertSame([], Storage::disk('public')->files('avatars'));
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $this->actingAs($this->user);
        $new = ['password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'];

        $this->put(route('profile.password'), ['current_password' => 'wrong'] + $new)
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));

        $this->put(route('profile.password'), ['current_password' => 'password'] + $new)
            ->assertRedirect(route('profile.show'));
        $this->assertTrue(Hash::check('brand-new-1', $this->user->fresh()->password));
        $this->assertAuthenticatedAs($this->user, 'web');
    }
}
