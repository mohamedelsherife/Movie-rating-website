{{--
    Poster of a movie or series, always 2:3. <x-poster :title="$movie" />
    The monogram sits underneath, so it also shows when the image file is missing.
--}}
@props(['title', 'lazy' => true])

<div {{ $attributes->class('movie-poster') }} style="--hue: {{ ($title->id * 47 + ($title->getTable() === 'series' ? 200 : 0)) % 360 }}">
    <div class="poster-fallback" aria-hidden="true">
        <span class="poster-monogram">{{ Str::upper(Str::substr($title->title, 0, 1)) }}</span>
    </div>
    @if ($title->posterUrl())
        <img src="{{ $title->posterUrl() }}" alt="{{ $title->title }} poster" @if ($lazy) loading="lazy" @endif onerror="this.remove()">
    @endif
    {{ $slot }}
</div>
