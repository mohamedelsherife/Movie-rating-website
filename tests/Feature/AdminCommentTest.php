<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Comment;
use App\Models\Director;
use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCommentTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private User $user;
    private Comment $onMovie;
    private Comment $onSeries;

    protected function setUp(): void
    {
        parent::setUp();

        // Admin and user share id 1 on purpose: the policy must not confuse them.
        $this->admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret']);
        $this->user = User::factory()->create(['name' => 'Sara Ali']);

        $director = Director::create(['name' => 'Someone']);
        $movie = Movie::create(['title' => 'Inception', 'director_id' => $director->id, 'release_year' => 2010]);
        $series = Series::create(['title' => 'Severance', 'director_id' => $director->id, 'start_year' => 2022, 'seasons' => 2]);

        $this->onMovie = $movie->comments()->create(['user_id' => $this->user->id, 'body' => 'About <b>the movie</b>']);
        $this->onSeries = $series->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'About the series']);
    }

    public function test_admin_sees_all_comments_and_can_filter_them(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.comments.index'))->assertOk()
            ->assertSee('About <b>the movie</b>')->assertSee('About the series')->assertSee('Sara Ali')->assertSee('Inception')
            ->assertSee('data-confirm-title="Delete this comment?"', false);
        $this->get(route('admin.comments.index', ['type' => 'movies']))->assertSee('the movie')->assertDontSee('About the series');
        $this->get(route('admin.comments.index', ['type' => 'series']))->assertSee('About the series')->assertDontSee('Inception');
        $this->get(route('admin.comments.index', ['type' => ['x']]))->assertOk();
    }

    public function test_admin_can_delete_the_comments_of_any_user(): void
    {
        $this->actingAs($this->admin, 'admin');

        foreach ([$this->onMovie, $this->onSeries] as $comment) {
            $this->from(route('admin.comments.index'))
                ->delete(route('admin.comments.destroy', $comment))
                ->assertRedirect(route('admin.comments.index'))->assertSessionHas('success');
            $this->assertModelMissing($comment);
        }

        $this->get(route('admin.comments.index'))->assertSee('No comments yet.');

        $this->app['auth']->shouldUse('web'); // a real request starts with the default guard
        $this->get($this->onMovie->title()->url())->assertOk()->assertDontSee('the movie</b>')->assertSee('No comments yet.');
    }

    public function test_deleting_the_last_comment_of_a_page_shows_the_page_before(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.comments.index', ['page' => 2]))->assertRedirect(route('admin.comments.index', ['page' => 1]));
    }

    public function test_search_finds_comments_by_text_user_and_title(): void
    {
        $this->actingAs($this->admin, 'admin');

        foreach (['the movie', 'sara', $this->user->email, 'incep'] as $search) {
            $this->get(route('admin.comments.index', ['q' => $search]))->assertOk()
                ->assertSee('About <b>the movie</b>')->assertDontSee('About the series');
        }

        $this->get(route('admin.comments.index', ['q' => 'severance']))
            ->assertSee('About the series')->assertDontSee('About <b>the movie</b>');
        $this->get(route('admin.comments.index', ['q' => ['x']]))->assertOk();
    }

    public function test_search_and_type_filter_work_together(): void
    {
        $this->actingAs($this->admin, 'admin');

        // Both comments contain "about", but only one is on a series.
        $this->get(route('admin.comments.index', ['type' => 'series', 'q' => 'about']))
            ->assertSee('About the series')->assertDontSee('About <b>the movie</b>')
            ->assertSeeText('1 comment for "about"')
            ->assertSee('name="q" value="about"', false)
            ->assertSee('name="type" value="series"', false)
            ->assertSee('href="' . route('admin.comments.index', ['type' => 'series']) . '" class="clear-link"', false)
            ->assertSee(route('admin.comments.index', ['type' => 'series', 'q' => $this->onSeries->user->email]));

        // "All types" is sent as an empty type or as "all".
        foreach (['', 'all'] as $type) {
            $this->get(route('admin.comments.index', ['type' => $type, 'q' => 'about']))
                ->assertSeeText('2 comments for "about"')->assertSee('name="type" value=""', false);
        }
    }

    public function test_search_without_results_shows_the_escaped_search_word(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.comments.index', ['q' => '<b>xyz</b>']))
            ->assertSee('No comments match "<b>xyz</b>"')->assertDontSee('<b>xyz</b>', false);
    }

    public function test_pagination_and_deleting_keep_the_type_and_search(): void
    {
        $this->actingAs($this->admin, 'admin');

        // 21 matching comments: 20 on page 1 and one on page 2.
        foreach (range(1, 21) as $number) {
            $this->onSeries->series->comments()->create(['user_id' => $this->user->id, 'body' => "Best {$number}"]);
        }

        $firstPage = route('admin.comments.index', ['type' => 'series', 'q' => 'best', 'page' => 1]);
        $secondPage = route('admin.comments.index', ['type' => 'series', 'q' => 'best', 'page' => 2]);

        $this->get($firstPage)->assertSee($secondPage);

        $onlyCommentOnSecondPage = Comment::where('body', 'Best 1')->first();
        $this->from($secondPage)->delete(route('admin.comments.destroy', $onlyCommentOnSecondPage))->assertRedirect($secondPage);
        $this->get($secondPage)->assertRedirect($firstPage);
        $this->get($firstPage)->assertSee('Comment deleted successfully')->assertSeeText('20 comments for "best"');
    }

    public function test_admin_cannot_edit_comments(): void
    {
        // Same id as the author, and still not allowed.
        $this->assertSame($this->admin->id, $this->onMovie->user_id);
        $this->assertFalse($this->admin->can('update', $this->onMovie));
        $this->assertTrue($this->admin->can('delete', $this->onMovie));

        $this->actingAs($this->admin, 'admin');
        $this->app['auth']->shouldUse('web'); // a real request starts with the default guard
        $this->put(route('comments.update', $this->onMovie), ['edit_body' => 'Changed'])->assertRedirect(route('login'));
        $this->assertSame('About <b>the movie</b>', $this->onMovie->fresh()->body);
    }

    public function test_users_and_visitors_cannot_moderate(): void
    {
        $attempt = function () {
            $this->get(route('admin.comments.index'))->assertRedirect(route('admin.login'));
            $this->delete(route('admin.comments.destroy', $this->onSeries))->assertRedirect(route('admin.login'));
            $this->delete(route('admin.comments.destroy', $this->onMovie))->assertRedirect(route('admin.login'));
        };

        $attempt();
        $this->actingAs($this->user, 'web');
        $attempt();

        // On the user side: own comment yes, someone else's no.
        $this->delete(route('comments.destroy', $this->onSeries))->assertForbidden();
        $this->assertSame(2, Comment::count());
        $this->delete(route('comments.destroy', $this->onMovie))->assertRedirect();
        $this->assertModelMissing($this->onMovie);
    }
}
