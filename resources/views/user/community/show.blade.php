@extends('layouts.user')

@section('title', $user->name)
@section('description', 'Ratings and reviews by ' . $user->name . ' on CineRate.')

@section('content')
    <a href="{{ route('community.index') }}" class="back-link"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Community</a>

    <section class="profile-card">
        <x-avatar :user="$user" class="profile-avatar" />
        <div class="profile-id">
            <h1 class="page-title">{{ $user->name }} <x-demo-badge :user="$user" /></h1>
            <p class="profile-email">Ranked #{{ $user->activity_rank }} in the community</p>
            <p class="profile-since">Member since {{ $user->created_at->format('F Y') }}</p>
        </div>
    </section>

    <section class="stats" aria-label="Activity">
        <x-stat-card icon="film" :value="$user->movie_ratings_count" :label="Str::plural('Movie rating', $user->movie_ratings_count)" href="#ratings" />
        <x-stat-card icon="tv" :value="$user->series_ratings_count" :label="Str::plural('Series rating', $user->series_ratings_count)" href="#ratings" />
        <x-stat-card icon="comment" :value="$user->comments_count" :label="Str::plural('Review', $user->comments_count)" href="#reviews" />
    </section>

    <x-activity-lists :ratings="$ratings" :comments="$comments" />
@endsection
