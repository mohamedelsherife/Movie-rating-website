{{--
    Ratings and reviews of one user, side by side (My Profile and the public profile).
    <x-activity-lists :ratings="$ratings" :comments="$comments" mine />
--}}
@props(['ratings', 'comments', 'mine' => false])

<div class="profile-lists">
    <section id="ratings">
        <h2 class="section-title">{{ $mine ? 'My ratings' : 'Ratings' }}</h2>
        @forelse ($ratings as $rating)
            @php $title = $rating->title(); @endphp
            <a href="{{ $title->url() }}" class="activity">
                <x-poster :title="$title" class="activity-poster" />
                <span class="activity-main">
                    <strong>{{ $title->title }}</strong>
                    <small>{{ $title->typeLabel() }} · {{ $rating->updated_at->format('M j, Y') }}</small>
                </span>
                <span class="score"><i class="fa-solid fa-star" aria-hidden="true"></i> <strong>{{ $rating->score }}</strong><span class="score-max">/10</span></span>
            </a>
        @empty
            <x-empty-state icon="star" title="No ratings yet." class="is-compact">
                <p>{{ $mine ? 'Scores you give will be listed here.' : 'This member has only written reviews so far.' }}</p>
            </x-empty-state>
        @endforelse
        <x-pagination :pages="$ratings" />
    </section>

    <section id="reviews">
        <h2 class="section-title">{{ $mine ? 'My reviews' : 'Reviews' }}</h2>
        @forelse ($comments as $comment)
            @php $title = $comment->title(); @endphp
            <a href="{{ $title->url() }}#comments" class="activity">
                <x-poster :title="$title" class="activity-poster" />
                <span class="activity-main">
                    <strong>{{ $title->title }}</strong>
                    <small>{{ $title->typeLabel() }} · {{ $comment->created_at->format('M j, Y') }}</small>
                    <span class="activity-text">{{ $comment->body }}</span>
                </span>
            </a>
        @empty
            <x-empty-state icon="comment" title="No reviews yet." class="is-compact">
                <p>{{ $mine ? 'Comments you write will be listed here.' : 'This member has only given ratings so far.' }}</p>
            </x-empty-state>
        @endforelse
        <x-pagination :pages="$comments" />
    </section>
</div>
