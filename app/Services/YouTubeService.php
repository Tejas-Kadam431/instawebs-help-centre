<?php

namespace App\Services;

use App\Exceptions\YouTubeException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class YouTubeService
{
    public function extractVideoId(string $url): string
    {
        $parts = parse_url(trim($url));
        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new InvalidArgumentException('Enter a valid YouTube video URL.');
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $id = null;

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            if (preg_match('~^/([A-Za-z0-9_-]{11})/?$~D', $path, $matches)) {
                $id = $matches[1];
            }
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            } elseif (preg_match('~^/(?:shorts|embed|live)/([A-Za-z0-9_-]{11})/?$~D', $path, $matches)) {
                $id = $matches[1];
            }
        }

        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) {
            throw new InvalidArgumentException('Use a YouTube watch, short, embed, live, or youtu.be video link.');
        }

        return $id;
    }

    public function metadata(string $id): array
    {
        $video = $this->videos([$id])[$id] ?? null;
        if (! $video || ! $video['available']) {
            throw new YouTubeException('This video is missing, private, or cannot be embedded. Choose another video.');
        }

        return $video;
    }

    // A successful empty response means missing videos; a failed request proves nothing.
    public function videos(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        if ($ids === [] || count($ids) > 50) {
            throw new InvalidArgumentException('Check between 1 and 50 video IDs at a time.');
        }

        $key = config('services.youtube.key');
        if (! is_string($key) || $key === '') {
            throw new YouTubeException('YouTube is not configured. Ask the administrator to set the API key.');
        }

        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(15)
                ->get('https://www.googleapis.com/youtube/v3/videos', [
                    'key' => $key,
                    'part' => 'snippet,status',
                    'id' => implode(',', $ids),
                    'maxResults' => 50,
                ]);
        } catch (ConnectionException) {
            throw new YouTubeException('YouTube could not be reached. Please try again later.');
        }

        if (! $response->successful()) {
            throw new YouTubeException($response->status() === 403
                ? 'YouTube denied the request. Check the API configuration or quota, then try again.'
                : 'YouTube is temporarily unavailable. Please try again later.');
        }

        $body = $response->json();
        if (! is_array($body) || ! isset($body['items']) || ! is_array($body['items'])
            || ! array_is_list($body['items']) || isset($body['error'])) {
            throw new YouTubeException('YouTube returned an invalid response. Please try again later.');
        }

        $videos = [];
        foreach ($body['items'] as $item) {
            $id = $item['id'] ?? null;
            $privacy = $item['status']['privacyStatus'] ?? null;
            $embeddable = $item['status']['embeddable'] ?? null;
            $title = $item['snippet']['title'] ?? null;
            if (! is_string($id) || ! in_array($id, $ids, true) || isset($videos[$id])
                || ! in_array($privacy, ['public', 'unlisted', 'private'], true)
                || ! is_bool($embeddable) || ! is_string($title) || trim($title) === '') {
                throw new YouTubeException('YouTube returned incomplete video information. Please try again later.');
            }

            $thumbnail = null;
            foreach (['standard', 'high', 'medium', 'default', 'maxres'] as $size) {
                $candidate = $item['snippet']['thumbnails'][$size]['url'] ?? null;
                if (is_string($candidate) && strlen($candidate) <= 2048
                    && filter_var($candidate, FILTER_VALIDATE_URL)
                    && parse_url($candidate, PHP_URL_SCHEME) === 'https') {
                    $thumbnail = $candidate;
                    break;
                }
            }
            if ($thumbnail === null) {
                throw new YouTubeException('YouTube returned no usable thumbnail. Please try again later.');
            }

            $videos[$id] = [
                'youtube_video_id' => $id,
                'title' => mb_substr($title, 0, 255),
                'thumbnail_url' => $thumbnail,
                'available' => $privacy !== 'private' && $embeddable
                    && ! in_array($item['status']['uploadStatus'] ?? '', ['failed', 'rejected', 'deleted'], true),
            ];
        }

        return $videos;
    }
}
