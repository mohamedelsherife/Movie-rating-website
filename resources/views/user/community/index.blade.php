@extends('layouts.user')

@section('title', 'Community')
@section('description', 'The members who rate and review the most on CineRate.')

@php
    $podium = $users->onFirstPage() ? $users->take(3) : collect();
    $others = $users->skip($podium->count());
    $counts = fn ($user) => [
        ['film', $user->movie_ratings_count, Str::plural('movie rating', $user->movie_ratings_count)],
        ['tv', $user->series_ratings_count, Str::plural('series rating', $user->series_ratings_count)],
        ['comment', $user->comments_count, Str::plural('review', $user->comments_count)],
    ];
@endphp

@section('content')
    <x-page-header eyebrow="Community" title="Top Reviewers" subtitle="Every rating and every review counts as one point. The order follows what members do on CineRate." />

    @if ($users->isEmpty())
        <x-empty-state icon="users" title="Nobody here yet.">
            <p>Rate or review a title and you will be the first on the list.</p>
            <x-button :href="route('titles.index', 'movies')" icon="film">Browse movies</x-button>
        </x-empty-state>
    @endif

    @if ($podium->isNotEmpty())
        <ol class="podium" aria-label="Top {{ $podium->count() }}">
            @foreach ($podium as $user)
                <li class="podium-card is-{{ $user->activity_rank }}">
                    <span class="podium-face">
                        <x-avatar :user="$user" />
                        <span class="podium-rank"><span class="visually-hidden">Rank</span> {{ $user->activity_rank }}</span>
                    </span>
                    <h2 class="podium-name"><a href="{{ route('community.show', $user->id) }}" class="card-link">{{ $user->name }}</a></h2>
                    <x-demo-badge :user="$user" />
                    <p class="podium-total"><strong>{{ $user->activity_count }}</strong> {{ Str::plural('point', $user->activity_count) }}</p>
                    <ul class="member-counts">
                        @foreach ($counts($user) as [$icon, $value, $label])
                            <li><i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i> <strong>{{ $value }}</strong> {{ $label }}</li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ol>
    @endif

    @if ($others->isNotEmpty())
        <ol class="ranking" start="{{ $others->first()->activity_rank }}">
            @foreach ($others as $user)
                <li class="ranking-row">
                    <span class="ranking-rank"><span class="visually-hidden">Rank</span> {{ $user->activity_rank }}</span>
                    <x-avatar :user="$user" class="ranking-avatar" />
                    <div class="ranking-name">
                        <h2><a href="{{ route('community.show', $user->id) }}" class="card-link">{{ $user->name }}</a></h2>
                        <x-demo-badge :user="$user" />
                    </div>
                    <ul class="member-counts">
                        @foreach ($counts($user) as [$icon, $value, $label])
                            <li title="{{ $value }} {{ $label }}"><i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i> <strong>{{ $value }}</strong> <span>{{ $label }}</span></li>
                        @endforeach
                    </ul>
                    <p class="ranking-total"><strong>{{ $user->activity_count }}</strong> {{ Str::plural('point', $user->activity_count) }}</p>
                </li>
            @endforeach
        </ol>
    @endif

    <x-pagination :pages="$users" />
@endsection
