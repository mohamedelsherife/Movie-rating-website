@extends('layouts.app')

@section('title', 'Comments')

@section('content')
    @php
        // Added to links so they keep the selected type.
        $typeQuery = $type === 'all' ? [] : ['type' => $type];
        $noMatchTitle = 'No comments match "' . $search . '"';
    @endphp

    <x-page-header eyebrow="Moderation" title="Comments" subtitle="Everything users wrote about the movies and TV series. Delete what does not belong here." />

    <form action="{{ route('admin.comments.index') }}" method="GET" class="toolbar toolbar-single" role="search" data-loading>
        <x-search-input name="q" :value="$search" placeholder="Search comments, users or titles..."
                        class="toolbar-search" aria-label="Search comments, users or titles" />

        {{-- "All types" is the placeholder, so nothing is selected when there is no type filter. --}}
        <x-combobox name="type" :options="$types" :value="$type === 'all' ? null : $type"
                    placeholder="All types" icon="film" autosubmit aria-label="Filter by type"
                    empty-text="No matching type" />

        <x-button icon="magnifying-glass" class="toolbar-submit">Search</x-button>
    </form>

    <div class="results-bar">
        <span class="results-count moderation-count">
            <strong>{{ $comments->total() }}</strong> {{ Str::plural('comment', $comments->total()) }}
            @if ($search !== '')
                for "{{ $search }}"
                <a href="{{ route('admin.comments.index', $typeQuery) }}" class="clear-link" title="Clear search" aria-label="Clear search"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
            @endif
        </span>
    </div>

    <div class="results" data-results>
        @if ($comments->isEmpty() && $search !== '')
            <x-empty-state icon="magnifying-glass" :title="$noMatchTitle">
                <x-button :href="route('admin.comments.index', $typeQuery)" variant="ghost" icon="xmark">Clear search</x-button>
            </x-empty-state>
        @elseif ($comments->isEmpty())
            <x-empty-state icon="comment" title="No comments yet.">
                <p>Comments will appear here as soon as users write them.</p>
            </x-empty-state>
        @else
            <div class="moderation-list">
                @foreach ($comments as $comment)
                    @php $title = $comment->title(); @endphp
                    <article class="moderation-item">
                        <x-avatar :user="$comment->user" />

                        <div class="moderation-main">
                            <h2 class="moderation-author">
                                <a href="{{ route('admin.comments.index', $typeQuery + ['q' => $comment->user->email]) }}">{{ $comment->user->name }}</a>
                                <span>{{ $comment->user->email }}</span>
                            </h2>
                            <p class="moderation-meta">
                                {{ $title->typeLabel() }}: <a href="{{ $title->url() }}#comments">{{ $title->title }}</a>
                                · <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('M j, Y') }}</time>
                            </p>
                            <p class="moderation-body">{{ $comment->body }}</p>
                        </div>

                        @can('delete', $comment)
                            <form action="{{ route('admin.comments.destroy', $comment) }}" method="POST"
                                  data-confirm="The comment by {{ $comment->user->name }} on “{{ $title->title }}” will be permanently removed."
                                  data-confirm-title="Delete this comment?">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger-soft" size="sm" icon="trash-can">Delete</x-button>
                            </form>
                        @endcan
                    </article>
                @endforeach
            </div>

            <x-pagination :pages="$comments" />
        @endif
    </div>
@endsection
