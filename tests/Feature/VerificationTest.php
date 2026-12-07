<?php

namespace Tests\Feature;

use App\Enums\LeafletStatus;
use App\Enums\VerificationResult;
use App\Models\VerificationLog;
use App\Services\Verification\VerificationService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerificationTest extends TestCase
{
    public function test_public_homepage_is_accessible_without_login(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Verify Leaflet')
            ->assertSee('How verification works')
            ->assertSee('Frequently asked questions')
            ->assertSee('qr-reader', false);
    }

    public function test_institution_branding_comes_from_settings(): void
    {
        app(\App\Services\SettingsService::class)->set('institution_name', 'Kaduna State Polytechnic Demo');
        $this->get('/')->assertSee('Kaduna State Polytechnic Demo');
    }

    public function test_valid_leaflet_by_reference(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, ['title' => 'Genuine Admission List']);

        $this->get(route('verify.reference', ['reference' => $leaflet->reference_number]))
            ->assertOk()
            ->assertSee('This leaflet is authentic')
            ->assertSee('Genuine Admission List')
            ->assertSee($leaflet->reference_number)
            ->assertSee($leaflet->category->name)
            ->assertSee($leaflet->issuing_office);

        $this->assertDatabaseHas('verification_logs', [
            'leaflet_id' => $leaflet->id, 'method' => 'manual', 'result' => 'valid',
            'submitted_reference' => $leaflet->reference_number,
        ]);
    }

    public function test_reference_input_is_normalised(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $messy = '  '.strtolower($leaflet->reference_number).' ';

        $this->get(route('verify.reference', ['reference' => $messy]))->assertSee('This leaflet is authentic');
    }

    public function test_valid_leaflet_by_qr_token(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $token = $leaflet->currentQrCode->plainToken();

        $this->get(route('verify.token', $token))->assertOk()->assertSee('This leaflet is authentic');
        $this->assertDatabaseHas('verification_logs', ['leaflet_id' => $leaflet->id, 'method' => 'qr', 'result' => 'valid']);
    }

    public function test_expired_leaflet(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, ['expiry_date' => now()->addDay()->toDateString()]);
        $this->travel(3)->days();

        // Even before the scheduler runs, the engine checks the expiry date.
        $this->get(route('verify.reference', ['reference' => $leaflet->reference_number]))
            ->assertSee('Registered leaflet — no longer valid')->assertSee('EXPIRED');
        $this->assertDatabaseHas('verification_logs', ['leaflet_id' => $leaflet->id, 'result' => 'expired']);
    }

    public function test_leaflet_is_valid_through_its_expiry_date(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, ['expiry_date' => now()->toDateString()]);
        $this->get(route('verify.reference', ['reference' => $leaflet->reference_number]))->assertSee('This leaflet is authentic');
    }

    public function test_revoked_leaflet(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Revoked);

        $this->get(route('verify.token', $leaflet->currentQrCode->plainToken()))
            ->assertSee('This leaflet has been withdrawn')->assertSee('REVOKED');
    }

    public function test_invalid_reference(): void
    {
        $this->get(route('verify.reference', ['reference' => 'UNI/LEAF/2026/999999']))
            ->assertOk()->assertSee('could not be authenticated')->assertSee('INVALID');

        $this->assertDatabaseHas('verification_logs', [
            'leaflet_id' => null, 'result' => 'invalid', 'reason' => 'reference_not_found', 'submitted_reference' => 'UNI/LEAF/2026/999999',
        ]);
    }

    public function test_invalid_and_malformed_tokens(): void
    {
        $this->get(route('verify.token', str_repeat('A', 43)))->assertOk()->assertSee('INVALID');
        $this->get(route('verify.token', 'abc'))->assertOk()->assertSee('INVALID');
        $this->assertSame(2, VerificationLog::where('result', 'invalid')->count());
    }

    public function test_pending_leaflet_is_not_shown_as_authentic(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending, ['title' => 'Secret Pending Title']);

        $this->get(route('verify.reference', ['reference' => $leaflet->reference_number]))
            ->assertSee('Not approved for public circulation')
            ->assertSee('PENDING')
            ->assertDontSee('This leaflet is authentic')
            ->assertDontSee('Secret Pending Title');
    }

    public function test_draft_leaflet_reports_pending(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Draft);
        $outcome = app(VerificationService::class)->verifyReference($leaflet->reference_number);
        $this->assertSame(VerificationResult::Pending, $outcome->result);
    }

    public function test_rejected_leaflet_is_not_shown_as_authentic(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Rejected, ['title' => 'Fake Fee Waiver']);

        $this->get(route('verify.reference', ['reference' => $leaflet->reference_number]))
            ->assertSee('REJECTED')
            ->assertDontSee('Fake Fee Waiver')
            ->assertDontSee('This leaflet is authentic');
    }

    public function test_scheduled_leaflet_before_issue_date_is_pending(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Approved, ['issue_date' => now()->addDays(5)->toDateString()]);
        $this->assertSame(LeafletStatus::Approved, $leaflet->status);

        $outcome = app(VerificationService::class)->verifyReference($leaflet->reference_number);
        $this->assertSame(VerificationResult::Pending, $outcome->result);
        $this->assertSame('not_yet_active', $outcome->reason);
    }

    public function test_tampered_document_hash_invalidates_qr(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $token = $leaflet->currentQrCode->plainToken();
        DB::table('leaflets')->where('id', $leaflet->id)->update(['document_hash' => hash('sha256', 'tampered')]);

        $this->get(route('verify.token', $token))->assertSee('INVALID');
        $this->assertDatabaseHas('verification_logs', ['reason' => 'document_changed']);
    }

    public function test_archived_leaflet_qr_is_invalid(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $token = $leaflet->currentQrCode->plainToken();
        $leaflet->delete();

        $this->get(route('verify.token', $token))->assertSee('INVALID');
    }

    public function test_every_attempt_is_logged_with_request_metadata(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);

        $this->withHeader('User-Agent', 'PHPUnit-Agent/1.0')
            ->get(route('verify.reference', ['reference' => $leaflet->reference_number]));

        $log = VerificationLog::latest('id')->first();
        $this->assertSame($leaflet->id, $log->leaflet_id);
        $this->assertSame('127.0.0.1', $log->ip_address);
        $this->assertSame('PHPUnit-Agent/1.0', $log->user_agent);
        $this->assertNotNull($log->created_at);
    }

    public function test_result_page_does_not_expose_internal_ids_or_private_documents(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, ['document_is_public' => false]);
        $html = $this->get(route('verify.reference', ['reference' => $leaflet->reference_number]))->getContent();

        $this->assertStringNotContainsString($leaflet->uuid, $html);
        $this->assertStringNotContainsString($leaflet->document_path, $html);
        $this->assertStringNotContainsString('Download the official copy', $html);

        $this->get(route('verify.document', $leaflet->currentQrCode->plainToken()))->assertNotFound();
    }

    public function test_public_document_downloadable_only_when_flagged_and_valid(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, ['document_is_public' => true]);
        $token = $leaflet->currentQrCode->plainToken();

        $this->get(route('verify.token', $token))->assertSee('Download the official copy');
        $this->get(route('verify.document', $token))->assertOk();

        app(\App\Services\LeafletWorkflowService::class)->revoke($leaflet, $this->admin(), 'Withdrawn for testing purposes.');
        $this->get(route('verify.document', $token))->assertNotFound();
    }

    public function test_reference_is_required(): void
    {
        $this->from('/')->get(route('verify.reference'))->assertRedirect('/')->assertSessionHasErrors('reference');
    }

    public function test_verification_is_rate_limited(): void
    {
        config(['leaflets.verification_rate_per_minute' => 5]);

        for ($i = 0; $i < 5; $i++) {
            $this->get(route('verify.reference', ['reference' => 'UNI/LEAF/2026/00000'.$i]))->assertOk();
        }

        $this->get(route('verify.reference', ['reference' => 'UNI/LEAF/2026/000009']))->assertStatus(429);
        $this->assertSame(5, VerificationLog::count());
    }
}
