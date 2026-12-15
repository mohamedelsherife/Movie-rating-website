<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out.');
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
