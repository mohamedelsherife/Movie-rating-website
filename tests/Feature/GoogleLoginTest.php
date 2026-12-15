<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Http::preventStrayRequests();

        config(['services.google' => [
            'client_id' => 'test-id', 'client_secret' => 'test-secret', 'redirect' => 'http://localhost:8000/auth/google/callback',
        ]]);
    }

    /** Come back from Google as this person. */
    private function returnFromGoogle(string $id = 'g-1', string $email = 'sara@gmail.com', bool $verified = true, ?string $picture = null)
    {
        Socialite::fake('google', (new GoogleUser)
            ->setRaw(['sub' => $id, 'email_verified' => $verified])
            ->map(['id' => $id, 'name' => 'Sara Ali', 'email' => $email, 'avatar' => $picture]));

        return $this->get(route('google.callback'));
    }

    public function test_both_pages_offer_google(): void
    {
        $this->get(route('login'))->assertSee('Continue with Google')->assertSee(route('google.redirect'));
        $this->get(route('register'))->assertSee('Sign up with Google')->assertSee(route('google.redirect'));
    }

    public function test_button_leads_to_google_with_the_configured_settings(): void
    {
        $url = $this->get(route('google.redirect'))->assertRedirect()->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://accounts.google.com/', $url);
        $this->assertSame('test-id', $query['client_id']);
        $this->assertSame('http://localhost:8000/auth/google/callback', $query['redirect_uri']);
        $this->assertSame(session('state'), $query['state']);
        $this->assertStringNotContainsString('test-secret', $url);
    }

    public function test_missing_settings_show_a_message(): void
    {
        config(['services.google.client_id' => null]);
        Log::spy();

        $this->get(route('google.redirect'))->assertRedirect(route('login'))->assertSessionHasErrors('login');
        Log::shouldHaveReceived('error')->once();
    }

    public function test_login_starts_on_the_host_google_returns_to(): void
    {
        $this->get('http://127.0.0.1:8000/auth/google/redirect')
            ->assertRedirect('http://localhost:8000/auth/google/redirect?moved=1');

        // Never bounced twice.
        $this->assertStringStartsWith('https://accounts.google.com/',
            $this->get('http://127.0.0.1:8000/auth/google/redirect?moved=1')->headers->get('Location'));
    }

    public function test_other_google_errors_are_logged(): void
    {
        Log::spy();

        $this->get(route('google.callback', ['error' => 'server_error']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('login');
        Log::shouldHaveReceived('error')->once();
    }

    public function test_first_login_creates_an_account_and_later_ones_reuse_it(): void
    {
        $this->returnFromGoogle()->assertRedirect(route('home'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertGuest('admin');
        $this->assertSame(['Sara Ali', 'sara@gmail.com', 'g-1', null], [$user->name, $user->email, $user->google_id, $user->password]);
        $this->assertNotNull($user->email_verified_at);

        // Recognised by the Google id, even after changing the email here.
        $user->update(['email' => 'other@example.com']);
        $this->post(route('logout'));
        $this->returnFromGoogle()->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame(1, User::count());
    }

    public function test_existing_account_is_only_connected_after_its_password_was_entered(): void
    {
        $user = User::factory()->create(['email' => 'Sara@gmail.com']);

        // Google alone does not open it: anyone could have signed up with this address.
        $this->returnFromGoogle()->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest('web');
        $this->assertNull($user->fresh()->google_id);

        $this->post(route('login.submit'), ['email' => 'Sara@gmail.com', 'password' => 'wrong']);
        $this->assertNull($user->fresh()->google_id);

        $this->post(route('login.submit'), ['email' => 'Sara@gmail.com', 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertSame('g-1', $user->fresh()->google_id);

        $this->post(route('logout'));
        $this->returnFromGoogle()->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame(1, User::count());
    }

    public function test_pending_connection_is_not_given_to_a_different_account(): void
    {
        User::factory()->create(['email' => 'sara@gmail.com']);
        $other = User::factory()->create(['email' => 'other@example.com']);

        $this->returnFromGoogle();
        $this->post(route('login.submit'), ['email' => 'other@example.com', 'password' => 'password'])->assertRedirect(route('home'));

        $this->assertNull($other->fresh()->google_id);
        $this->assertNull(session('google_link'));
    }

    public function test_unverified_google_email_is_refused(): void
    {
        $this->returnFromGoogle(verified: false)->assertRedirect(route('login'))->assertSessionHasErrors('login');

        $this->assertSame(0, User::count());
    }

    public function test_cancelled_or_forged_callbacks_show_a_message(): void
    {
        $this->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('login');

        // No matching state in the session: not started from this browser.
        $this->get(route('google.callback', ['code' => 'x', 'state' => 'forged']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('login');

        $this->assertGuest('web');
        $this->assertSame(0, User::count());
    }

    public function test_google_account_has_no_password_login_until_one_is_set(): void
    {
        $this->returnFromGoogle();
        $user = User::sole();

        $this->get(route('profile.edit'))->assertOk()->assertSee('Set a password')->assertDontSee('name="current_password"', false);
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['email' => 'sara@gmail.com', 'password' => 'anything'])->assertSessionHasErrors('login');
        $this->assertGuest('web');

        $this->returnFromGoogle();
        $this->put(route('profile.password'), ['password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'])
            ->assertRedirect(route('profile.show'));
        $this->assertTrue(Hash::check('brand-new-1', $user->fresh()->password));

        // From now on the current password is needed again.
        $this->put(route('profile.password'), ['password' => 'another-one-2', 'password_confirmation' => 'another-one-2'])
            ->assertSessionHasErrors('current_password');
    }

    private const PICTURE = 'https://lh3.googleusercontent.com/a/one=s96-c';

    private function fakePictures(): void
    {
        Http::fake(['lh3.googleusercontent.com/*' => Http::response(UploadedFile::fake()->image('g.png', 20, 20)->getContent())]);
    }

    public function test_google_picture_is_saved_and_shown_for_new_and_existing_users(): void
    {
        // Signed up before pictures were supported.
        $this->returnFromGoogle();
        $user = User::sole();
        $this->assertNull($user->avatarUrl());
        $this->get(route('profile.show'))->assertOk()->assertDontSee('storage/avatars');
        $this->post(route('logout'));

        $this->fakePictures();
        $this->returnFromGoogle(picture: self::PICTURE)->assertRedirect(route('home'));
        $file = $user->fresh()->google_avatar;
        Storage::disk('public')->assertExists('avatars/' . $file);
        $this->get(route('home'))->assertSee('storage/avatars/' . $file);
        $this->get(route('profile.show'))->assertSee('storage/avatars/' . $file)->assertDontSee('googleusercontent');
        $this->post(route('logout'));

        // A brand-new user has it right away, in a file of their own.
        $this->returnFromGoogle('g-2', 'new@gmail.com', picture: self::PICTURE);
        $new = User::firstWhere('google_id', 'g-2');
        $this->assertNotNull($new->google_avatar);
        $this->assertNotSame($file, $new->google_avatar);
        $this->post(route('logout'));

        // Same address: not downloaded again. New address: replaced. No picture any more: removed.
        $this->returnFromGoogle(picture: self::PICTURE);
        Http::assertSentCount(2);
        $this->post(route('logout'));
        $this->returnFromGoogle(picture: 'https://lh3.googleusercontent.com/a/two=s96-c');
        $this->assertNotSame($file, $user->fresh()->google_avatar);
        Storage::disk('public')->assertMissing('avatars/' . $file);
        $this->post(route('logout'));
        $this->returnFromGoogle();
        $this->assertNull($user->fresh()->avatarUrl());
        $this->assertSame(['avatars/' . $new->google_avatar], Storage::disk('public')->files('avatars'));
    }

    public function test_uploaded_picture_wins_and_the_google_one_returns_after_removing_it(): void
    {
        $this->fakePictures();
        $this->returnFromGoogle(picture: self::PICTURE);
        $user = User::sole();
        $google = $user->google_avatar;

        $this->put(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg')])->assertSessionHasNoErrors();
        $custom = $user->fresh()->avatar;
        $this->get(route('profile.show'))->assertSee($custom)->assertDontSee($google);
        $this->post(route('logout'));

        // Even when the Google picture changed in the meantime.
        $this->returnFromGoogle(picture: 'https://lh3.googleusercontent.com/a/two=s96-c');
        $this->assertSame($custom, $user->fresh()->avatar);
        Storage::disk('public')->assertExists('avatars/' . $custom);
        $this->get(route('profile.show'))->assertSee($custom);

        $this->delete(route('profile.avatar.destroy'));
        $user->refresh();
        $this->assertNull($user->avatar);
        $this->assertStringEndsWith($user->google_avatar, $user->avatarUrl());
        Storage::disk('public')->assertExists('avatars/' . $user->google_avatar);
    }

    public function test_bad_or_unavailable_pictures_do_not_stop_the_login(): void
    {
        Http::fake([
            'lh3.googleusercontent.com/html' => Http::response('<script>alert(1)</script>', 200, ['Content-Type' => 'image/png']),
            'lh3.googleusercontent.com/gone' => Http::response('', 404),
            'lh3.googleusercontent.com/down' => Http::failedConnection(),
            '*' => Http::response(UploadedFile::fake()->image('g.png')->getContent()),
        ]);

        foreach ([
            'https://lh3.googleusercontent.com/html', 'https://lh3.googleusercontent.com/gone', 'https://lh3.googleusercontent.com/down',
            'https://evil.example/a.png', 'http://lh3.googleusercontent.com/a.png', 'https://lh3.googleusercontent.com.evil.example/a.png',
            'https://evilgoogleusercontent.com/a.png', 'http://127.0.0.1/a.png', 'file:///etc/passwd',
        ] as $url) {
            $this->returnFromGoogle(picture: $url)->assertRedirect(route('home'));
            $this->assertAuthenticated('web');
            $this->assertNull(User::sole()->google_avatar, $url);
            $this->post(route('logout'));
        }

        Http::assertSentCount(3); // the other addresses were never requested
        $this->assertSame([], Storage::disk('public')->files('avatars'));

        // A failure keeps the picture that was saved before.
        $this->returnFromGoogle(picture: self::PICTURE);
        $saved = User::sole()->google_avatar;
        $this->assertNotNull($saved);
        $this->post(route('logout'));
        $this->returnFromGoogle(picture: 'https://lh3.googleusercontent.com/gone');
        $this->assertSame($saved, User::sole()->google_avatar);
    }

    public function test_the_original_size_is_used_when_the_larger_one_is_unavailable(): void
    {
        Http::fake([
            'lh3.googleusercontent.com/a/one=s256-c' => Http::failedConnection(),
            'lh3.googleusercontent.com/a/one=s96-c' => Http::response(UploadedFile::fake()->image('g.png')->getContent()),
        ]);

        $this->returnFromGoogle(picture: self::PICTURE)->assertRedirect(route('home'));
        Storage::disk('public')->assertExists('avatars/' . User::sole()->google_avatar);
    }

    public function test_connecting_an_existing_account_brings_the_picture(): void
    {
        $this->fakePictures();
        $user = User::factory()->create(['email' => 'sara@gmail.com']);

        $this->returnFromGoogle(picture: self::PICTURE);
        $this->assertNull($user->fresh()->google_avatar);

        $this->post(route('login.submit'), ['email' => 'sara@gmail.com', 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertNotNull($user->fresh()->google_avatar);
    }
}
