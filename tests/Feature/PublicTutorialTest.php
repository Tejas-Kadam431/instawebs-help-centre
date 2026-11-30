<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicTutorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_listing_excludes_drafts_unavailable_and_superseded_records(): void
    {
        $original = $this->tutorial(['title' => 'Old product tutorial']);
        $latest = $this->tutorial(['title' => 'Current product tutorial', 'replaces_id' => $original->id]);
        $draft = $this->tutorial(['title' => 'Unpublished tutorial', 'status' => 'draft']);
        $this->tutorial(['title' => 'Broken tutorial', 'health_status' => 'unavailable']);
        $this->tutorial(['title' => 'Not checked yet', 'health_status' => 'unknown']);
        $this->get('/')->assertOk()->assertSee($latest->title)->assertSee('Not checked yet')
            ->assertDontSee($original->title)->assertDontSee($draft->title)->assertDontSee('Broken tutorial')
            ->assertDontSee('<iframe', false)->assertSee('video-trigger');
        $this->get("/tutorials/{$draft->id}")->assertNotFound()->assertDontSee($draft->title);
        $this->get('/tutorials/9999')->assertNotFound();
        $this->get("/tutorials/{$latest->id}")->assertOk()->assertDontSee('<iframe', false);
        Http::assertNothingSent();
    }

    public function test_searches_title_or_feature_and_combines_category_filter(): void
    {
        $this->tutorial(['title' => 'Create product']);
        $this->tutorial(['title' => 'Connect gateway', 'feature' => 'Payments', 'screen_key' => 'payment_settings']);
        $this->get('/?q=Create')->assertSee('Create product')->assertDontSee('Connect gateway');
        $this->get('/?q=Payments')->assertSee('Connect gateway')->assertDontSee('Create product');
        $this->get('/?feature=Products')->assertSee('Create product')->assertDontSee('Connect gateway');
        $this->get('/?q=Connect&feature=Products')->assertSee('No tutorials found');
    }

    public function test_mobile_api_filters_screen_platform_language_and_exposes_only_public_fields(): void
    {
        $english = $this->tutorial();
        $this->tutorial(['language' => 'hi']);
        $this->tutorial(['platform' => 'web']);
        $this->tutorial(['screen_key' => 'order_list']);
        $this->tutorial(['status' => 'draft']);
        $this->tutorial(['health_status' => 'unavailable']);
        $response = $this->getJson('/api/tutorials?screen=add_product&language=en')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $english->id)
            ->assertJsonPath('data.0.watch_url', $english->watchUrl())
            ->assertJsonPath('data.0.embed_url', $english->embedUrl())
            ->assertJsonPath('data.0.tutorial_url', route('tutorials.show', $english));
        $this->assertSame([
            'id', 'title', 'feature', 'screen_key', 'platform', 'language', 'youtube_video_id',
            'thumbnail_url', 'watch_url', 'embed_url', 'tutorial_url',
        ], array_keys($response->json('data.0')));
        $this->getJson('/api/tutorials?screen=add_product')->assertJsonCount(2, 'data');
        $this->getJson('/api/tutorials?screen=add_product&platform=web')->assertJsonCount(1, 'data');
        Http::assertNothingSent();
    }

    public function test_empty_api_and_invalid_parameters_always_return_json(): void
    {
        $this->getJson('/api/tutorials?screen=unknown_screen')->assertExactJson(['data' => []]);
        $this->get('/api/tutorials')->assertUnprocessable()->assertJsonValidationErrors('screen');
        $this->getJson('/api/tutorials?screen=bad%20key&platform=desktop&language=English')
            ->assertUnprocessable()->assertJsonValidationErrors(['screen', 'platform', 'language']);
        $this->getJson('/api/tutorials?screen[]=add_product')->assertUnprocessable();
        $this->getJson('/api/tutorials?screen=add_product&language=')->assertUnprocessable();
    }
}
