@extends('layouts.user')

@section('content')
    <section class="hero">
        {{-- Backdrop: the featured poster, blurred (decorative). --}}
        @if ($featured?->posterUrl())
            <div class="backdrop" aria-hidden="true"><img src="{{ $featured->posterUrl() }}" alt="" onerror="this.remove()"></div>
        @endif

        <div class="hero-welcome" data-enter>
            <p class="eyebrow">{{ auth('web')->check() ? 'Welcome back, ' . auth('web')->user()->name : 'Welcome to CineRate' }}</p>
            <h1 class="page-title hero-title">Find something worth watching.</h1>
            <p class="page-sub">See how movies and TV series are rated, add your own score and keep the ones you love.</p>
            <div class="page-actions">
                <x-button :href="route('titles.index', 'movies')" variant="ghost" icon="film">Browse movies</x-button>
                <x-button :href="route('titles.index', 'series')" variant="ghost" icon="tv">Browse TV series</x-button>
            </div>
        </div>

        @if ($featured)
            <article class="hero-featured">
                <x-poster :title="$featured" :lazy="false" />
                <div>
                    <p class="hero-label">Featured {{ $featured->getTable() === 'movies' ? 'movie' : 'series' }}</p>
                    <h2 class="hero-featured-title">{{ $featured->title }}</h2>
                    <p class="hero-meta">{{ $featured->yearsLabel() }} · {{ $featured->genres->pluck('name')->join(', ') }}</p>
                    <x-score :title="$featured" />
                    <p class="hero-text">{{ $featured->description ?: 'Directed by ' . $featured->director->name . '.' }}</p>
                    <x-button :href="$featured->url()" icon="circle-info">View Details</x-button>
                </div>
            </article>
        @endif
    </section>

    @foreach ([
        ['heading' => 'Top rated movies',    'titles' => $topMovies, 'type' => 'movies', 'icon' => 'film', 'empty' => 'No movie has been rated yet.'],
        ['heading' => 'Top rated TV series', 'titles' => $topSeries, 'type' => 'series', 'icon' => 'tv',   'empty' => 'No TV series has been rated yet.'],
    ] as $row)
        <section class="section">
            <div class="section-head">
                <h2 class="section-title">{{ $row['heading'] }}</h2>
                <a href="{{ route('titles.index', ['type' => $row['type'], 'sort' => 'rating']) }}" class="clear-link">View all <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>

            @if ($row['titles']->isEmpty())
                <x-empty-state :icon="$row['icon']" :title="$row['empty']" class="is-compact">
                    <p>Open one you have seen and give it the first score.</p>
                    <x-button :href="route('titles.index', $row['type'])" variant="ghost" icon="star">Rate a title</x-button>
                </x-empty-state>
            @else
                <div class="movie-grid">
                    @foreach ($row['titles'] as $title)
                        <x-title-card :title="$title" show-director />
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    @if ($recent->isNotEmpty())
        <section class="section">
            <h2 class="section-title">Recently added</h2>
            <div class="movie-grid">
                @foreach ($recent as $title)
                    <x-title-card :title="$title" show-director />
                @endforeach
            </div>
        </section>
    @endif
@endsection
