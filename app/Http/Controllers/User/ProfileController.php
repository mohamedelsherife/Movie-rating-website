<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->loadCount(['ratings', 'comments', 'favorites']);

        // Two lists on one page, so each one has its own page parameter.
        $ratings = $user->ratings()->with(['movie', 'series'])
            ->latest('updated_at')->orderByDesc('id')
            ->paginate(8, pageName: 'ratings')->withQueryString()->fragment('ratings');

        $comments = $user->comments()->with(['movie', 'series'])
            ->latest()->orderByDesc('id')
            ->paginate(8, pageName: 'reviews')->withQueryString()->fragment('reviews');

        return view('user.profile.show', compact('user', 'ratings', 'comments'));
    }

    public function edit(Request $request)
    {
        return view('user.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $user->update($request->validate([
            'name'  => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ], [], ['name' => 'full name']));

        return redirect()->route('profile.show')->with('success', 'Your profile was updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)],
        ]);

        // Hashed by the "hashed" cast on the User model.
        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('success', 'Your password was changed.');
    }

    // Both picture actions work on the logged-in user, so nobody can reach someone else's picture.
    public function updateAvatar(Request $request)
    {
        $request->validate(
            ['avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048'],
            ['avatar.max' => 'The picture may not be larger than 2 MB.'],
            ['avatar' => 'profile picture'],
        );

        $file = $request->file('avatar');
        $name = Str::uuid() . '.' . $file->extension();
        $file->storeAs('avatars', $name, 'public');

        $this->replaceAvatar($request->user(), $name);

        return redirect()->route('profile.show')->with('success', 'Your profile picture was updated.');
    }

    public function destroyAvatar(Request $request)
    {
        $this->replaceAvatar($request->user(), null);

        return redirect()->route('profile.show')->with('success', 'Your profile picture was removed.');
    }

    /** Save the new file name (null = default avatar), then delete the old file. */
    private function replaceAvatar(User $user, ?string $name): void
    {
        $old = $user->avatar;
        $user->avatar = $name;
        $user->save();

        if ($old) {
            Storage::disk('public')->delete('avatars/' . $old);
        }
    }
}
