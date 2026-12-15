{{--
    Movie or series card for the user side (the whole card is a link).
    Needs a title loaded with forCards(). The slot holds optional actions.
--}}
@props(['title'])

@php $genres = $title->genres->pluck('name')->join(', '); @endphp

<article {{ $attributes->class('movie-card title-card') }}>
    <x-poster :title="$title">
        @if ($title->getTable() === 'series')
            <span class="type-chip" title="TV series"><i class="fa-solid fa-tv" aria-hidden="true"></i><span class="visually-hidden">TV series</span></span>
        @endif
    </x-poster>

    <div class="movie-body">
        <h3 class="movie-title" title="{{ $title->title }}"><a href="{{ $title->url() }}" class="card-link">{{ $title->title }}</a></h3>
        <p class="movie-director">{{ $title->yearsLabel() }}</p>
        <p class="movie-director" title="{{ $genres }}">{{ $genres }}</p>
        <x-score :title="$title" />
        {{ $slot }}
    </div>
</article>
