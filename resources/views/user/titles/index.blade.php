@extends('layouts.user')

@section('title', $type === 'movies' ? 'Movies' : 'TV Series')

@section('content')
    @php
        $isMovies = $type === 'movies';

        // Query string without empty filters; "newest" is the default sorting.
        $filters = array_filter([
            'search' => $search, 'genre_id' => $genreId, 'year' => $year,
            'director_id' => $directorId, 'rating' => $rating,
            'sort' => $sort === 'newest' ? null : $sort,
        ]);
        $link = fn (array $query) => route('titles.index', ['type' => $type] + array_filter($query));

        // Each active filter becomes a removable chip (the link drops only that filter).
        $chips = collect([
            ['param' => 'search',   'icon' => 'magnifying-glass', 'label' => $search !== '' ? "“{$search}”" : null],
            ['param' => 'genre_id', 'icon' => 'masks-theater',    'label' => $genres->firstWhere('id', $genreId)?->name ?? ($genreId ? 'Unknown genre' : null)],
            ['param' => 'year',     'icon' => 'calendar',         'label' => $year],
            ['param' => 'director_id', 'icon' => 'video',         'label' => $directors->firstWhere('id', $directorId)?->name ?? ($directorId ? 'Unknown director' : null)],
            ['param' => 'rating',   'icon' => 'star',             'label' => $ratings[$rating]['name'] ?? null],
        ])->filter(fn ($chip) => filled($chip['label']));

        // "Highest" and "Lowest" are orders themselves, so choosing a sorting replaces them.
        $sortFilters = in_array($rating, ['highest', 'lowest'], true) ? Arr::except($filters, 'rating') : $filters;
        $activeSort = $rating === 'highest' ? 'rating' : $sort;
    @endphp

    <x-page-header eyebrow="Browse" :title="$isMovies ? 'Movies' : 'TV Series'"
                   subtitle="Every {{ $isMovies ? 'movie' : 'TV series' }} in the catalogue, rated by CineRate members." />

    <form action="{{ route('titles.index', $type) }}" method="GET" class="toolbar toolbar-browse" role="search" data-loading>
        <x-search-input name="search" :value="$search" placeholder="Search by title…"
                        class="toolbar-search" aria-label="Search by title" />

        <x-combobox name="genre_id" :options="$genres" :value="$genreId"
                    placeholder="Any genre" icon="masks-theater" autosubmit aria-label="Filter by genre"
                    empty-text="No matching genre" />

        <x-combobox name="year" :options="$years" :value="$year"
                    placeholder="Any year" icon="calendar" autosubmit inputmode="numeric"
                    aria-label="Filter by release year" empty-text="Nothing from that year" />

        <x-combobox name="director_id" :options="$directors" :value="$directorId"
                    placeholder="Any director" icon="video" autosubmit aria-label="Filter by director"
                    empty-text="No director with that name" />

        <x-combobox name="rating" :options="$ratings" :value="$rating"
                    placeholder="Any rating" icon="star" autosubmit aria-label="Filter by rating"
                    empty-text="No matching rating" />

        @if (isset($filters['sort']))
            <input type="hidden" name="sort" value="{{ $sort }}">
        @endif

        <x-button icon="magnifying-glass" class="toolbar-submit">Search</x-button>
    </form>

    <div class="results-bar">
        <span class="results-count">
            <strong>{{ $titles->total() }}</strong> {{ $isMovies ? Str::plural('movie', $titles->total()) : 'TV series' }}
        </span>

        @if ($chips->isNotEmpty())
            <div class="active-filters">
                @foreach ($chips as $chip)
                    <a href="{{ $link(Arr::except($filters, $chip['param'])) }}" class="filter-chip" title="Remove this filter">
                        <i class="fa-solid fa-{{ $chip['icon'] }}" aria-hidden="true"></i>
                        {{ $chip['label'] }}
                        <i class="fa-solid fa-xmark chip-x" aria-hidden="true"></i>
                    </a>
                @endforeach
                <a href="{{ route('titles.index', $type) }}" class="clear-link"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Clear filters</a>
            </div>
        @endif

        <nav class="segmented sort-switch" aria-label="Sort by">
            @foreach ($sorts as $key => $label)
                <a href="{{ $link(['sort' => $key === 'newest' ? null : $key] + $sortFilters) }}"
                   class="segment {{ $activeSort === $key ? 'is-active' : '' }}"
                   @if ($activeSort === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <div class="results" data-results>
        @if ($titles->isEmpty() && $chips->isNotEmpty())
            <x-empty-state icon="magnifying-glass" title="Nothing found.">
                <p>No title matches this combination of filters. Try removing one of them.</p>
                <x-button :href="route('titles.index', $type)" variant="ghost" icon="rotate-left">Clear filters</x-button>
            </x-empty-state>
        @elseif ($titles->isEmpty())
            <x-empty-state :icon="$isMovies ? 'film' : 'tv'" title="Nothing here yet.">
                <p>New titles will appear here as soon as they are added.</p>
            </x-empty-state>
        @else
            <div class="movie-grid">
                @foreach ($titles as $title)
                    <x-title-card :title="$title" show-director />
                @endforeach
            </div>
            <x-pagination :pages="$titles" />
        @endif
    </div>
@endsection
