{{-- Average rating: ★ 8.4/10 12 ratings. Needs a title loaded with its rating average and count. --}}
@props(['title'])

@if ($title->averageRating())
    <p {{ $attributes->class('score') }}>
        <i class="fa-solid fa-star" aria-hidden="true"></i>
        <span class="visually-hidden">Average rating:</span>
        <strong>{{ $title->averageRating() }}</strong><span class="score-max">/10</span>
        <span class="score-count">{{ $title->ratings_count }} {{ Str::plural('rating', $title->ratings_count) }}</span>
    </p>
@else
    <p {{ $attributes->class('score is-empty') }}><i class="fa-regular fa-star" aria-hidden="true"></i> Not rated yet</p>
@endif
