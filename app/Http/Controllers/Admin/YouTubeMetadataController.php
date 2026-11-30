<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\YouTubeException;
use App\Http\Controllers\Controller;
use App\Services\YouTubeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class YouTubeMetadataController extends Controller
{
    public function __invoke(Request $request, YouTubeService $youtube): JsonResponse
    {
        $data = $request->validate(['youtube_url' => ['required', 'string', 'max:2048']]);
        try {
            return response()->json(['data' => $youtube->metadata($youtube->extractVideoId($data['youtube_url']))]);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (YouTubeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }
}
