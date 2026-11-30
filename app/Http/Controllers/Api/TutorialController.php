<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tutorial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TutorialController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'screen' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/D'],
            'platform' => ['sometimes', 'required', Rule::in(['web', 'app'])],
            'language' => ['sometimes', 'required', 'string', 'max:10', 'regex:/^[a-z]{2,3}(-[a-z0-9]{2,6})?$/D'],
        ]);

        $tutorials = Tutorial::publiclyListed()
            ->where('screen_key', $filters['screen'])
            ->where('platform', $filters['platform'] ?? 'app')
            ->when(isset($filters['language']), fn ($query) => $query->where('language', $filters['language']))
            ->orderBy('language')->orderBy('id')->get();

        return response()->json(['data' => $tutorials->map(fn (Tutorial $tutorial) => [
            'id' => $tutorial->id,
            'title' => $tutorial->title,
            'feature' => $tutorial->feature,
            'screen_key' => $tutorial->screen_key,
            'platform' => $tutorial->platform,
            'language' => $tutorial->language,
            'youtube_video_id' => $tutorial->youtube_video_id,
            'thumbnail_url' => $tutorial->thumbnail_url,
            'watch_url' => $tutorial->watchUrl(),
            'embed_url' => $tutorial->embedUrl(),
            'tutorial_url' => route('tutorials.show', $tutorial),
        ])]);
    }
}
