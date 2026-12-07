<?php

namespace Tests\Feature;

use App\Enums\LeafletStatus;
use App\Services\SettingsService;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    public function test_staff_can_submit_own_draft(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Draft, [], $staff);

        $this->actingAs($staff)->post(route('admin.leaflets.submit', $leaflet))->assertRedirect();

        $leaflet->refresh();
        $this->assertSame(LeafletStatus::Pending, $leaflet->status);
        $this->assertSame($staff->id, $leaflet->submitted_by);
        $this->assertNotNull($leaflet->submitted_at);
    }

    public function test_staff_cannot_submit_someone_elses_draft(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Draft);
        $this->actingAs($this->staff())->post(route('admin.leaflets.submit', $leaflet))->assertForbidden();
    }

    public function test_admin_approves_and_qr_is_generated(): void
    {
        $admin = $this->admin();
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending);

        $this->actingAs($admin)->post(route('admin.leaflets.approve', $leaflet), ['comment' => 'Checked'])
            ->assertRedirect(route('admin.leaflets.show', $leaflet));

        $leaflet->refresh();
        $this->assertSame(LeafletStatus::Active, $leaflet->status);
        $this->assertSame($admin->id, $leaflet->approved_by);
        $this->assertNotNull($leaflet->approved_at);
        $this->assertNotNull($leaflet->currentQrCode);
        $this->assertDatabaseHas('leaflet_approvals', ['leaflet_id' => $leaflet->id, 'action' => 'approved', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'leaflet.approved', 'subject_id' => $leaflet->id]);
    }

    public function test_approval_with_future_issue_date_is_scheduled_then_activated(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending, ['issue_date' => now()->addDays(3)->toDateString()]);
        $this->actingAs($this->admin())->post(route('admin.leaflets.approve', $leaflet));
        $this->assertSame(LeafletStatus::Approved, $leaflet->fresh()->status);

        $this->travel(4)->days();
        $this->artisan('leaflets:sync-statuses')->assertSuccessful();
        $this->assertSame(LeafletStatus::Active, $leaflet->fresh()->status);
    }

    public function test_staff_cannot_approve_own_submission_even_with_approve_permission(): void
    {
        $officer = $this->staff();
        $officer->givePermissionTo('leaflets.approve');
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending, [], $officer);

        $this->actingAs($officer)->post(route('admin.leaflets.approve', $leaflet))->assertForbidden();
        $this->assertSame(LeafletStatus::Pending, $leaflet->fresh()->status);
    }

    public function test_approve_own_permission_allows_self_approval(): void
    {
        $officer = $this->staff();
        $officer->givePermissionTo(['leaflets.approve', 'leaflets.approve-own']);
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending, [], $officer);

        $this->actingAs($officer)->post(route('admin.leaflets.approve', $leaflet))->assertRedirect();
        $this->assertSame(LeafletStatus::Active, $leaflet->fresh()->status);
    }

    public function test_system_setting_can_allow_self_approval(): void
    {
        app(SettingsService::class)->set('allow_self_approval', '1');
        $admin = $this->admin();
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending, [], $admin);

        $this->actingAs($admin)->post(route('admin.leaflets.approve', $leaflet))->assertRedirect();
        $this->assertSame(LeafletStatus::Active, $leaflet->fresh()->status);
    }

    public function test_rejection_requires_reason(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.leaflets.reject', $leaflet), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame(LeafletStatus::Pending, $leaflet->fresh()->status);

        $this->post(route('admin.leaflets.reject', $leaflet), ['reason' => 'Signature missing on page two.'])->assertRedirect();
        $leaflet->refresh();
        $this->assertSame(LeafletStatus::Rejected, $leaflet->status);
        $this->assertSame('Signature missing on page two.', $leaflet->rejection_reason);
        $this->assertSame($admin->id, $leaflet->rejected_by);
        $this->assertNull($leaflet->currentQrCode);
    }

    public function test_rejected_leaflet_can_be_corrected_and_resubmitted(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Rejected, [], $staff);

        $this->actingAs($staff)->put(route('admin.leaflets.update', $leaflet), $this->leafletData([
            'leaflet_category_id' => $leaflet->leaflet_category_id,
        ]) + ['action' => 'submit'])->assertRedirect();

        $this->assertSame(LeafletStatus::Pending, $leaflet->fresh()->status);
    }

    public function test_request_corrections_returns_leaflet_to_draft(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending);

        $this->actingAs($this->admin())->post(route('admin.leaflets.request-correction', $leaflet), [
            'reason' => 'Please correct the expiry date to the end of the semester.',
        ])->assertRedirect();

        $leaflet->refresh();
        $this->assertSame(LeafletStatus::Draft, $leaflet->status);
        $this->assertStringContainsString('expiry date', $leaflet->review_note);
    }

    public function test_revoke_requires_reason_and_restore_reactivates(): void
    {
        $admin = $this->admin();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);

        $this->actingAs($admin)->post(route('admin.leaflets.revoke', $leaflet), ['reason' => 'short'])->assertSessionHasErrors('reason');
        $this->post(route('admin.leaflets.revoke', $leaflet), ['reason' => 'Superseded by corrected list.'])->assertRedirect();
        $leaflet->refresh();
        $this->assertSame(LeafletStatus::Revoked, $leaflet->status);
        $this->assertSame($admin->id, $leaflet->revoked_by);

        $this->post(route('admin.leaflets.restore', $leaflet))->assertRedirect();
        $this->assertSame(LeafletStatus::Active, $leaflet->fresh()->status);
    }

    public function test_staff_cannot_revoke(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $this->actingAs($this->staff())->post(route('admin.leaflets.revoke', $leaflet), ['reason' => 'I want to revoke this'])->assertForbidden();
    }

    public function test_invalid_transitions_are_blocked(): void
    {
        $admin = $this->admin();
        $draft = $this->makeLeaflet(LeafletStatus::Draft);
        $this->actingAs($admin)->post(route('admin.leaflets.approve', $draft))->assertForbidden();

        $active = $this->makeLeaflet(LeafletStatus::Active);
        $this->actingAs($admin)->post(route('admin.leaflets.reject', $active), ['reason' => 'Too late to reject this one'])->assertForbidden();
    }

    public function test_expired_leaflets_are_marked_automatically(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, ['expiry_date' => now()->addDays(2)->toDateString()]);
        $this->travel(3)->days();

        $this->artisan('leaflets:sync-statuses')->assertSuccessful();
        $this->assertSame(LeafletStatus::Expired, $leaflet->fresh()->status);
        $this->assertDatabaseHas('leaflet_approvals', ['leaflet_id' => $leaflet->id, 'action' => 'expired', 'user_id' => null]);
    }

    public function test_full_history_is_recorded(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Revoked);
        $actions = $leaflet->approvals()->pluck('action')->all();

        foreach (['created', 'submitted', 'approved', 'qr_generated', 'revoked'] as $a) {
            $this->assertContains($a, $actions);
        }
    }
}
