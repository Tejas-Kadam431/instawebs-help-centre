<?php

namespace Tests;

use App\Models\Tutorial;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if ($app['config']->get('database.default') !== 'sqlite'
            || $app['config']->get('database.connections.sqlite.database') !== ':memory:'
            || $app['config']->get('database.connections.sqlite.url')) {
            throw new RuntimeException('Tests require SQLite :memory:. No database was modified.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.youtube.key' => 'test-key-not-a-secret']);
        Http::preventStrayRequests();
    }

    protected function tutorial(array $attributes = []): Tutorial
    {
        return Tutorial::create(array_merge([
            'youtube_video_id' => 'dQw4w9WgXcQ',
            'title' => 'Add your first product',
            'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
            'feature' => 'Products',
            'screen_key' => 'add_product',
            'platform' => 'app',
            'language' => 'en',
            'status' => 'published',
            'health_status' => 'available',
        ], $attributes));
    }

    protected function video(string $id = 'dQw4w9WgXcQ', array $status = []): array
    {
        return [
            'id' => $id,
            'snippet' => [
                'title' => 'Verified YouTube title',
                'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg']],
            ],
            'status' => array_merge(['privacyStatus' => 'public', 'embeddable' => true], $status),
        ];
    }

    protected function tutorialInput(array $attributes = []): array
    {
        return array_merge([
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'feature' => 'Products',
            'screen_key' => 'add_product',
            'platform' => 'app',
            'language' => 'en',
            'status' => 'published',
            'replaces_id' => null,
        ], $attributes);
    }
}
