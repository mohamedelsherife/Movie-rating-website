<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use RuntimeException;
use Throwable;

class AuthController extends Controller
{
    /** Failed logins allowed per minute for one email and IP address. */
    private const MAX_ATTEMPTS = 5;

    public function loginForm()
    {
        $this->rememberTitlePage();

        return view('user.auth.login', ['posters' => $this->posters()]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        $throttleKey = 'login|' . Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return back()->withErrors([
                'login' => 'Too many attempts. Please try again in ' . RateLimiter::availableIn($throttleKey) . ' seconds.',
            ])->onlyInput('email', 'remember');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            return back()->withErrors([
                'login' => 'Invalid email or password. Please try again.',
            ])->onlyInput('email', 'remember');
        }

        RateLimiter::clear($throttleKey);
        $this->connectPendingGoogleAccount($request);

        return $this->enter($request, 'Welcome back, ' . $request->user()->name . '!');
    }

    public function registerForm()
    {
        $this->rememberTitlePage();

        return view('user.auth.register', ['posters' => $this->posters()]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => 'An account with this email already exists.',
        ], ['name' => 'full name']);

        // The password is hashed by the "hashed" cast on the User model.
        Auth::login(User::create($data));

        return $this->enter($request, 'Welcome to CineRate, ' . $data['name'] . '!');
    }

    /** Send the visitor to Google. */
    public function google(Request $request)
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            Log::error('Google login is not set up: GOOGLE_CLIENT_ID or GOOGLE_CLIENT_SECRET is empty in .env.');

            return $this->googleFailed('Google sign-in is not available right now. Please use your email and password.');
        }

        // Google returns to the address in GOOGLE_REDIRECT_URI. The session cookie belongs to one host,
        // so a visitor on 127.0.0.1 has to start from localhost (or the other way round) to be recognised.
        $callback = parse_url(config('services.google.redirect'));

        if (isset($callback['host']) && $callback['host'] !== $request->getHost() && ! $request->has('moved')) {
            $port = isset($callback['port']) ? ':' . $callback['port'] : '';

            return redirect()->away($callback['scheme'] . '://' . $callback['host'] . $port . route('google.redirect', ['moved' => 1], false));
        }

        return Socialite::driver('google')->redirect();
    }

    /** Google sends the visitor back here. */
    public function googleCallback(Request $request)
    {
        if ($request->input('error') === 'access_denied') {
            return $this->googleFailed('Google sign-in was cancelled.');
        }

        if ($request->filled('error')) {
            Log::error('Google refused the login.', ['error' => $request->input('error')]);

            return $this->googleFailed('Google sign-in did not work. Please try again.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            // A wrong state is an expired or forged request, not a problem to log.
            if (! $e instanceof InvalidStateException) {
                report($e);
            }

            return $this->googleFailed('Google sign-in did not work. Please try again.');
        }

        if (! $google->getId() || ! $google->getEmail() || ! ($google->user['email_verified'] ?? false)) {
            return $this->googleFailed('Your Google account has no verified email address.');
        }

        // Known Google account: the id never changes, the email might.
        if ($user = User::firstWhere('google_id', $google->getId())) {
            $this->saveGooglePicture($user, $google->getAvatar());
            Auth::login($user);

            return $this->enter($request, 'Welcome back, ' . $user->name . '!');
        }

        // Emails are not verified at sign up, so someone else may have registered this address.
        // Only the password proves who owns that account: connect both after the next login.
        if (User::whereRaw('LOWER(email) = ?', [Str::lower($google->getEmail())])->exists()) {
            $request->session()->put('google_link', [
                'id'      => $google->getId(),
                'email'   => $google->getEmail(),
                'picture' => $google->getAvatar(),
            ]);

            return $this->googleFailed('You already have an account with this email. Log in with your password once to connect it to Google.')
                ->withInput(['email' => $google->getEmail()]);
        }

        $user = new User([
            'name'  => Str::limit($google->getName() ?: Str::before($google->getEmail(), '@'), 250, ''),
            'email' => $google->getEmail(),
        ]);
        $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => now()])->save();
        $this->saveGooglePicture($user, $google->getAvatar());

        Auth::login($user);

        return $this->enter($request, 'Welcome to CineRate, ' . $user->name . '!');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out.');
    }

    private function googleFailed(string $message)
    {
        return redirect()->route('login')->withErrors(['login' => $message]);
    }

    /** Finish googleCallback() for an existing account, now that its password was entered. */
    private function connectPendingGoogleAccount(Request $request): void
    {
        $link = $request->session()->pull('google_link');
        $user = $request->user();

        if ($link && ! $user->google_id && Str::lower($link['email']) === Str::lower($user->email)) {
            $user->forceFill(['google_id' => $link['id'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            $this->saveGooglePicture($user, $link['picture'] ?? null);
        }
    }

    /**
     * Keep our own copy of the Google picture. It never touches "avatar", the picture a user uploaded.
     * A picture that cannot be fetched must not stop the login: the previous one stays.
     */
    private function saveGooglePicture(User $user, ?string $url): void
    {
        $disk = Storage::disk('public');
        $old = $user->google_avatar;
        $name = null;

        if ($url) {
            // The name depends on the address, so an unchanged picture is not downloaded again.
            $key = 'google-' . hash('sha256', $user->id . '|' . $url);

            if ($old && Str::startsWith($old, $key) && $disk->exists('avatars/' . $old)) {
                return;
            }

            try {
                [$image, $extension] = $this->downloadGooglePicture($url);
                $name = $key . '.' . $extension;

                if (! $disk->put('avatars/' . $name, $image)) {
                    throw new RuntimeException('The Google picture could not be stored.');
                }
            } catch (Throwable $e) {
                report($e);

                return;
            }
        }

        $user->forceFill(['google_avatar' => $name])->save();

        if ($old && $old !== $name) {
            $disk->delete('avatars/' . $old);
        }
    }

    /** Only from Google's image servers, and only a real image. Returns [content, extension]. */
    private function downloadGooglePicture(string $url): array
    {
        $host = Str::lower((string) parse_url($url, PHP_URL_HOST));

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! Str::endsWith($host, '.googleusercontent.com')) {
            throw new RuntimeException('The picture address is not a Google address.');
        }

        $fetch = fn (string $address) => Http::timeout(4)->connectTimeout(3)->withoutRedirecting()->get($address)->throw()->body();
        $larger = preg_replace('/=s96-c$/', '=s256-c', $url);

        // Google sends a 96px address and the profile page shows it larger. Google can be slow
        // to make a size nobody asked for before, so fall back to the one it sent.
        try {
            $image = $fetch($larger);
        } catch (Throwable $e) {
            $image = $larger === $url ? throw $e : $fetch($url);
        }

        $type = strlen($image) <= 2 * 1024 * 1024 ? (@getimagesizefromstring($image)['mime'] ?? null) : null;
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$type] ?? null;

        if (! $extension) {
            throw new RuntimeException('Google did not return a usable picture.');
        }

        return [$image, $extension];
    }

    /** Start a fresh session, then open the page that was asked for, or the homepage. */
    private function enter(Request $request, string $message)
    {
        $request->session()->regenerate();

        // An admin page asked for earlier is not a place a user can go.
        if (Str::startsWith($request->session()->get('url.intended', ''), route('admin.dashboard'))) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('home'))->with('success', $message);
    }

    /** "Log in to rate" on a movie or series page: come back to that page afterwards. */
    private function rememberTitlePage(): void
    {
        if (Str::startsWith(url()->previous(), [url('/movies') . '/', url('/series') . '/'])) {
            redirect()->setIntendedUrl(url()->previous());
        }
    }

    /** A few real posters from the catalogue for the background wall. */
    private function posters()
    {
        return Movie::whereNotNull('poster')->inRandomOrder()->take(12)->get();
    }
}
