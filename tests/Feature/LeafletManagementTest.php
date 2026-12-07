<?php

namespace Tests\Feature;

use App\Enums\LeafletStatus;
use App\Models\Leaflet;
use App\Services\ReferenceNumberGenerator;
use App\Services\SettingsService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeafletManagementTest extends TestCase
{
    public function test_staff_can_register_a_leaflet_with_document(): void
    {
        $staff = $this->staff();
        $data = $this->leafletData();

        $response = $this->actingAs($staff)->post(route('admin.leaflets.store'), $data + [
            'document' => $this->pdf(), 'action' => 'draft',
        ]);

        $leaflet = Leaflet::firstOrFail();
        $response->assertRedirect(route('admin.leaflets.show', $leaflet));

        $this->assertSame(LeafletStatus::Draft, $leaflet->status);
        $this->assertSame($staff->id, $leaflet->created_by);
        $this->assertMatchesRegularExpression('#^UNI/LEAF/\d{4}/\d{6}$#', $leaflet->reference_number);
        $this->assertSame(64, strlen($leaflet->document_hash));
        Storage::disk('local')->assertExists($leaflet->document_path);
        $this->assertDatabaseHas('leaflet_approvals', ['leaflet_id' => $leaflet->id, 'action' => 'created']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'leaflet.created', 'subject_id' => $leaflet->id]);
    }

    public function test_register_and_submit_in_one_step(): void
    {
        $this->actingAs($this->staff())->post(route('admin.leaflets.store'), $this->leafletData() + [
            'document' => $this->pdf(), 'action' => 'submit',
        ]);

        $this->assertSame(LeafletStatus::Pending, Leaflet::firstOrFail()->status);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->staff())->post(route('admin.leaflets.store'), [
            'title' => 'x', 'issue_date' => '2026-05-10', 'expiry_date' => '2026-05-01',
        ])->assertSessionHasErrors(['title', 'leaflet_category_id', 'issuing_office', 'expiry_date', 'document']);

        $this->assertSame(0, Leaflet::count());
    }

    public function test_disallowed_file_types_are_rejected(): void
    {
        $this->actingAs($this->staff())->post(route('admin.leaflets.store'), $this->leafletData() + [
            'document' => UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('document');

        $this->actingAs($this->staff())->post(route('admin.leaflets.store'), $this->leafletData() + [
            'document' => UploadedFile::fake()->create('huge.pdf', 20000, 'application/pdf'),
        ])->assertSessionHasErrors('document');
    }

    public function test_reference_numbers_are_sequential_and_formatted(): void
    {
        $gen = app(ReferenceNumberGenerator::class);
        $year = (int) now()->format('Y');

        $this->assertSame("UNI/LEAF/{$year}/000001", $gen->next());
        $this->assertSame("UNI/LEAF/{$year}/000002", $gen->next());
        $this->assertSame('UNI/LEAF/2030/000001', $gen->next(2030));
    }

    public function test_reference_prefix_and_padding_are_configurable(): void
    {
        app(SettingsService::class)->setMany(['reference_prefix' => 'FPT/NOTICE', 'reference_padding' => 4]);
        $year = (int) now()->format('Y');

        $this->assertSame("FPT/NOTICE/{$year}/0001", app(ReferenceNumberGenerator::class)->next());
    }

    public function test_generator_skips_numbers_that_already_exist(): void
    {
        $year = (int) now()->format('Y');
        Leaflet::factory()->create(['reference_number' => "UNI/LEAF/{$year}/000001"]);

        $this->assertSame("UNI/LEAF/{$year}/000002", app(ReferenceNumberGenerator::class)->next());
    }

    public function test_duplicate_reference_numbers_are_prevented_by_database(): void
    {
        Leaflet::factory()->create(['reference_number' => 'UNI/LEAF/2026/000777']);

        $this->expectException(QueryException::class);
        Leaflet::factory()->create(['reference_number' => 'UNI/LEAF/2026/000777']);
    }

    public function test_owner_can_edit_draft_and_replace_document(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Draft, [], $staff);
        $oldHash = $leaflet->document_hash;

        $this->actingAs($staff)->put(route('admin.leaflets.update', $leaflet), $this->leafletData([
            'title' => 'Updated Examination Timetable', 'leaflet_category_id' => $leaflet->leaflet_category_id,
        ]) + ['document' => $this->pdf('v2.pdf')])->assertRedirect(route('admin.leaflets.show', $leaflet));

        $leaflet->refresh();
        $this->assertSame('Updated Examination Timetable', $leaflet->title);
        $this->assertSame(2, $leaflet->document_version);
        $this->assertNotSame($oldHash, $leaflet->document_hash);
        $this->assertDatabaseHas('leaflet_approvals', ['leaflet_id' => $leaflet->id, 'action' => 'document_replaced']);
    }

    public function test_approved_leaflets_are_locked_from_editing(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, [], $staff);

        $this->actingAs($staff)->get(route('admin.leaflets.edit', $leaflet))->assertForbidden();
        $this->actingAs($this->superAdmin())->get(route('admin.leaflets.edit', $leaflet))->assertForbidden();
    }

    public function test_search_and_filters(): void
    {
        $admin = $this->admin();
        $a = $this->makeLeaflet(LeafletStatus::Active, ['title' => 'Convocation Ceremony Notice', 'department' => 'Physics']);
        $b = $this->makeLeaflet(LeafletStatus::Pending, ['title' => 'Scholarship Opportunity', 'department' => 'Law']);

        $this->actingAs($admin)->get(route('admin.leaflets.index', ['search' => 'Convocation']))
            ->assertSee($a->reference_number)->assertDontSee($b->reference_number);
        $this->get(route('admin.leaflets.index', ['status' => 'pending']))
            ->assertSee($b->reference_number)->assertDontSee($a->reference_number);
        $this->get(route('admin.leaflets.index', ['department' => 'Physics']))
            ->assertSee($a->reference_number)->assertDontSee($b->reference_number);
        $this->get(route('admin.leaflets.index', ['category' => $b->category->slug]))
            ->assertSee($b->reference_number)->assertDontSee($a->reference_number);
    }

    public function test_only_draft_or_rejected_leaflets_can_be_archived_and_restored(): void
    {
        $staff = $this->staff();
        $active = $this->makeLeaflet(LeafletStatus::Active, [], $staff);
        $draft = $this->makeLeaflet(LeafletStatus::Draft, [], $staff);

        $this->actingAs($staff)->delete(route('admin.leaflets.destroy', $active))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.leaflets.destroy', $draft))->assertRedirect();
        $this->assertSoftDeleted($draft);

        $this->actingAs($this->admin())->post(route('admin.leaflets.unarchive', $draft->uuid))->assertRedirect();
        $this->assertNotSoftDeleted($draft);
    }

    public function test_admin_routes_use_uuid_not_sequential_id(): void
    {
        $leaflet = $this->makeLeaflet();
        $this->assertStringContainsString($leaflet->uuid, route('admin.leaflets.show', $leaflet));
        $this->actingAs($this->admin())->get('/admin/leaflets/'.$leaflet->id)->assertNotFound();
    }

    public function test_private_document_download_requires_permission(): void
    {
        $leaflet = $this->makeLeaflet();
        $this->get(route('admin.leaflets.document', $leaflet))->assertRedirect(route('login'));
        $this->actingAs($this->staff())->get(route('admin.leaflets.document', $leaflet))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.leaflets.document', $leaflet))->assertOk();
    }
}
