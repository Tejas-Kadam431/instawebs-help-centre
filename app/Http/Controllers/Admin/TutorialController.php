<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\YouTubeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\TutorialRequest;
use App\Models\Tutorial;
use App\Services\YouTubeService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class TutorialController extends Controller
{
    public function index(): View
    {
        return view('admin.tutorials.index', [
            'tutorials' => Tutorial::with(['replacement', 'replaces'])->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Tutorial(['platform' => 'app', 'language' => 'en', 'status' => 'draft']));
    }

    public function edit(Tutorial $tutorial): View
    {
        return $this->form($tutorial);
    }

    private function form(Tutorial $tutorial): View
    {
        return view('admin.tutorials.form', [
            'tutorial' => $tutorial,
            'candidates' => Tutorial::whereKeyNot($tutorial->id ?? 0)->orderBy('title')->get(),
        ]);
    }

    public function store(TutorialRequest $request, YouTubeService $youtube): RedirectResponse
    {
        return $this->save($request, $youtube, new Tutorial);
    }

    public function update(TutorialRequest $request, Tutorial $tutorial, YouTubeService $youtube): RedirectResponse
    {
        return $this->save($request, $youtube, $tutorial);
    }

    private function save(TutorialRequest $request, YouTubeService $youtube, Tutorial $tutorial): RedirectResponse
    {
        $data = $request->validated();
        try {
            $id = $youtube->extractVideoId($data['youtube_url']);
            if (! $tutorial->exists || $id !== $tutorial->youtube_video_id) {
                $video = $youtube->metadata($id);
                $data = array_merge($data, [
                    'youtube_video_id' => $id,
                    'title' => $video['title'],
                    'thumbnail_url' => $video['thumbnail_url'],
                    'health_status' => 'available',
                    'last_checked_at' => now(),
                ]);
            }
        } catch (InvalidArgumentException|YouTubeException $exception) {
            throw ValidationException::withMessages(['youtube_url' => $exception->getMessage()]);
        }
        unset($data['youtube_url']);

        try {
            DB::transaction(function () use ($tutorial, $data): void {
                // This small catalogue is locked while validating links to prevent concurrent cycles.
                Tutorial::orderBy('id')->lockForUpdate()->get();
                if ($tutorial->exists) {
                    $tutorial->refresh();
                }
                $tutorial->fill($data);
                $tutorial->validateReplacement();
                $tutorial->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['replaces_id' => 'That tutorial already has a replacement.']);
        }

        return redirect()->route('admin.tutorials.index')->with('success', 'Tutorial saved.');
    }
}
