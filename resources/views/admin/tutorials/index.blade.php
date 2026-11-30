@extends('layouts.app')
@section('title', 'Manage tutorials')
@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div><p class="eyebrow">Administration</p><h1 class="h2 mb-1">Tutorial library</h1><p class="text-secondary mb-0">Manage published guides, drafts, and their history.</p></div>
    <a href="{{ route('admin.tutorials.create') }}" class="btn btn-primary">Add tutorial</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <caption class="visually-hidden">All tutorials, publication status, replacement links, and video health</caption>
            <thead><tr><th scope="col">Tutorial</th><th scope="col">Audience</th><th scope="col">Publication</th><th scope="col">Video health</th><th scope="col">History</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            @forelse ($tutorials as $tutorial)
                <tr>
                    <td class="tutorial-cell"><span class="fw-semibold">{{ $tutorial->title }}</span><div class="small text-secondary">{{ $tutorial->feature }} · {{ $tutorial->screen_key }}</div><div class="small text-secondary">#{{ $tutorial->id }}</div></td>
                    <td>{{ ucfirst($tutorial->platform) }}<div class="small text-secondary">{{ strtoupper($tutorial->language) }}</div></td>
                    <td><span class="badge {{ $tutorial->status === 'published' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($tutorial->status) }}</span></td>
                    <td><span class="badge {{ match($tutorial->health_status) { 'available' => 'text-bg-success', 'unavailable' => 'text-bg-danger', default => 'text-bg-secondary' } }}">{{ ucfirst($tutorial->health_status) }}</span><div class="small text-secondary mt-1">Last checked: {{ $tutorial->last_checked_at ? $tutorial->last_checked_at->format('d M Y, H:i').' UTC' : 'Never' }}</div></td>
                    <td class="small">
                        @if ($tutorial->replacement)
                            <div>{{ $tutorial->replacement->status === 'published' ? 'Superseded by' : 'Draft successor' }} <a href="{{ route('admin.tutorials.edit', $tutorial->replacement) }}">#{{ $tutorial->replacement->id }}</a></div>
                        @endif
                        @if ($tutorial->replaces_id)<div>Replaces <a href="{{ route('admin.tutorials.edit', $tutorial->replaces_id) }}">#{{ $tutorial->replaces_id }}</a></div>@endif
                        @if (! $tutorial->replacement && ! $tutorial->replaces_id)<span class="text-secondary">Original</span>@endif
                    </td>
                    <td class="text-nowrap"><a href="{{ route('admin.tutorials.edit', $tutorial) }}" class="btn btn-outline-primary btn-sm" aria-label="Edit {{ $tutorial->title }}">Edit</a>
                        @if ($tutorial->status === 'published')<a href="{{ route('tutorials.show', $tutorial) }}" class="btn btn-link btn-sm">View</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-5 text-center"><h2 class="h5">Your library is ready</h2><p class="text-secondary mb-0">Add a YouTube tutorial to get started.</p></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="small text-secondary mt-3">Last checked is the latest successful API check, including checks that found a video unavailable. Failed requests preserve the previous result.</p>
{{ $tutorials->links() }}
@endsection
