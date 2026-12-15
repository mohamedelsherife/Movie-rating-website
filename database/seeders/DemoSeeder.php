<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Fictional members with ratings, reviews and favorites, for development and demonstrations.
 *
 *   php artisan db:seed --class=DemoSeeder   (re)create all demo data
 *   php artisan demo:clear                   remove it
 *
 * Every account has is_demo = true, and only those accounts are ever deleted.
 */
class DemoSeeder extends Seeder
{
    /** Invented nicknames, so nobody's real identity is used. */
    private const NAMES = [
        'ReelRosalind', 'PopcornPiotr', 'MidnightMatinee', 'CouchCriticKoa', 'SubtitleSana', 'VelvetCurtain',
        'FrameByFreya', 'NoSpoilersNoor', 'CelluloidCyrus', 'BingeBeatrix', 'DirectorsCutDov', 'PlotTwistPia',
        'ThirdRowTheo', 'SequelSkeptic', 'CreditsRollCleo', 'WideshotWanda', 'OneMoreEpisode', 'RetroReelRafi',
        'SilentEraSvea', 'PilotEpisodePax', 'ColdOpenColette', 'TicketStubTariq', 'SoundtrackSuki', 'MatineeMilo',
        'CliffhangerCass', 'LensFlareLeif', 'TrailerTalia', 'DoubleFeatureDex', 'IndieInes', 'RewatchRemy',
    ];

    private const REVIEWS_PER_TITLE = 5;

    private Randomizer $random;

    public function run(): void
    {
        if (! config('app.demo_data')) {
            throw new RuntimeException('Demo data is only for local and testing environments. Set DEMO_DATA_ENABLED=true to allow it here.');
        }

        // Fixed seed: the same catalogue always gives the same demo.
        $this->random = new Randomizer(new Mt19937(2026));

        DB::transaction(function () {
            self::clear();
            $this->addActivity($this->createUsers());
        });
    }

    /** Delete the demo accounts. Their ratings, comments and favorites go with them (cascade). */
    public static function clear(): int
    {
        $pictures = User::where('is_demo', true)->whereNotNull('avatar')->pluck('avatar');
        $deleted = User::where('is_demo', true)->delete();

        Storage::disk('public')->delete($pictures->map(fn ($file) => 'avatars/' . $file)->all());

        return $deleted;
    }

    /* ---------- Accounts ---------- */

    private function createUsers(): Collection
    {
        // The well-known password is for development only: elsewhere nobody can log in unless one is configured.
        $password = Hash::make(config('app.demo_password')
            ?: (app()->environment('local', 'testing') ? 'password' : Str::random(40)));

        $users = collect();

        foreach (self::NAMES as $i => $name) {
            $email = Str::lower($name) . '@example.com'; // reserved domain: no real mailbox

            // The address belongs to a real account: leave it alone.
            if (User::where('email', $email)->exists()) {
                continue;
            }

            $joined = now()->subDays($this->random->getInt(60, 300))->subMinutes($this->random->getInt(0, 1439));

            $users->push(User::factory()->demo()->create([
                'name' => $name, 'email' => $email, 'password' => $password,
                'avatar' => $i % 6 === 5 ? null : $this->drawAvatar($name), // some keep the default avatar
                'email_verified_at' => $joined, 'created_at' => $joined, 'updated_at' => $joined,
            ]));
        }

        return $users;
    }

