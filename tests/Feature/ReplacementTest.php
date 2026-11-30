<?php

namespace Tests\Feature;

use App\Models\Tutorial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_links_redirect_directly_to_latest_published_successor(): void
    {
        $first = $this->tutorial(['title' => 'First']);
        $second = $this->tutorial(['title' => 'Second', 'replaces_id' => $first->id]);
        $third = $this->tutorial(['title' => 'Third', 'replaces_id' => $second->id]);
        $this->get("/tutorials/{$first->id}")->assertStatus(302)->assertRedirect("/tutorials/{$third->id}");
        $this->get("/tutorials/{$second->id}")->assertRedirect("/tutorials/{$third->id}");
        $this->getJson('/api/tutorials?screen=add_product')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $third->id);
        $this->assertDatabaseCount('tutorials', 3);
    }

    public function test_draft_replacement_stays_inactive_until_published_and_can_be_unpublished(): void
    {
        $first = $this->tutorial(['title' => 'First']);
        $draft = $this->tutorial(['title' => 'Draft successor', 'status' => 'draft', 'replaces_id' => $first->id]);
        $this->get("/tutorials/{$first->id}")->assertOk()->assertSee('First');
        $this->getJson('/api/tutorials?screen=add_product')->assertJsonPath('data.0.id', $first->id);
        $draft->update(['status' => 'published']);
        $this->get("/tutorials/{$first->id}")->assertRedirect("/tutorials/{$draft->id}");
        $draft->update(['status' => 'draft']);
        $this->get("/tutorials/{$first->id}")->assertOk();
    }

    public function test_draft_middle_link_pauses_traversal(): void
    {
        $first = $this->tutorial();
        $middle = $this->tutorial(['status' => 'draft', 'replaces_id' => $first->id]);
        $this->tutorial(['replaces_id' => $middle->id]);
        $this->get("/tutorials/{$first->id}")->assertOk();
        $this->get("/tutorials/{$middle->id}")->assertNotFound();
    }

    public function test_unavailable_destination_does_not_reactivate_old_video(): void
    {
        $first = $this->tutorial();
        $last = $this->tutorial(['replaces_id' => $first->id, 'health_status' => 'unavailable']);
        $this->get("/tutorials/{$first->id}")->assertRedirect("/tutorials/{$last->id}");
        $this->get("/tutorials/{$last->id}")->assertOk()->assertSee('currently unavailable')->assertDontSee('video-trigger');
        $this->getJson('/api/tutorials?screen=add_product')->assertExactJson(['data' => []]);
    }

    public function test_self_and_circular_replacement_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->tutorial();
        $second = $this->tutorial(['replaces_id' => $first->id]);
        $third = $this->tutorial(['status' => 'draft', 'replaces_id' => $second->id]);
        foreach ([$first->id, $third->id] as $target) {
            $this->put("/admin/tutorials/{$first->id}", $this->tutorialInput(['replaces_id' => $target]))
                ->assertSessionHasErrors('replaces_id');
        }
        $this->assertNull($first->fresh()->replaces_id);
    }

    public function test_second_successor_and_mismatched_context_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->tutorial();
        $this->tutorial(['replaces_id' => $first->id]);
        $other = $this->tutorial();
        $this->put("/admin/tutorials/{$other->id}", $this->tutorialInput(['replaces_id' => $first->id]))
            ->assertSessionHasErrors('replaces_id');

        $unlinked = $this->tutorial();
        foreach (['feature' => 'Orders', 'screen_key' => 'order_list', 'platform' => 'web', 'language' => 'hi'] as $field => $value) {
            $this->put("/admin/tutorials/{$other->id}", $this->tutorialInput(['replaces_id' => $unlinked->id, $field => $value]))
                ->assertSessionHasErrors('replaces_id');
        }
    }

    public function test_editing_predecessor_cannot_break_successor_context(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->tutorial();
        $this->tutorial(['replaces_id' => $first->id]);
        $this->put("/admin/tutorials/{$first->id}", $this->tutorialInput(['feature' => 'Orders']))
            ->assertSessionHasErrors('replaces_id');
    }

    public function test_valid_replacement_can_be_saved_from_admin(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->tutorial();
        $second = $this->tutorial();
        $this->put("/admin/tutorials/{$second->id}", $this->tutorialInput(['replaces_id' => $first->id]))
            ->assertRedirect('/admin/tutorials');
        $this->get("/tutorials/{$first->id}")->assertRedirect("/tutorials/{$second->id}");
    }

    public function test_corrupt_legacy_cycle_does_not_loop_forever(): void
    {
        $first = $this->tutorial();
        $second = $this->tutorial(['replaces_id' => $first->id]);
        Tutorial::whereKey($first->id)->update(['replaces_id' => $second->id]);
        $this->get("/tutorials/{$first->id}")->assertNotFound();
    }
}
