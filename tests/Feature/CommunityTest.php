<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Favorite;
use App\Models\Movie;
use App\Models\Rating;
use App\Models\Series;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\DirectorSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\MovieSeeder;
use Database\Seeders\SeriesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed([DirectorSeeder::class, GenreSeeder::class, MovieSeeder::class, SeriesSeeder::class]);
    }

    /** Give a user this many movie ratings, series ratings and comments. */
    private function activity(User $user, int $movies, int $series, int $comments): User
    {
        Movie::take($movies)->get()->each(fn ($title) => $title->ratings()->create(['user_id' => $user->id, 'score' => 7]));
        Series::take($series)->get()->each(fn ($title) => $title->ratings()->create(['user_id' => $user->id, 'score' => 7]));
        for ($i = 0; $i < $comments; $i++) {
            Movie::first()->comments()->create(['user_id' => $user->id, 'body' => "Text {$i}"]);
        }

        return $user;
    }

    public function test_ranking_follows_the_real_activity(): void
    {
        $first = $this->activity(User::factory()->create(['name' => 'Amina']), 4, 2, 3);
        $ratingsOnly = $this->activity(User::factory()->create(['name' => 'Bashir']), 3, 1, 0);
        $reviewsOnly = $this->activity(User::factory()->create(['name' => 'Carmen']), 0, 0, 4);
        User::factory()->create(['name' => 'Silent Dana']);

        $ranked = User::ranked()->get();

        // Equal totals: the one with more reviews comes first. No activity: not listed.
        $this->assertSame([$first->id, $reviewsOnly->id, $ratingsOnly->id], $ranked->pluck('id')->all());
        $this->assertEquals([1, 2, 3], $ranked->pluck('activity_rank')->all());
        $this->assertEquals([4, 2, 3, 9], array_values($ranked[0]->only(['movie_ratings_count', 'series_ratings_count', 'comments_count', 'activity_count'])));

        $this->get(route('community.index'))->assertOk()->assertSeeInOrder(['Amina', 'Carmen', 'Bashir'])->assertDontSee('Silent Dana');

        // New activity through the site moves someone up right away.
        $this->actingAs($ratingsOnly);
        $this->post(route('comments.store', ['movies', Movie::first()->id]), ['body' => 'One more']);
        $this->assertSame($ratingsOnly->id, User::ranked()->get()[1]->id);

        // Changing a score is not a new rating.
        $this->put(route('ratings.update', ['movies', Movie::first()->id]), ['score' => 2]);
        $this->assertEquals(5, User::ranked()->find($ratingsOnly->id)->activity_count);
    }

    public function test_page_works_empty_and_with_few_users(): void
    {
        $this->get(route('community.index'))->assertOk()->assertSee('Nobody here yet.');

        $this->activity(User::factory()->create(['name' => 'Only One']), 1, 0, 0);
        $this->get(route('community.index'))->assertOk()->assertSee('Only One')->assertDontSee('Nobody here yet.');
    }

    public function test_public_profile_shows_activity_but_no_private_data(): void
    {
        $user = $this->activity(User::factory()->create(['name' => 'Amina', 'email' => 'private@example.org']), 1, 0, 1);
        $secret = Movie::orderByDesc('id')->first();
        $secret->favorites()->create(['user_id' => $user->id]);

        $this->get(route('community.show', $user->id))->assertOk()
            ->assertSee('Amina')->assertSee('Ranked #1')->assertSee('Text 0')->assertSee(Movie::first()->title)
            ->assertDontSee('private@example.org')->assertDontSee($secret->title)->assertDontSee('Edit Profile');

        $this->get(route('community.show', User::factory()->create()->id))->assertNotFound();
        $this->get('/community/999999')->assertNotFound();
        $this->get('/community/abc')->assertNotFound();
        $this->get(route('home'))->assertSee(route('community.index'));
    }

    public function test_number_of_queries_does_not_grow_with_the_users(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('community.index'))->assertOk();

            return count(DB::getQueryLog());
        };

        $this->activity(User::factory()->create(), 1, 1, 1);
        $few = $count();
        User::factory(15)->create()->each(fn ($user) => $this->activity($user, 2, 1, 1));

        $this->assertSame($few, $count());
    }

    public function test_demo_seeder_creates_varied_activity(): void
    {
        $this->seed(DemoSeeder::class);

        $users = User::where('is_demo', true)->withCount(['ratings', 'comments', 'favorites',
            'ratings as movies' => fn ($q) => $q->whereNotNull('movie_id'),
            'ratings as series' => fn ($q) => $q->whereNotNull('series_id'),
            'comments as movie_reviews' => fn ($q) => $q->whereNotNull('movie_id'),
            'comments as series_reviews' => fn ($q) => $q->whereNotNull('series_id'),
        ])->get();

        $this->assertCount(30, $users);
        $this->assertCount(30, $users->pluck('name')->unique());
        $this->assertCount(30, $users->pluck('email')->unique());
        $this->assertGreaterThan(5, $users->pluck('ratings_count')->unique()->count());

        foreach ($users as $user) {
            $this->assertStringEndsWith('@example.com', $user->email);
            $this->assertGreaterThan(0, min($user->movies, $user->series, $user->movie_reviews, $user->series_reviews, $user->favorites_count), $user->name);
            $this->assertTrue($user->avatar === null || Storage::disk('public')->exists('avatars/' . $user->avatar));
        }
        $this->assertTrue(Hash::check('password', $users[0]->password));

        $this->assertSame(0, Rating::whereNotBetween('score', [1, 10])->count());
        $this->assertSame(Comment::count(), Comment::distinct()->count('body'));
        $this->assertSame(0, Comment::where('created_at', '>', now())->count());

        // Every reviewer also rated the title they wrote about.
        foreach (Comment::all() as $comment) {
            $this->assertTrue(Rating::where($comment->only(['user_id', 'movie_id', 'series_id']))->exists());
        }

        // The average on the page is the average of the stored scores.
        $movie = Movie::first();
        $expected = number_format($movie->ratings()->pluck('score')->avg(), 1);
        $this->assertSame($expected, Movie::forCards()->find($movie->id)->averageRating());
        $this->get($movie->url())->assertOk()->assertSee($expected)->assertSee('demo-badge');

        $this->get(route('community.index'))->assertOk()->assertSee('demo-badge');
        $this->get(route('community.index', ['page' => 2]))->assertOk();
        $this->post(route('login.submit'), ['email' => $users[0]->email, 'password' => 'password'])->assertRedirect(route('home'));
    }

    public function test_demo_reset_and_clear_leave_real_users_alone(): void
    {
        // This person happens to use an address from the demo list.
        $real = $this->activity(User::factory()->create(['name' => 'Real', 'email' => 'reelrosalind@example.com']), 2, 1, 2);
        Movie::first()->favorites()->create(['user_id' => $real->id]);
        Storage::disk('public')->put('avatars/real.jpg', 'x');
        $real->forceFill(['avatar' => 'real.jpg'])->save();
        $before = fn () => [$real->fresh()->getAttributes(), $real->ratings()->get()->toArray(), $real->comments()->get()->toArray(), $real->favorites()->get()->toArray()];
        $snapshot = $before();

        $this->seed(DemoSeeder::class);
        $totals = [User::count(), Rating::count(), Comment::count(), Favorite::count()];
        $this->assertSame(30, User::count()); // 29 demo accounts and the real one
        $this->seed(DemoSeeder::class); // reset, not doubled
        $this->assertSame($totals, [User::count(), Rating::count(), Comment::count(), Favorite::count()]);
        $this->assertSame($snapshot, $before());

        $this->artisan('demo:clear')->assertSuccessful();
        $this->assertSame([1, 3, 2, 1], [User::count(), Rating::count(), Comment::count(), Favorite::count()]);
        $this->assertSame($snapshot, $before());
        $this->assertSame(['avatars/real.jpg'], Storage::disk('public')->files('avatars'));
    }

    public function test_demo_data_is_refused_outside_development(): void
    {
        config(['app.demo_data' => false]);

        $this->expectException(RuntimeException::class);
        $this->seed(DemoSeeder::class);
    }

    public function test_visitors_cannot_make_themselves_demo_users(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Eve', 'email' => 'eve@example.org', 'is_demo' => 1,
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
        ]);

        $this->assertFalse(User::firstWhere('email', 'eve@example.org')->is_demo);
    }
}