    /** A simple drawn face, stored like an uploaded picture. Returns the file name. */
    private function drawAvatar(string $name): string
    {
        $background = $this->oneOf(['#2f5d62', '#7b4b94', '#b5544a', '#3d5a98', '#c08a2e', '#4a7c59', '#8c3f5c', '#35627a']);
        $skin = $this->oneOf(['#f3d2b3', '#e0ac7e', '#c68642', '#8d5524', '#6b4428', '#f7dcc4']);
        $hair = $this->oneOf(['#1d1a1a', '#3b2417', '#6a3d1f', '#a9662c', '#d9b25f', '#8f8f99', '#b2483a']);
        $shirt = $this->oneOf(['#f5b841', '#e8e6e1', '#1f2430', '#d9665b', '#7fb7be', '#95b46a']);
        [$behind, $front] = $this->oneOf([
            // short, long, bun, curls, beanie
            ['', '<path d="M28 46c-2-21 8-30 22-30s24 9 22 30c-3-7-7-11-11-14-9 4-21 4-27 2-3 3-5 7-6 12z"/>'],
            ['<path d="M24 76c-5-40 4-60 26-60s31 20 26 60z"/>', '<path d="M28 46c0-18 8-27 22-27s22 9 22 27c-6-3-12-9-15-14-6 7-17 12-29 14z"/>'],
            ['<circle cx="50" cy="13" r="9"/>', '<path d="M28 46c-2-20 8-28 22-28s24 8 22 28c-5-9-13-13-22-13s-17 4-22 13z"/>'],
            ['<circle cx="29" cy="42" r="9"/><circle cx="71" cy="42" r="9"/>', '<circle cx="33" cy="31" r="9"/><circle cx="41" cy="24" r="10"/><circle cx="51" cy="22" r="10"/><circle cx="61" cy="25" r="10"/><circle cx="68" cy="32" r="9"/>'],
            ['', '<path d="M26 37c2-16 12-23 24-23s22 7 24 23z"/><rect x="23" y="33" width="54" height="7" rx="3.5"/>'],
        ]);
        $glasses = $this->oneOf(['', '', '<g fill="none" stroke="#22222c" stroke-width="2"><circle cx="41" cy="49" r="7"/><circle cx="59" cy="49" r="7"/><path d="M48 49h4"/></g>']);

        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="256" height="256">
        <rect width="100" height="100" fill="{$background}"/>
        <g fill="{$hair}">{$behind}</g>
        <path d="M14 104c0-22 16-28 36-28s36 6 36 28z" fill="{$shirt}"/>
        <rect x="42" y="62" width="16" height="20" rx="8" fill="{$skin}"/>
        <ellipse cx="50" cy="48" rx="21" ry="24" fill="{$skin}"/>
        <g fill="{$hair}">{$front}</g>
        <g fill="#22222c"><circle cx="41" cy="49" r="2.4"/><circle cx="59" cy="49" r="2.4"/></g>
        {$glasses}
        <path d="M43 60c4 4 10 4 14 0" fill="none" stroke="#22222c" stroke-width="2.2" stroke-linecap="round"/>
        </svg>
        SVG;

        $file = 'demo-' . Str::lower($name) . '.svg';
        Storage::disk('public')->put('avatars/' . $file, $svg);

        return $file;
    }

    /* ---------- Ratings, reviews and favorites ---------- */

    private function addActivity(Collection $users): void
    {
        $titles = Movie::with('genres')->get()->concat(Series::with('genres')->get())->keyBy(fn ($title) => $this->key($title));

        if ($titles->isEmpty() || $users->isEmpty()) {
            return;
        }

        $users = $users->keyBy('id');

        // How active each user is, from a few visits to nearly everything.
        $activity = $users->map(fn () => $this->random->getInt(8, 95) / 100);

        // [user id][title key] => row. The array keys allow only one rating per user and title.
        $comments = $this->writeReviews($titles, $users, $activity);
        $ratings = $this->giveRatings($titles, $users, $activity, $comments);

        // array_values: the title keys repeat for every user.
        $rows = fn (array $perUser) => array_merge(...array_map('array_values', array_values($perUser)));

        $this->insert('comments', array_map(fn ($row) => Arr::except($row, 'score'), $rows($comments)));
        $this->insert('ratings', $rows($ratings));
        $this->insert('favorites', $this->pickFavorites($titles, $users, $ratings));
    }

