@extends('layouts.app')

@section('title', 'Comments')

@section('content')
    <x-page-header eyebrow="Moderation" title="Comments" subtitle="Everything users wrote about the movies and TV series. Delete what does not belong here." />

    <nav class="segmented" aria-label="Filter by content type">
        @foreach ($types as $key => $label)
            <a href="{{ route('admin.comments.index', $key === 'all' ? [] : ['type' => $key]) }}"
               class="segment {{ $type === $key ? 'is-active' : '' }}"
               @if ($type === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($comments->isEmpty())
        <x-empty-state icon="comment" title="No comments yet.">
            <p>Comments will appear here as soon as users write them.</p>
        </x-empty-state>
    @else
        <p class="results-count moderation-count"><strong>{{ $comments->total() }}</strong> {{ Str::plural('comment', $comments->total()) }}</p>

        <div class="moderation-list">
            @foreach ($comments as $comment)
                @php $title = $comment->title(); @endphp
                <article class="moderation-item">
                    <x-avatar :user="$comment->user" />

                    <div class="moderation-main">
                        <h2 class="moderation-author">{{ $comment->user->name }} <span>{{ $comment->user->email }}</span></h2>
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
@endsection
