{{-- Login / sign up card in front of the dimmed poster wall (same look as the admin login). --}}
@props(['title', 'subtitle', 'posters'])

<div class="auth-wall" aria-hidden="true">
    @foreach ($posters as $movie)
        <img src="{{ $movie->posterUrl() }}" alt="" loading="lazy" onerror="this.remove()">
    @endforeach
</div>

<section class="auth-card">
    <h1 class="auth-title">{{ $title }}</h1>
    <p class="auth-sub">{{ $subtitle }}</p>

    {{ $slot }}
</section>
