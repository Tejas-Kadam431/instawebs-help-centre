@extends('layouts.app')
@section('content')
<div class="mb-4">
    <p class="eyebrow">Learn at your own pace</p>
    <h1 class="display-6 fw-semibold">How can we help?</h1>
    <p class="text-secondary lead">Find a short video to guide your next step.</p>
</div>
<form action="{{ route('help.index') }}" method="get" class="card card-body mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-6">
            <label for="q" class="form-label">Search tutorials</label>
            <input type="search" class="form-control" id="q" name="q" value="{{ request('q') }}" placeholder="Search by title or feature" maxlength="200">
        </div>
        <div class="col-md-4">
            <label for="feature" class="form-label">Category</label>
            <select name="feature" id="feature" class="form-select">
                <option value="">All categories</option>
                @foreach ($features as $feature)<option value="{{ $feature }}" @selected(request('feature') === $feature)>{{ $feature }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Find tutorials</button></div>
    </div>
</form>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">{{ $tutorials->total() }} {{ Str::plural('tutorial', $tutorials->total()) }}</h2>
    @if (request()->filled('q') || request()->filled('feature'))<a href="{{ route('help.index') }}">Clear filters</a>@endif
</div>
<div class="row g-4">
    @forelse ($tutorials as $tutorial)
        <div class="col-sm-6 col-lg-4">
            <article class="card h-100 overflow-hidden">
                <x-player :tutorial="$tutorial" />
                <div class="card-body">
                    <p class="eyebrow mb-2">{{ $tutorial->feature }}</p>
                    <h3 class="h5"><a class="tutorial-title" href="{{ route('tutorials.show', $tutorial) }}">{{ $tutorial->title }}</a></h3>
                    <p class="small text-secondary mb-0">{{ ucfirst($tutorial->platform) }} · <span lang="{{ $tutorial->language }}">{{ strtoupper($tutorial->language) }}</span></p>
                </div>
            </article>
        </div>
    @empty
        <div class="col-12"><div class="empty-state">
            <h3 class="h5">No tutorials found</h3>
            <p class="text-secondary mb-0">Try another search or category. New guides will appear here when published.</p>
        </div></div>
    @endforelse
</div>
<div class="mt-4">{{ $tutorials->links() }}</div>
@endsection
