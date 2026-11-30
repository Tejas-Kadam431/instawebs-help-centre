<?php

namespace Tests\Feature;

use App\Models\Tutorial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminTutorialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_admin_pages_render(): void
    {
        $tutorial = $this->tutorial();
        $this->get('/admin/tutorials')->assertOk()->assertSee($tutorial->title);
        $this->get('/admin/tutorials/create')->assertOk()->assertSee('YouTube URL');
        $this->get("/admin/tutorials/{$tutorial->id}/edit")->assertOk()->assertSee('Edit tutorial');
    }

    public function test_creation_verifies_metadata_and_ignores_browser_metadata(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [$this->video()]])]);
        $this->post('/admin/tutorials', $this->tutorialInput([
            'title' => 'Forged title', 'thumbnail_url' => 'https://evil.example/image',
            'health_status' => 'unavailable', 'language' => 'HI',
        ]))->assertRedirect('/admin/tutorials');
        $this->assertDatabaseHas('tutorials', [
            'youtube_video_id' => 'dQw4w9WgXcQ', 'title' => 'Verified YouTube title',
            'health_status' => 'available', 'language' => 'hi',
        ]);
        $this->assertNotNull(Tutorial::sole()->last_checked_at);
        Http::assertSentCount(1);
    }

    public function test_editing_fields_and_unpublishing_does_not_call_youtube(): void
    {
        Http::fake();
        $tutorial = $this->tutorial();
        $this->put("/admin/tutorials/{$tutorial->id}", $this->tutorialInput(['status' => 'draft', 'feature' => 'Inventory']))
            ->assertRedirect('/admin/tutorials');
        $this->assertSame('Inventory', $tutorial->fresh()->feature);
        $this->assertSame('draft', $tutorial->fresh()->status);
        $this->assertSame($tutorial->title, $tutorial->fresh()->title);
        Http::assertNothingSent();
    }

    public function test_changing_video_requires_new_server_metadata(): void
    {
        $tutorial = $this->tutorial();
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [$this->video('abcdefghijk')]])]);
        $this->put("/admin/tutorials/{$tutorial->id}", $this->tutorialInput(['youtube_url' => 'https://youtu.be/abcdefghijk']))
            ->assertRedirect('/admin/tutorials');
        $this->assertDatabaseHas('tutorials', ['id' => $tutorial->id, 'youtube_video_id' => 'abcdefghijk', 'title' => 'Verified YouTube title']);
    }

    public function test_metadata_endpoint_and_invalid_urls(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [$this->video()]])]);
        $this->postJson('/admin/youtube/metadata', ['youtube_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertOk()->assertJsonPath('data.title', 'Verified YouTube title')
            ->assertDontSee('test-key-not-a-secret');
        $this->postJson('/admin/youtube/metadata', ['youtube_url' => 'https://example.com/video'])
            ->assertUnprocessable();
        Http::assertSentCount(1);
    }

    public function test_invalid_tutorial_is_not_saved(): void
    {
        $this->post('/admin/tutorials', $this->tutorialInput(['screen_key' => 'Not a key', 'platform' => 'desktop', 'language' => 'English']))
            ->assertSessionHasErrors(['screen_key', 'platform', 'language']);
        $this->assertDatabaseCount('tutorials', 0);
    }

    public function test_failed_metadata_fetch_does_not_modify_existing_tutorial(): void
    {
        $tutorial = $this->tutorial();
        Http::fake(['www.googleapis.com/*' => Http::response(['error' => ['message' => 'secret-detail']], 403)]);
        $this->put("/admin/tutorials/{$tutorial->id}", $this->tutorialInput(['youtube_url' => 'https://youtu.be/abcdefghijk']))
            ->assertSessionHasErrors('youtube_url');
        $this->assertSame('dQw4w9WgXcQ', $tutorial->fresh()->youtube_video_id);
        $this->postJson('/admin/youtube/metadata', ['youtube_url' => 'https://youtu.be/abcdefghijk'])
            ->assertStatus(503)->assertDontSee('secret-detail');
    }

    public function test_missing_or_non_embeddable_video_cannot_be_created(): void
    {
        foreach ([[], [$this->video(status: ['embeddable' => false])], [$this->video(status: ['privacyStatus' => 'private'])]] as $items) {
            Http::fake(['www.googleapis.com/*' => Http::response(['items' => $items])]);
            $this->post('/admin/tutorials', $this->tutorialInput())->assertSessionHasErrors('youtube_url');
        }
        $this->assertDatabaseCount('tutorials', 0);
    }

    public function test_no_delete_route_exists(): void
    {
        $tutorial = $this->tutorial();
        $this->delete("/admin/tutorials/{$tutorial->id}")->assertStatus(405);
        $this->assertDatabaseHas('tutorials', ['id' => $tutorial->id]);
    }
}
