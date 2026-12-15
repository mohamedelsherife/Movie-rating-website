@extends('layouts.user')

@section('title', 'Login')
@section('body-class', 'auth-page')

@section('content')
    <x-auth-card title="Welcome back" subtitle="Log in to rate, review and save what you watch." :posters="$posters">
        @error('login')
            <x-alert type="error" :dismissible="false" class="form-alert">{{ $message }}</x-alert>
        @enderror

        <form action="{{ route('login.submit') }}" method="POST" class="auth-form" data-loading novalidate>
            @csrf

            <x-form.field label="Email" for="email">
                <x-form.input type="email" name="email" placeholder="you@example.com" autocomplete="username" autofocus required />
            </x-form.field>

            <x-form.field label="Password" for="password">
                <x-form.password name="password" autocomplete="current-password" placeholder="••••••••" />
            </x-form.field>

            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span class="check-box" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
                <span>Remember me</span>
            </label>

            <x-button icon="right-to-bracket" class="auth-submit">Log in</x-button>
        </form>

        <x-google-button>Continue with Google</x-google-button>

        <p class="auth-switch">New to CineRate? <a href="{{ route('register') }}">Sign up</a></p>
    </x-auth-card>
@endsection
