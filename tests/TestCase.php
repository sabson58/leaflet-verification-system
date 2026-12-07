<?php

namespace Tests;

use App\Enums\LeafletStatus;
use App\Models\Leaflet;
use App\Models\LeafletCategory;
use App\Models\User;
use App\Services\LeafletService;
use App\Services\LeafletWorkflowService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class]);
    }

    protected function superAdmin(array $attrs = []): User
    {
        return User::factory()->superAdmin()->create($attrs);
    }

    protected function admin(array $attrs = []): User
    {
        return User::factory()->administrator()->create($attrs);
    }

    protected function staff(array $attrs = []): User
    {
        return User::factory()->staff()->create($attrs);
    }

    protected function category(): LeafletCategory
    {
        return LeafletCategory::factory()->create();
    }

    protected function pdf(string $name = 'leaflet.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF ".uniqid());
    }

    protected function leafletData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Second Semester Examination Timetable',
            'description' => 'Official timetable.',
            'leaflet_category_id' => $this->category()->id,
            'faculty' => 'Faculty of Science',
            'department' => 'Computer Science',
            'issuing_office' => 'Examinations and Records',
            'issue_date' => now()->subDay()->toDateString(),
            'expiry_date' => now()->addMonth()->toDateString(),
            'document_is_public' => false,
        ], $overrides);
    }

    /** Create a leaflet through the real services and move it to the requested status. */
    protected function makeLeaflet(LeafletStatus $status = LeafletStatus::Draft, array $overrides = [], ?User $creator = null, ?User $reviewer = null): Leaflet
    {
        $creator ??= $this->staff();
        $reviewer ??= $this->admin();
        $leaflets = app(LeafletService::class);
        $workflow = app(LeafletWorkflowService::class);

        $leaflet = $leaflets->create($this->leafletData($overrides), $this->pdf(), $creator);

        if ($status === LeafletStatus::Draft) {
            return $leaflet->fresh();
        }
        $workflow->submit($leaflet, $creator);
        match ($status) {
            LeafletStatus::Pending => null,
            LeafletStatus::Rejected => $workflow->reject($leaflet, $reviewer, 'Not authorised by the bursary office.'),
            default => $workflow->approve($leaflet, $reviewer),
        };
        if ($status === LeafletStatus::Revoked) {
            $workflow->revoke($leaflet, $reviewer, 'Superseded by a corrected leaflet.');
        }

        return $leaflet->fresh();
    }
}
