@extends('layouts.app')
@section('title', $tutorial->title)
@section('content')
<div class="detail-panel mx-auto">
    <a href="{{ route('help.index') }}" class="d-inline-block mb-4">All tutorials</a>
    <p class="eyebrow">{{ $tutorial->feature }} · {{ ucfirst($tutorial->platform) }} · {{ strtoupper($tutorial->language) }}</p>
    <h1 class="h2 mb-4">{{ $tutorial->title }}</h1>
    @if ($tutorial->health_status === 'unavailable')
        <div class="empty-state" role="status">
            <h2 class="h4">This tutorial is currently unavailable</h2>
            <p class="text-secondary mb-0">The video may have been removed, made private, or restricted. Please check back later or browse another tutorial.</p>
        </div>
    @else
        <div class="card overflow-hidden"><x-player :tutorial="$tutorial" /></div>
        <p class="text-secondary small mt-3">Having trouble playing the video? <a href="{{ $tutorial->watchUrl() }}" target="_blank" rel="noopener noreferrer">Open on YouTube</a>.</p>
    @endif
</div>
@endsection
