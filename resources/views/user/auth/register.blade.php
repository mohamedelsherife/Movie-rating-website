@extends('layouts.user')

@section('title', 'Sign up')
@section('body-class', 'auth-page')

@section('content')
    <x-auth-card title="Create your account" subtitle="Rate, review and save the movies and series you watch." :posters="$posters">
        <form action="{{ route('register.submit') }}" method="POST" class="auth-form" data-loading novalidate>
            @csrf

            <x-form.field label="Full name" for="name">
                <x-form.input name="name" autocomplete="name" maxlength="255" autofocus required />
            </x-form.field>

            <x-form.field label="Email" for="email">
                <x-form.input type="email" name="email" placeholder="you@example.com" autocomplete="username" required />
            </x-form.field>

            <x-form.field label="Password" for="password" hint="At least 8 characters">
                <x-form.password name="password" autocomplete="new-password" />
            </x-form.field>

            <x-form.field label="Confirm password" for="password_confirmation">
                <x-form.password name="password_confirmation" autocomplete="new-password" />
            </x-form.field>

            <x-button icon="user-plus" class="auth-submit">Register</x-button>
        </form>

        <x-google-button>Sign up with Google</x-google-button>

        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </x-auth-card>
@endsection
