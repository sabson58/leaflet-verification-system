<?php

namespace Tests\Feature;

use App\Enums\LeafletStatus;
use App\Models\LeafletQrCode;
use App\Services\QrCodeService;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    public function test_qr_token_is_random_and_only_hash_is_queryable(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $qr = $leaflet->currentQrCode;
        $token = $qr->plainToken();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $token);
        $this->assertSame(hash('sha256', $token), $qr->token_hash);

        // The raw token must not be stored in plain text.
        $raw = \DB::table('leaflet_qr_codes')->where('id', $qr->id)->first();
        $this->assertNotSame($token, $raw->token_encrypted);
        $this->assertStringNotContainsString($token, json_encode($raw));
    }

    public function test_tokens_are_unique(): void
    {
        $svc = app(QrCodeService::class);
        $tokens = collect(range(1, 200))->map(fn () => $svc->generateToken());
        $this->assertCount(200, $tokens->unique());
    }

    public function test_qr_points_to_public_verification_route(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $url = app(QrCodeService::class)->verificationUrl($leaflet->currentQrCode);

        $this->assertStringStartsWith(url('/v/'), $url);
    }

    public function test_staff_can_download_png_for_own_approved_leaflet(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, [], $staff);

        $response = $this->actingAs($staff)->get(route('admin.leaflets.qr.download', $leaflet));
        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $response->getContent());
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_label_sheet_and_certificate_render(): void
    {
        $admin = $this->admin();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);

        $this->actingAs($admin)->get(route('admin.leaflets.qr.labels', [$leaflet, 'count' => 4]))->assertOk()->assertSee($leaflet->reference_number);
        $pdf = $this->get(route('admin.leaflets.qr.certificate', $leaflet));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_qr_not_available_before_approval(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending, [], $staff);
        $this->actingAs($staff)->get(route('admin.leaflets.qr.download', $leaflet))->assertForbidden();
    }

    public function test_regeneration_invalidates_old_credentials(): void
    {
        $admin = $this->admin();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $oldToken = $leaflet->currentQrCode->plainToken();

        $this->actingAs($admin)->post(route('admin.leaflets.qr.regenerate', $leaflet), ['reason' => 'Printed codes were defaced.'])->assertRedirect();

        $leaflet->refresh();
        $this->assertSame(2, $leaflet->currentQrCode->version);
        $this->assertSame(1, LeafletQrCode::where('leaflet_id', $leaflet->id)->where('is_current', true)->count());

        auth()->logout();
        $this->get(route('verify.token', $oldToken))->assertOk()->assertSee('INVALID');
        $this->get(route('verify.token', $leaflet->currentQrCode->plainToken()))->assertOk()->assertSee('VALID');
        $this->assertDatabaseHas('verification_logs', ['reason' => 'credential_superseded']);
    }

    public function test_staff_cannot_regenerate_qr(): void
    {
        $staff = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active, [], $staff);
        $this->actingAs($staff)->post(route('admin.leaflets.qr.regenerate', $leaflet), ['reason' => 'Trying to regenerate'])->assertForbidden();
    }

    public function test_replacing_approved_document_invalidates_qr_and_requires_reapproval(): void
    {
        $admin = $this->admin();
        $leaflet = $this->makeLeaflet(LeafletStatus::Active);
        $oldToken = $leaflet->currentQrCode->plainToken();

        $this->actingAs($admin)->post(route('admin.leaflets.replace-document', $leaflet), [
            'document' => $this->pdf('new.pdf'), 'reason' => 'Corrected venue on page one.', 'confirm' => '1',
        ])->assertRedirect();

        $leaflet->refresh();
        $this->assertSame(LeafletStatus::Pending, $leaflet->status);
        $this->assertNull($leaflet->currentQrCode);
        $this->assertSame(2, $leaflet->document_version);

        auth()->logout();
        $this->get(route('verify.token', $oldToken))->assertSee('INVALID');
    }
}
