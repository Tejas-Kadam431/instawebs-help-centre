<?php

namespace Tests\Feature;

use App\Models\Tutorial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VideoHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_private_and_non_embeddable_videos_are_flagged_including_drafts_and_history(): void
    {
        $missing = $this->tutorial();
        $private = $this->tutorial(['youtube_video_id' => 'aaaaaaaaaaa', 'status' => 'draft']);
        $blocked = $this->tutorial(['youtube_video_id' => 'bbbbbbbbbbb', 'replaces_id' => $missing->id]);
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [
            $this->video('aaaaaaaaaaa', ['privacyStatus' => 'private']),
            $this->video('bbbbbbbbbbb', ['embeddable' => false]),
        ]])]);
        $this->artisan('tutorials:check-videos')->expectsOutput('Checked: 3. Unavailable: 3. Not checked: 0.')->assertSuccessful();
        foreach ([$missing, $private, $blocked] as $tutorial) {
            $this->assertSame('unavailable', $tutorial->fresh()->health_status);
            $this->assertNotNull($tutorial->fresh()->last_checked_at);
        }
        $this->assertSame('draft', $private->fresh()->status);
    }

    public function test_video_can_recover(): void
    {
        $tutorial = $this->tutorial(['health_status' => 'unavailable', 'last_checked_at' => now()->subDay()]);
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [$this->video()]])]);
        $this->artisan('tutorials:check-videos')->assertSuccessful();
        $this->assertSame('available', $tutorial->fresh()->health_status);
        $this->assertTrue($tutorial->fresh()->last_checked_at->gt($tutorial->last_checked_at));
    }

    public function test_quota_network_and_invalid_responses_preserve_previous_health(): void
    {
        $tutorial = $this->tutorial(['last_checked_at' => now()->subDay()]);
        foreach ([
            Http::response(['error' => ['message' => 'sensitive-detail']], 403),
            Http::failedConnection(),
            Http::response('not-json'),
            Http::response(['unexpected' => []]),
            Http::response(['items' => [['id' => 'dQw4w9WgXcQ']]]),
        ] as $response) {
            Http::fake(['www.googleapis.com/*' => $response]);
            $this->artisan('tutorials:check-videos')->assertFailed();
            $this->assertSame('available', $tutorial->fresh()->health_status);
            $this->assertTrue($tutorial->last_checked_at->equalTo($tutorial->fresh()->last_checked_at));
        }
    }

    public function test_batches_do_not_exceed_50_and_later_batches_run_after_failure(): void
    {
        for ($i = 0; $i < 51; $i++) {
            $this->tutorial(['youtube_video_id' => str_pad((string) $i, 11, '0', STR_PAD_LEFT)]);
        }
        Http::fakeSequence()->push([], 500)->push(['items' => []]);
        $this->artisan('tutorials:check-videos')->expectsOutput('Checked: 1. Unavailable: 1. Not checked: 50.')->assertFailed();
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => count(explode(',', $request['id'])) === 50);
        $this->assertSame(50, Tutorial::where('health_status', 'available')->count());
        $this->assertSame(1, Tutorial::where('health_status', 'unavailable')->count());
    }

    public function test_empty_library_does_not_call_youtube(): void
    {
        $this->artisan('tutorials:check-videos')->assertSuccessful();
        Http::assertNothingSent();
    }
}
