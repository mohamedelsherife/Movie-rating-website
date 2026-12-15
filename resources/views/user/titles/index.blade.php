@extends('layouts.user')

@section('title', $type === 'movies' ? 'Movies' : 'TV Series')

@section('content')
    @php
        $isMovies = $type === 'movies';

        // Query string without empty filters; "newest" is the default sorting.
        $filters = array_filter([
            'search' => $search, 'genre_id' => $genreId, 'year' => $year,
            'sort' => $sort === 'newest' ? null : $sort,
        ]);
        $link = fn (array $query) => route('titles.index', ['type' => $type] + array_filter($query));

        // Each active filter becomes a removable chip (the link drops only that filter).
        $chips = collect([
            ['param' => 'search',   'icon' => 'magnifying-glass', 'label' => $search !== '' ? "“{$search}”" : null],
            ['param' => 'genre_id', 'icon' => 'masks-theater',    'label' => $genres->firstWhere('id', $genreId)?->name ?? ($genreId ? 'Unknown genre' : null)],
            ['param' => 'year',     'icon' => 'calendar',         'label' => $year],
        ])->filter(fn ($chip) => filled($chip['label']));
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
                <a href="{{ $link(Arr::only($filters, 'sort')) }}" class="clear-link"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset all</a>
            </div>
        @endif

        <nav class="segmented sort-switch" aria-label="Sort by">
            @foreach ($sorts as $key => $label)
                <a href="{{ $link(['sort' => $key === 'newest' ? null : $key] + $filters) }}"
                   class="segment {{ $sort === $key ? 'is-active' : '' }}"
                   @if ($sort === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <div class="results" data-results>
        @if ($titles->isEmpty() && $chips->isNotEmpty())
            <x-empty-state icon="magnifying-glass" title="Nothing found.">
                <p>No title matches this combination of filters. Try removing one of them.</p>
                <x-button :href="route('titles.index', $type)" variant="ghost" icon="rotate-left">Reset filters</x-button>
            </x-empty-state>
        @elseif ($titles->isEmpty())
            <x-empty-state :icon="$isMovies ? 'film' : 'tv'" title="Nothing here yet.">
                <p>New titles will appear here as soon as they are added.</p>
            </x-empty-state>
        @else
            <div class="movie-grid">
                @foreach ($titles as $title)
                    <x-title-card :title="$title" />
                @endforeach
            </div>
            <x-pagination :pages="$titles" />
        @endif
    </div>
@endsection
