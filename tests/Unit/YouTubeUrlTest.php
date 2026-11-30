<?php

namespace Tests\Unit;

use App\Services\YouTubeService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class YouTubeUrlTest extends TestCase
{
    #[DataProvider('validUrls')]
    public function test_extracts_supported_video_urls(string $url): void
    {
        $this->assertSame('dQw4w9WgXcQ', (new YouTubeService)->extractVideoId($url));
    }

    public static function validUrls(): array
    {
        return array_map(fn ($url) => [$url], [
            'https://youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com/watch?list=abc&v=dQw4w9WgXcQ&t=5',
            'https://youtu.be/dQw4w9WgXcQ?si=abc',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            'https://youtube.com/embed/dQw4w9WgXcQ?start=20',
            'https://m.youtube.com/live/dQw4w9WgXcQ',
            'http://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
    }

    #[DataProvider('invalidUrls')]
    public function test_rejects_unsupported_or_misleading_urls(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new YouTubeService)->extractVideoId($url);
    }

    public static function invalidUrls(): array
    {
        return array_map(fn ($url) => [$url], [
            'https://evil.example/watch?v=dQw4w9WgXcQ',
            'https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ',
            'https://youtube.com@evil.example/watch?v=dQw4w9WgXcQ',
            'https://evil.example@youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtube.com:9999/watch?v=dQw4w9WgXcQ',
            'https://youtube.com/playlist?list=123',
            'https://youtube.com/@channel',
            'https://youtube.com/watch?v[]=dQw4w9WgXcQ',
            'https://youtu.be/too-short',
            'https://youtu.be/dQw4w9WgXcQ/extra',
            'https://youtube.com/watch?v=dQw4w9WgXcQextra',
            'javascript:alert(1)',
            'dQw4w9WgXcQ',
            '',
        ]);
    }
}
