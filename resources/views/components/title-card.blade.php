{{--
    Movie or series card for the user side (the whole card is a link). Same parts as the admin cards
    (<x-movie-card>, <x-series-card>), with the rating in place of the buttons.
    Needs a title loaded with forCards(). The slot holds optional actions.
    show-director adds the director's name: load the director relationship too.
--}}
@props(['title', 'showDirector' => false])

@php $isSeries = $title->getTable() === 'series'; @endphp

<article {{ $attributes->class(['movie-card title-card', 'series-card' => $isSeries]) }}>
    <x-poster :title="$title">
        @if ($isSeries)
            <span class="type-chip" title="TV series"><i class="fa-solid fa-tv" aria-hidden="true"></i><span class="visually-hidden">TV series</span></span>
        @endif
        <span class="year-chip">{{ $title->yearsLabel() }}</span>
    </x-poster>

    <div class="movie-body">
        <h3 class="movie-title" title="{{ $title->title }}"><a href="{{ $title->url() }}" class="card-link">{{ $title->title }}</a></h3>

        @if ($showDirector)
            <p class="movie-director"><i class="fa-solid fa-video" aria-hidden="true"></i> {{ $title->director->name }}</p>
        @endif

        @if ($isSeries)
            <p class="series-meta">
                <span>{{ $title->seasons }} {{ Str::plural('season', $title->seasons) }}</span>
                @if ($title->episodes)
                    <span>{{ $title->episodes }} {{ Str::plural('episode', $title->episodes) }}</span>
                @endif
                <span class="status-dot {{ $title->isOngoing() ? 'is-ongoing' : 'is-ended' }}">
                    {{ $title->isOngoing() ? 'Ongoing' : 'Ended' }}
                </span>
            </p>
        @endif

        <ul class="genre-list" aria-label="Genres">
            @foreach ($title->genres as $genre)
                <li class="genre-pill">{{ $genre->name }}</li>
            @endforeach
        </ul>

        <x-score :title="$title" />
        {{ $slot }}
    </div>
</article>