    /** Everyone writes about a movie and a series first; the rest goes to the most active users. */
    private function writeReviews(Collection $titles, Collection $users, Collection $activity): array
    {
        $written = require __DIR__ . '/data/demo_reviews.php';
        $used = []; // no text appears twice
        $rows = [];

        foreach ($titles->groupBy(fn ($title) => $title->getTable()) as $group) {
            $reviews = [];
            foreach ($group as $title) {
                foreach ($this->reviewsFor($title, $written) as [$score, $text]) {
                    if (! isset($used[$text])) {
                        $used[$text] = true;
                        $reviews[] = [$title, $score, $text];
                    }
                }
            }

            $waiting = $this->random->shuffleArray($users->keys()->all());

            foreach ($this->random->shuffleArray($reviews) as [$title, $score, $text]) {
                $key = $this->key($title);
                $author = array_pop($waiting) ?? $this->pickUser($activity->reject(fn ($weight, $id) => isset($rows[$id][$key])));

                if ($author !== null) {
                    $rows[$author][$key] = $this->row($users[$author], $title) + ['body' => $text, 'score' => $score];
                }
            }
        }

        return $rows;
    }

    /** The score that belongs to each review, plus ratings without a review. */
    private function giveRatings(Collection $titles, Collection $users, Collection $activity, array $comments): array
    {
        // What the reviewers thought of each title.
        $average = $titles->map(fn ($title, $key) => collect($comments)->pluck($key)->filter()->avg('score') ?? 7.5);
        $ratings = [];

        foreach ($users as $id => $user) {
            foreach ($comments[$id] ?? [] as $key => $comment) {
                $ratings[$id][$key] = Arr::except($comment, 'body');
            }

            $taste = $this->random->getInt(-10, 8) / 10; // strict or generous
            $wanted = (int) round($activity[$id] * $titles->count());

            // One movie and one series come first, so nobody is missing either.
            $order = $this->random->shuffleArray($titles->keys()->all());
            $first = array_filter([
                Arr::first($order, fn ($key) => $titles[$key] instanceof Movie),
                Arr::first($order, fn ($key) => $titles[$key] instanceof Series),
            ]);

            foreach (array_unique([...$first, ...$order]) as $key) {
                if (! in_array($key, $first, true) && count($ratings[$id] ?? []) >= $wanted) {
                    break;
                }

                $score = (int) round($average[$key] + $taste + $this->random->getInt(-13, 13) / 10);
                $ratings[$id][$key] ??= $this->row($user, $titles[$key]) + ['score' => max(1, min(10, $score))];
            }
        }

        return $ratings;
    }

    /** Some of the titles each user liked most. */
    private function pickFavorites(Collection $titles, Collection $users, array $ratings): array
    {
        $rows = [];

        foreach ($ratings as $id => $given) {
            $scores = array_map(fn ($rating) => $rating['score'], $given);
            arsort($scores);
            $liked = array_keys(array_filter($scores, fn ($score) => $score >= 8)) ?: [array_key_first($scores)];

            foreach (array_slice($liked, 0, $this->random->getInt(2, 7)) as $key) {
                $rows[] = $this->row($users[$id], $titles[$key]);
            }
        }

        return $rows;
    }

