@props(['tutorial'])
<div class="ratio ratio-16x9 video-frame">
    <button type="button" class="video-trigger" data-embed-url="{{ $tutorial->embedUrl() }}" data-video-title="{{ $tutorial->title }}" aria-label="Play {{ $tutorial->title }}">
        <img src="{{ $tutorial->thumbnail_url }}" alt="" loading="lazy" width="480" height="270">
        <span class="play-label"><span aria-hidden="true">▶</span> Play tutorial</span>
    </button>
</div>
<noscript><p class="p-2 mb-0"><a href="{{ $tutorial->watchUrl() }}">Watch on YouTube</a></p></noscript>
