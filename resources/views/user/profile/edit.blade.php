@extends('layouts.user')

@section('title', 'Edit Profile')

@section('content')
    <a href="{{ route('profile.show') }}" class="back-link"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to my profile</a>

    <x-page-header eyebrow="Account" title="Edit Profile" subtitle="Update your details or choose a new password." />

    <div class="profile-forms">
        <form action="{{ route('profile.update') }}" method="POST" class="form-card" data-loading novalidate>
            @csrf
            @method('PUT')
            <h2 class="section-title">Profile information</h2>

            <div class="form-fields">
                <x-form.field label="Full name" for="name">
                    <x-form.input name="name" :value="$user->name" autocomplete="name" maxlength="255" required />
                </x-form.field>
                <x-form.field label="Email" for="email">
                    <x-form.input type="email" name="email" :value="$user->email" autocomplete="email" required />
                </x-form.field>
            </div>

            <div class="form-footer">
                <x-button icon="floppy-disk">Save changes</x-button>
            </div>
        </form>

        <form action="{{ route('profile.password') }}" method="POST" class="form-card" id="password-form" data-loading novalidate>
            @csrf
            @method('PUT')
            <h2 class="section-title">{{ $user->password ? 'Change password' : 'Set a password' }}</h2>

            <div class="form-fields">
                @if ($user->password)
                    <x-form.field label="Current password" for="current_password">
                        <x-form.password name="current_password" autocomplete="current-password" />
                    </x-form.field>
                @endif
                <x-form.field label="New password" for="password" hint="At least 8 characters">
                    <x-form.password name="password" autocomplete="new-password" />
                </x-form.field>
                <x-form.field label="Confirm new password" for="password_confirmation">
                    <x-form.password name="password_confirmation" autocomplete="new-password" />
                </x-form.field>
            </div>

            <div class="form-footer">
                <x-button icon="key">{{ $user->password ? 'Change password' : 'Set password' }}</x-button>
            </div>
        </form>
    </div>
@endsection