    /** Oldest first, so ids follow the dates as they do for real activity. */
    private function insert(string $table, array $rows): void
    {
        usort($rows, fn ($a, $b) => $a['created_at'] <=> $b['created_at']);

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function key(Movie|Series $title): string
    {
        return $title->getTable() . $title->id;
    }

    /** Columns shared by ratings, comments and favorites, some time after the user joined. */
    private function row(User $user, Movie|Series $title): array
    {
        $date = $this->momentAfter($user->created_at);

        return [
            'user_id'    => $user->id,
            'movie_id'   => $title instanceof Movie ? $title->id : null,
            'series_id'  => $title instanceof Series ? $title->id : null,
            'created_at' => $date,
            'updated_at' => $date,
        ];
    }

    private function momentAfter(Carbon $joined): string
    {
        return $joined->copy()
            ->addSeconds($this->random->getInt(60, (int) $joined->diffInSeconds(now()) - 60))
            ->toDateTimeString();
    }

    /** A user id, active users more often. Null when there is nobody left. */
    private function pickUser(Collection $weights): ?int
    {
        $point = $this->random->getInt(0, 1_000_000) / 1_000_000 * $weights->sum();

        foreach ($weights as $id => $weight) {
            if (($point -= $weight) <= 0) {
                return $id;
            }
        }

        return $weights->keys()->last();
    }

    private function oneOf(array $list): mixed
    {
        return $list[$this->random->getInt(0, count($list) - 1)];
    }

    /* ---------- Review texts ---------- */

    /** [score, text] pairs: the written ones, or built from the genres for any other title. */
    private function reviewsFor(Movie|Series $title, array $written): array
    {
        $slug = Str::slug($title->title);

        foreach ($written as $slugs => $reviews) {
            if (in_array($slug, explode('|', $slugs), true)) {
                return $reviews;
            }
        }

        $reviews = [];
        for ($i = 0; $i < self::REVIEWS_PER_TITLE; $i++) {
            $score = $this->random->getInt(5, 10);
            $reviews[] = [$score, $this->composeReview($title, $score)];
        }

        return $reviews;
    }

    private function composeReview(Movie|Series $title, int $score): string
    {
        $openings = match (true) {
            $score >= 9 => ['{title} went straight onto my list of favourites.', 'I started recommending {title} before it was even over.',
                'It has been a week and I am still thinking about {title}.', '{title} is the best thing I have picked in months.'],
            $score >= 7 => ['{title} was a very good surprise.', 'I went into {title} knowing nothing, and I am glad I did.',
                'Solid from start to finish, {title} knows what it wants to be.', 'A friend kept pushing me to watch {title}. Fair enough, they were right.'],
            default => ['I wanted to like {title} more than I did.', '{title} has good ideas but never quite comes together.',
                'Not bad, but {title} did not stay with me.', 'I can see why people like {title}, it just was not for me.'],
        };

        $byGenre = [
            'Action'    => ['The action is easy to follow, which is rarer than it should be.', 'Some of the stunts made me lean forward in my seat.'],
            'Adventure' => ['It has a real sense of going somewhere new.', 'The journey matters more than the destination here.'],
            'Animation' => ['The animation is full of small details in the background.', 'There is so much personality in how the characters move.'],
            'Comedy'    => ['I laughed out loud more than once.', 'The jokes come from the characters, not from punchlines.'],
            'Crime'     => ['Everyone has something to hide, and it uses that well.', 'The tension comes from bad decisions, not from gunfights.'],
            'Drama'     => ['The quiet conversations are the strongest scenes.', 'The cast makes the smaller moments count.'],
            'Fantasy'   => ['The world feels lived in, not just decorated.', 'It explains just enough of its magic and leaves the rest to you.'],
            'History'   => ['It sent me off to read about the period afterwards.', 'The period details never feel like homework.'],
            'Horror'    => ['It builds dread slowly instead of relying on jump scares.', 'I kept one lamp on for the rest of the evening.'],
            'Romance'   => ['The chemistry between the leads carries a lot.', 'The love story feels earned.'],
            'Sci-Fi'    => ['The big idea behind it gave us plenty to talk about.', 'The science fiction serves the people in it, not the other way round.'],
            'Thriller'  => ['I guessed wrong about the ending twice.', 'It keeps tightening the screws without cheating.'],
        ];
        $details = $title->genres->flatMap(fn ($genre) => $byGenre[$genre->name] ?? [])->all()
            ?: ['The pacing suits the story.', 'The music fits it really well.', 'It looks great on a big screen.'];

        $closings = match (true) {
            $score >= 9 => ['I would happily watch it again tonight.', 'Easily one to keep.', 'Do not read anything about it first.', 'Already planning a rewatch.'],
            $score >= 7 => ['Well worth an evening.', 'A little trimming would have made it great.', 'I would watch more like this.', 'Recommended, with a big bowl of popcorn.'],
            default => ['Fine for a rainy afternoon.', 'A tighter script would have helped.', 'Once was enough for me.', 'I might give it a second chance one day.'],
        };

        return str_replace('{title}', $title->title, $this->oneOf($openings)) . ' ' . $this->oneOf($details) . ' ' . $this->oneOf($closings);
    }
}
