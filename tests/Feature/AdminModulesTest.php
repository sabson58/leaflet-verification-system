<?php

namespace Tests\Feature;

use App\Enums\LeafletStatus;
use App\Models\ActivityLog;
use App\Models\LeafletCategory;
use App\Services\SettingsService;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminModulesTest extends TestCase
{
    public function test_dashboard_statistics_come_from_database(): void
    {
        $this->makeLeaflet(LeafletStatus::Active);
        $this->makeLeaflet(LeafletStatus::Pending);
        $admin = $this->admin();

        $data = app(\App\Services\DashboardService::class)->forUser($admin);
        $this->assertSame(2, $data['stats']['total']);
        $this->assertSame(1, $data['stats']['active']);
        $this->assertSame(1, $data['stats']['pending']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('chart-verification-data', false);
    }

    public function test_category_crud_and_in_use_protection(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.categories.store'), ['name' => 'Hostel Notices', 'is_active' => 1])->assertRedirect();
        $cat = LeafletCategory::where('name', 'Hostel Notices')->firstOrFail();
        $this->assertSame('hostel-notices', $cat->slug);

        $this->put(route('admin.categories.update', $cat), ['name' => 'Hostel Announcements', 'is_active' => 1])->assertRedirect();
        $this->assertSame('Hostel Announcements', $cat->fresh()->name);

        $this->patch(route('admin.categories.toggle', $cat->fresh()))->assertRedirect();
        $this->assertFalse($cat->fresh()->is_active);

        $used = $this->makeLeaflet()->category;
        $this->delete(route('admin.categories.destroy', $used))->assertSessionHas('error');
        $this->assertModelExists($used);

        $this->delete(route('admin.categories.destroy', $cat->fresh()))->assertRedirect();
        $this->assertModelMissing($cat);
    }

    public function test_inactive_categories_cannot_be_used_for_new_leaflets(): void
    {
        $cat = LeafletCategory::factory()->create(['is_active' => false]);
        $this->actingAs($this->staff())->post(route('admin.leaflets.store'), $this->leafletData(['leaflet_category_id' => $cat->id]) + [
            'document' => $this->pdf(),
        ])->assertSessionHasErrors('leaflet_category_id');
    }

    public function test_settings_update_branding_and_logo(): void
    {
        $this->actingAs($this->superAdmin())->put(route('admin.settings.update'), [
            'institution_name' => 'Federal Polytechnic Demo', 'portal_title' => 'Leaflet Checker',
            'primary_color' => '#112233', 'accent_color' => '#33aaff',
            'reference_prefix' => 'fpd/leaf', 'reference_padding' => 5,
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertRedirect();

        $settings = app(SettingsService::class);
        $settings->flush();
        $this->assertSame('Federal Polytechnic Demo', $settings->get('institution_name'));
        $this->assertSame('FPD/LEAF', $settings->get('reference_prefix'));
        $this->assertNotNull($settings->logoUrl());
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated']);

        $this->get('/')->assertSee('Federal Polytechnic Demo')->assertSee('#112233');
    }

    public function test_verification_history_scoped_for_staff(): void
    {
        $staff = $this->staff();
        $mine = $this->makeLeaflet(LeafletStatus::Active, [], $staff);
        $other = $this->makeLeaflet(LeafletStatus::Active);
        $svc = app(\App\Services\Verification\VerificationService::class);
        $svc->verifyReference($mine->reference_number);
        $svc->verifyReference($other->reference_number);

        $this->actingAs($staff)->get(route('admin.verifications.index'))
            ->assertOk()->assertSee($mine->reference_number)->assertDontSee($other->reference_number);
    }

    public function test_audit_log_records_changes_and_is_viewable(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Draft, ['title' => 'Original Title Here'], $staff);
        $this->actingAs($staff)->put(route('admin.leaflets.update', $leaflet), $this->leafletData([
            'title' => 'Changed Title Here', 'leaflet_category_id' => $leaflet->leaflet_category_id,
        ]));

        $log = ActivityLog::where('action', 'leaflet.updated')->firstOrFail();
        $this->assertSame('Original Title Here', $log->properties['changes']['title']['old']);
        $this->assertSame('Changed Title Here', $log->properties['changes']['title']['new']);
        $this->assertSame($staff->id, $log->user_id);

        $this->actingAs($this->admin())->get(route('admin.audit.show', $log))->assertOk()->assertSee('Changed Title Here');
    }

    public function test_all_admin_pages_render_for_super_admin(): void
    {
        $super = $this->superAdmin();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        \App\Services\Verification\VerificationService::class;
        $log = app(\App\Services\Verification\VerificationService::class)->verifyReference($leaflet->reference_number)->log;

        $this->actingAs($super);
        foreach ([
            route('admin.leaflets.create'), route('admin.leaflets.show', $leaflet), route('admin.users.create'),
            route('admin.users.show', $super), route('admin.users.edit', $super), route('admin.roles.create'),
            route('admin.roles.edit', \Spatie\Permission\Models\Role::findByName(\App\Models\User::STAFF)),
            route('admin.verifications.show', $log), route('admin.profile.edit'), route('admin.leaflets.index', ['scope' => 'archived']),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
