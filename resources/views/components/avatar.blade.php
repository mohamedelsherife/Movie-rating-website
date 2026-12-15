{{--
    Profile picture. <x-avatar :user="$user" />
    The initial sits underneath: it is the default avatar, and also shows when the file is missing.
    Decorative, because the user's name is always next to it.
--}}
@props(['user'])

<span {{ $attributes->class('nav-avatar avatar') }} aria-hidden="true">
    {{ Str::upper(Str::substr($user->name, 0, 1)) }}
    @if ($user->avatarUrl())
        <img src="{{ $user->avatarUrl() }}" alt="" onerror="this.remove()">
    @endif
</span>
