@extends('layouts.user')

@section('title', $title->title)
@if ($title->description)
    @section('description', Str::limit(Str::squish($title->description), 155))
@endif

@section('content')
    @php
        $type = $title->getTable();
        $isMovie = $type === 'movies';
        $member = auth('web')->user();
    @endphp

    @if ($title->posterUrl())
        <div class="backdrop backdrop-page" aria-hidden="true"><img src="{{ $title->posterUrl() }}" alt="" onerror="this.remove()"></div>
    @endif

    <a href="{{ route('titles.index', $type) }}" class="back-link"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ $isMovie ? 'All movies' : 'All TV series' }}</a>

    <article class="detail">
        <x-poster :title="$title" :lazy="false" class="detail-poster" />

        <div class="detail-info">
            <header data-enter>
                <p class="eyebrow">{{ $title->typeLabel() }}</p>
                <h1 class="page-title">{{ $title->title }}</h1>
            </header>

            <ul class="genre-list" aria-label="Genres">
                @foreach ($title->genres as $genre)
                    <li><a href="{{ route('titles.index', ['type' => $type, 'genre_id' => $genre->id]) }}" class="genre-pill">{{ $genre->name }}</a></li>
                @endforeach
            </ul>

            <p class="detail-text">{{ $title->description ?: 'No description has been added yet.' }}</p>

            <dl class="detail-facts">
                <div><dt>{{ $isMovie ? 'Release year' : 'Years' }}</dt><dd>{{ $title->yearsLabel() }}</dd></div>
                <div><dt>Director</dt><dd>{{ $title->director->name }}</dd></div>
                @unless ($isMovie)
                    <div><dt>Seasons</dt><dd>{{ $title->seasons }}</dd></div>
                    @if ($title->episodes)<div><dt>Episodes</dt><dd>{{ $title->episodes }}</dd></div>@endif
                @endunless
            </dl>

            <section class="rate-card" aria-labelledby="rating-heading">
                <div class="rate-summary">
                    <h2 class="rate-heading" id="rating-heading">Average rating</h2>
                    <p class="rate-average">
                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                        <strong>{{ $title->averageRating() ?? '–' }}</strong><span>/10</span>
                    </p>
                    <p class="rate-total">{{ $title->ratings_count }} {{ Str::plural('rating', $title->ratings_count) }}</p>
                </div>

                @if ($member)
                    <form action="{{ route('ratings.update', $title->routeParams()) }}" method="POST" class="rate-form" data-loading>
                        @csrf
                        @method('PUT')

                        <fieldset class="field">
                            <legend class="rate-heading">{{ $myScore ? "Your rating: {$myScore}/10" : 'Your rating' }}</legend>
                            <div class="rate-stars">
                                @for ($score = 1; $score <= 10; $score++)
                                    <label class="rate-star" title="{{ $score }}/10">
                                        <input type="radio" name="score" value="{{ $score }}" required @checked($myScore === $score)>
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        <span><span class="visually-hidden">Rate </span>{{ $score }}</span>
                                    </label>
                                @endfor
                            </div>
                        </fieldset>
                        @error('score')
                            <p class="field-error"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $message }}</p>
                        @enderror
                        <x-button size="sm" icon="star">{{ $myScore ? 'Update rating' : 'Save rating' }}</x-button>
                    </form>
                @else
                    <div class="rate-form">
                        <p class="rate-heading">Your rating</p>
                        <p class="rate-total">Log in to score this {{ $isMovie ? 'movie' : 'series' }} from 1 to 10.</p>
                        <x-button :href="route('login')" size="sm" icon="right-to-bracket">Log in to rate</x-button>
                    </div>
                @endif
            </section>

            @if ($isFavorite)
                <form action="{{ route('favorites.destroy', $title->routeParams()) }}" method="POST" class="detail-favorite" data-loading>
                    @csrf
                    @method('DELETE')
                    <p class="favorite-state"><i class="fa-solid fa-heart" aria-hidden="true"></i> In your favorites</p>
                    <x-button variant="ghost" icon="xmark">Remove from Favorites</x-button>
                </form>
            @elseif ($member)
                <form action="{{ route('favorites.store', $title->routeParams()) }}" method="POST" class="detail-favorite" data-loading>
                    @csrf
                    <x-button variant="ghost" icon="fa-regular fa-heart">Add to Favorites</x-button>
                </form>
            @else
                <div class="detail-favorite">
                    <x-button :href="route('login')" variant="ghost" icon="fa-regular fa-heart">Add to Favorites</x-button>
                </div>
            @endif
        </div>
    </article>

    <section class="comments" id="comments">
        <h2 class="section-title">Comments <span class="comments-count">{{ $comments->total() }}</span></h2>

        @if ($member)
            <form action="{{ route('comments.store', $title->routeParams()) }}" method="POST" class="comment-add" data-comment-add data-loading>
                @csrf
                <x-avatar :user="$member" class="comment-avatar" />
                <div class="comment-form">
                    <x-form.field for="body">
                        <x-form.textarea name="body" maxlength="2000" placeholder="Add a comment…" aria-label="Add a comment" required />
                    </x-form.field>
                    <div class="comment-form-actions">
                        <x-button type="reset" variant="ghost">Cancel</x-button>
                        <x-button icon="paper-plane">Post Comment</x-button>
                    </div>
                </div>
            </form>
        @else
            <div class="comment-add">
                <span class="nav-avatar comment-avatar" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                <p class="comments-login"><a href="{{ route('login') }}">Log in</a> or <a href="{{ route('register') }}">sign up</a> to add a comment.</p>
            </div>
        @endif

        <div class="comment-list">
            @forelse ($comments as $comment)
                <article class="comment" data-comment>
                    <x-avatar :user="$comment->user" class="comment-avatar" />

                    <div class="comment-main">
                        <header class="comment-head">
                            <h3 class="comment-author">{{ $comment->user->name }}</h3>
                            <x-demo-badge :user="$comment->user" />
                            @isset($scores[$comment->user_id])
                                <p class="comment-score">
                                    <i class="fa-solid fa-star" aria-hidden="true"></i><span class="visually-hidden">Rated</span> {{ $scores[$comment->user_id] }}/10
                                </p>
                            @endisset
                            <p class="comment-date">
                                <time datetime="{{ $comment->created_at->toIso8601String() }}" data-local>{{ $comment->created_at->format('M j, Y \a\t g:i A') }}</time>
                                <span data-comment-edited @unless ($comment->updated_at->gt($comment->created_at)) hidden @endunless>· edited</span>
                            </p>
                        </header>

                        <p class="comment-body" data-comment-body>{{ $comment->body }}</p>

                        @can('update', $comment)
                            <form action="{{ route('comments.update', $comment) }}" method="POST" class="comment-form" data-comment-form novalidate hidden>
                                @csrf
                                @method('PUT')
                                <textarea name="edit_body" class="input" maxlength="2000" aria-label="Edit your comment">{{ $comment->body }}</textarea>
                                <p class="field-error" data-comment-error role="alert" hidden>
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <span></span>
                                </p>
                                <div class="comment-form-actions">
                                    <x-button type="button" variant="ghost" size="sm" data-comment-cancel>Cancel</x-button>
                                    <x-button size="sm">Save</x-button>
                                </div>
                            </form>

                            <details class="menu" data-menu>
                                <summary class="menu-toggle" aria-label="Comment options" title="Comment options">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </summary>
                                <div class="menu-list">
                                    <button type="button" class="menu-item" data-menu-item data-comment-edit>
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit Comment
                                    </button>
                                    <form action="{{ route('comments.destroy', $comment) }}" method="POST"
                                          data-confirm="This removes your comment for good. You cannot undo it."
                                          data-confirm-title="Delete this comment?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="menu-item is-danger" data-menu-item>
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete Comment
                                        </button>
                                    </form>
                                </div>
                            </details>
                        @endcan
                    </div>
                </article>
            @empty
                <x-empty-state icon="comment" title="No comments yet." class="is-compact">
                    <p>Be the first to say what you thought of it.</p>
                </x-empty-state>
            @endforelse

            <x-pagination :pages="$comments" />
        </div>
    </section>
@endsection
