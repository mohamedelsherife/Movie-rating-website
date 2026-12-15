@extends('layouts.user')

@section('title', 'My Favorites')

@section('content')
    <x-page-header eyebrow="Your list" title="My Favorites" subtitle="Movies and TV series you saved. Only you can see this list." />

    @if ($favorites->isEmpty())
        <x-empty-state icon="heart" title="No favorites yet.">
            <p>Open a movie or series and choose “Add to Favorites” to save it here.</p>
            <x-button :href="route('titles.index', 'movies')" icon="film">Browse movies</x-button>
        </x-empty-state>
    @else
        <p class="results-count list-count"><strong>{{ $favorites->total() }}</strong> {{ Str::plural('title', $favorites->total()) }}</p>

        <div class="movie-grid">
            @foreach ($favorites as $favorite)
                @php $title = $favorite->title(); @endphp
                <x-title-card :title="$title">
                    <form action="{{ route('favorites.destroy', $title->routeParams()) }}" method="POST" class="card-action" data-loading>
                        @csrf
                        @method('DELETE')
                        <x-button variant="ghost" size="sm" icon="xmark" aria-label="Remove {{ $title->title }} from favorites">Remove</x-button>
                    </form>
                </x-title-card>
            @endforeach
        </div>
        <x-pagination :pages="$favorites" />
    @endif
@endsection
