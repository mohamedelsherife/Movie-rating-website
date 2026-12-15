@extends('layouts.user')

@section('title', 'My Profile')

@section('content')
    <section class="profile-card">
        <x-avatar :user="$user" class="profile-avatar" />
        <div class="profile-id">
            <h1 class="page-title">{{ $user->name }}</h1>
            <p class="profile-email">{{ $user->email }}</p>
            <p class="profile-since">Member since {{ $user->created_at->format('F Y') }}</p>

            <div class="avatar-actions">
                {{-- Uploads as soon as a file is chosen (public/js/user.js). --}}
                <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data" data-avatar-form>
                    @csrf
                    @method('PUT')
                    <input type="file" name="avatar" id="avatar" class="visually-hidden" accept=".jpg,.jpeg,.png,.webp"
                           data-max-bytes="{{ 2048 * 1024 }}" data-max-message="The picture may not be larger than 2 MB.">
                    <label for="avatar" class="btn btn-ghost btn-sm"><i class="fa-solid fa-camera" aria-hidden="true"></i><span>{{ $user->avatar ? 'Change picture' : 'Upload picture' }}</span></label>
                </form>

                @if ($user->avatar)
                    <form action="{{ route('profile.avatar.destroy') }}" method="POST"
                          data-confirm="Your {{ $user->google_avatar ? 'Google picture' : 'default avatar' }} will be shown instead."
                          data-confirm-title="Remove your profile picture?">
                        @csrf
                        @method('DELETE')
                        <x-button variant="ghost" size="sm" icon="trash-can">Remove</x-button>
                    </form>
                @endif
                <span class="field-hint">JPG, PNG or WEBP, up to 2 MB</span>
            </div>
            <p class="field-error" data-avatar-error role="alert" @unless ($errors->has('avatar')) hidden @endunless>
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <span>{{ $errors->first('avatar') }}</span>
            </p>
        </div>
        <div class="page-actions">
            <x-button :href="route('profile.edit')" icon="pen">Edit Profile</x-button>
            <x-button :href="route('profile.edit') . '#password-form'" variant="ghost" icon="key">Change Password</x-button>
        </div>
    </section>

    <section class="stats" aria-label="Your activity">
        <x-stat-card icon="star" :value="$user->ratings_count" :label="Str::plural('Rating', $user->ratings_count)" href="#ratings" />
        <x-stat-card icon="comment" :value="$user->comments_count" :label="Str::plural('Review', $user->comments_count)" href="#reviews" />
        <x-stat-card icon="heart" :value="$user->favorites_count" :label="Str::plural('Favorite', $user->favorites_count)" :href="route('favorites.index')" />
    </section>

    <div class="profile-lists">
        <section id="ratings">
            <h2 class="section-title">My ratings</h2>
            @forelse ($ratings as $rating)
                @php $title = $rating->title(); @endphp
                <a href="{{ $title->url() }}" class="activity">
                    <x-poster :title="$title" class="activity-poster" />
                    <span class="activity-main">
                        <strong>{{ $title->title }}</strong>
                        <small>{{ $title->typeLabel() }} · {{ $rating->updated_at->format('M j, Y') }}</small>
                    </span>
                    <span class="score"><i class="fa-solid fa-star" aria-hidden="true"></i> <strong>{{ $rating->score }}</strong><span class="score-max">/10</span></span>
                </a>
            @empty
                <x-empty-state icon="star" title="No ratings yet." class="is-compact">
                    <p>Scores you give will be listed here.</p>
                </x-empty-state>
            @endforelse
            <x-pagination :pages="$ratings" />
        </section>

        <section id="reviews">
            <h2 class="section-title">My reviews</h2>
            @forelse ($comments as $comment)
                @php $title = $comment->title(); @endphp
                <a href="{{ $title->url() }}#comments" class="activity">
                    <x-poster :title="$title" class="activity-poster" />
                    <span class="activity-main">
                        <strong>{{ $title->title }}</strong>
                        <small>{{ $title->typeLabel() }} · {{ $comment->created_at->format('M j, Y') }}</small>
                        <span class="activity-text">{{ $comment->body }}</span>
                    </span>
                </a>
            @empty
                <x-empty-state icon="comment" title="No reviews yet." class="is-compact">
                    <p>Comments you write will be listed here.</p>
                </x-empty-state>
            @endforelse
            <x-pagination :pages="$comments" />
        </section>
    </div>
@endsection
