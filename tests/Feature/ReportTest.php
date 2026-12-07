<?php

namespace Tests\Feature;

use App\Enums\LeafletStatus;
use App\Services\Reports\ReportService;
use App\Services\Verification\VerificationService;
use Tests\TestCase;

class ReportTest extends TestCase
{
    public function test_every_report_renders_with_real_records(): void
    {
        $this->makeLeaflet(LeafletStatus::Active);
        $this->makeLeaflet(LeafletStatus::Revoked);
        $this->makeLeaflet(LeafletStatus::Rejected);
        app(VerificationService::class)->verifyReference('UNI/LEAF/2026/123456');

        $this->actingAs($this->admin());
        foreach (array_keys(ReportService::TYPES) as $type) {
            $this->get(route('admin.reports.show', $type))->assertOk();
        }
    }

    public function test_leaflet_report_csv_respects_filters(): void
    {
        $active = $this->makeLeaflet(LeafletStatus::Active, ['title' => 'Active Leaflet Alpha']);
        $pending = $this->makeLeaflet(LeafletStatus::Pending, ['title' => 'Pending Leaflet Beta']);

        $csv = $this->actingAs($this->admin())->get(route('admin.reports.csv', ['type' => 'leaflets', 'status' => 'active']));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
        $body = $csv->streamedContent();

        $this->assertStringContainsString('Reference,Title', $body);
        $this->assertStringContainsString('Active Leaflet Alpha', $body);
        $this->assertStringNotContainsString('Pending Leaflet Beta', $body);
        $this->assertDatabaseHas('activity_logs', ['action' => 'report.exported']);
    }

    public function test_verification_report_filters_by_result(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $svc = app(VerificationService::class);
        $svc->verifyReference($leaflet->reference_number);
        $svc->verifyReference('UNI/LEAF/2026/000999');

        $body = $this->actingAs($this->admin())->get(route('admin.reports.csv', ['type' => 'verifications', 'result' => 'invalid']))->streamedContent();

        $this->assertStringContainsString('UNI/LEAF/2026/000999', $body);
        $this->assertStringNotContainsString(','.$leaflet->reference_number.',', $body);
    }

    public function test_revoked_report_lists_only_revoked(): void
    {
        $revoked = $this->makeLeaflet(LeafletStatus::Revoked);
        $active = $this->makeLeaflet(LeafletStatus::Active);

        $this->actingAs($this->admin())->get(route('admin.reports.show', 'revoked'))
            ->assertSee($revoked->reference_number)->assertDontSee($active->reference_number);
    }

    public function test_pdf_export(): void
    {
        $this->makeLeaflet(LeafletStatus::Active);

        $this->actingAs($this->admin())->get(route('admin.reports.pdf', ['type' => 'leaflets']))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_staff_activity_and_approval_reports_count_actions(): void
    {
        $staff = $this->staff(['name' => 'Report Officer']);
        $admin = $this->admin();
        $this->makeLeaflet(LeafletStatus::Active, [], $staff, $admin);

        $rows = app(ReportService::class)->query('staff-activity', [])->get()
            ->map(fn ($u) => app(ReportService::class)->row('staff-activity', $u));
        $officer = $rows->firstWhere(0, 'Report Officer');
        $this->assertSame(1, $officer[3]); // registered
        $this->assertSame(1, $officer[4]); // submitted

        $this->actingAs($admin)->get(route('admin.reports.show', ['type' => 'approvals', 'action' => 'approved']))
            ->assertOk()->assertSee('Approved');
    }

    public function test_csv_neutralises_formula_injection(): void
    {
        $this->makeLeaflet(LeafletStatus::Active, ['title' => '=HYPERLINK("http://evil")']);
        $body = $this->actingAs($this->admin())->get(route('admin.reports.csv', ['type' => 'leaflets']))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $body);
    }

    public function test_unknown_report_type_404s(): void
    {
        $this->actingAs($this->admin())->get('/admin/reports/nonsense')->assertNotFound();
    }

    public function test_staff_cannot_view_reports(): void
    {
        $this->actingAs($this->staff())->get(route('admin.reports.csv', 'leaflets'))->assertForbidden();
    }
}
