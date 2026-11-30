@extends('layouts.app')
@section('title', $tutorial->exists ? 'Edit tutorial' : 'Add tutorial')
@push('scripts')<script src="{{ asset('js/admin-tutorial.js') }}" defer></script>@endpush
@section('content')
<div class="detail-panel mx-auto">
    <a href="{{ route('admin.tutorials.index') }}" class="d-inline-block mb-3">Tutorial library</a>
    <h1 class="h2 mb-4">{{ $tutorial->exists ? 'Edit tutorial' : 'Add tutorial' }}</h1>
    <form method="post" action="{{ $tutorial->exists ? route('admin.tutorials.update', $tutorial) : route('admin.tutorials.store') }}" id="tutorial-form" data-metadata-url="{{ route('admin.youtube.metadata') }}">
        @csrf
        @if ($tutorial->exists)@method('PUT')@endif
        <section class="card card-body p-4 mb-4" aria-labelledby="video-heading">
            <h2 class="h5 mb-3" id="video-heading">Video details</h2>
            <label for="youtube_url" class="form-label">YouTube URL</label>
            <div class="d-flex flex-wrap gap-2">
                <input type="url" class="form-control flex-grow-1 @error('youtube_url') is-invalid @enderror" style="flex-basis: 75%" id="youtube_url" name="youtube_url" value="{{ old('youtube_url', $tutorial->exists ? $tutorial->watchUrl() : '') }}" required maxlength="2048" placeholder="https://www.youtube.com/watch?v=..." aria-describedby="metadata-status">
                <button type="button" id="fetch-metadata" class="btn btn-outline-primary">Fetch details</button>
            </div>
            @error('youtube_url')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            <p id="metadata-status" class="small text-secondary mt-2" role="status" aria-live="polite">Paste a link to retrieve its title and thumbnail automatically.</p>
            <label for="video-title" class="form-label">YouTube title</label>
            <input class="form-control mb-3" id="video-title" value="{{ $tutorial->title }}" readonly placeholder="Title appears here">
            <img id="thumbnail-preview" class="thumbnail-preview rounded" src="{{ $tutorial->thumbnail_url ?: '' }}" alt="YouTube thumbnail preview" @if (! $tutorial->thumbnail_url) hidden @endif>
            <p class="small text-secondary mt-3 mb-0">Video details are verified again when saving a new or changed video.</p>
        </section>
        <section class="card card-body p-4 mb-4" aria-labelledby="organize-heading">
            <h2 class="h5 mb-3" id="organize-heading">Organize this tutorial</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="feature" class="form-label">Feature / category</label>
                    <input class="form-control @error('feature') is-invalid @enderror" name="feature" id="feature" value="{{ old('feature', $tutorial->feature) }}" required maxlength="100" placeholder="Products">
                    @error('feature')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="screen_key" class="form-label">Screen key</label>
                    <input class="form-control @error('screen_key') is-invalid @enderror" name="screen_key" id="screen_key" value="{{ old('screen_key', $tutorial->screen_key) }}" required maxlength="100" pattern="[a-z][a-z0-9_]*" placeholder="add_product" aria-describedby="screen-help">
                    <div class="form-text" id="screen-help">Lowercase letters, numbers, and underscores.</div>
                    @error('screen_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="platform" class="form-label">Platform</label>
                    <select class="form-select" name="platform" id="platform" required>@foreach (['app' => 'App', 'web' => 'Web'] as $value => $label)<option value="{{ $value }}" @selected(old('platform', $tutorial->platform) === $value)>{{ $label }}</option>@endforeach</select>
                </div>
                <div class="col-md-4">
                    <label for="language" class="form-label">Language code</label>
                    <input class="form-control @error('language') is-invalid @enderror" name="language" id="language" value="{{ old('language', $tutorial->language) }}" required maxlength="10" placeholder="en" aria-describedby="language-help">
                    <div class="form-text" id="language-help">For example: en, hi, mr.</div>
                    @error('language')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Publication status</label>
                    <select class="form-select" name="status" id="status" required>@foreach (['draft' => 'Draft', 'published' => 'Published'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $tutorial->status) === $value)>{{ $label }}</option>@endforeach</select>
                </div>
                <div class="col-12">
                    <label for="replaces_id" class="form-label">Replaces an older tutorial <span class="text-secondary">(optional)</span></label>
                    <select class="form-select @error('replaces_id') is-invalid @enderror" name="replaces_id" id="replaces_id" aria-describedby="replacement-help">
                        <option value="">Does not replace another tutorial</option>
                        @foreach ($candidates as $candidate)<option value="{{ $candidate->id }}" @selected((string) old('replaces_id', $tutorial->replaces_id) === (string) $candidate->id)>#{{ $candidate->id }} · {{ $candidate->title }} · {{ $candidate->screen_key }} / {{ $candidate->platform }} / {{ $candidate->language }}</option>@endforeach
                    </select>
                    @error('replaces_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text" id="replacement-help">Both tutorials must share a feature, screen, platform, and language. Publishing activates redirects from the older tutorial. Unpublishing pauses that link.</div>
                </div>
            </div>
        </section>
        <div class="d-flex gap-3 align-items-center"><button class="btn btn-primary" id="save-tutorial">Save tutorial</button><a href="{{ route('admin.tutorials.index') }}">Cancel</a></div>
    </form>
</div>
@endsection
