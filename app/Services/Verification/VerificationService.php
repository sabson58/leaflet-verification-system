<?php

namespace App\Services\Verification;

use App\Enums\LeafletStatus;
use App\Enums\VerificationMethod;
use App\Enums\VerificationResult;
use App\Models\Leaflet;
use App\Models\LeafletQrCode;
use App\Models\VerificationLog;
use App\Services\QrCodeService;
use App\Services\ReferenceNumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The verification engine. For every attempt it checks, in order:
 *
 *  1. the reference number / token exists;
 *  2. the credential (QR token) belongs to the leaflet and is the current one;
 *  3. the credential was issued for the leaflet's current document;
 *  4. the leaflet has been approved;
 *  5. it is active (issue date reached);
 *  6. the expiry date has not passed;
 *  7. it has not been revoked.
 *
 * Every attempt is logged, including unknown references. Responses never
 * reveal internal identifiers or why a token is malformed.
 */
class VerificationService
{
    public function verifyReference(string $input, ?Request $request = null): VerificationOutcome
    {
        $reference = Str::limit(ReferenceNumberGenerator::normalise($input), 100, '');

        $leaflet = $reference === ''
            ? null
            : Leaflet::query()->with('category')->where('reference_number', $reference)->first();

        $outcome = $leaflet
            ? $this->evaluate($leaflet, VerificationMethod::Manual, $reference)
            : $this->invalid(VerificationMethod::Manual, 'reference_not_found', $reference);

        return $this->record($outcome, $request);
    }

    public function verifyToken(string $token, ?Request $request = null): VerificationOutcome
    {
        $qr = null;

        // Tokens are 43 url-safe characters; reject anything else without touching the DB.
        if (preg_match('/^[A-Za-z0-9_-]{32,64}$/', $token)) {
            $hash = QrCodeService::hashToken($token);
            $candidate = LeafletQrCode::query()->where('token_hash', $hash)->first();
            if ($candidate && hash_equals($candidate->token_hash, $hash)) {
                $qr = $candidate;
            }
        }

        if (! $qr) {
            return $this->record($this->invalid(VerificationMethod::Qr, 'token_not_found'), $request);
        }

        $leaflet = Leaflet::query()->with('category')->find($qr->leaflet_id); // excludes archived

        if (! $leaflet) {
            $outcome = $this->invalid(VerificationMethod::Qr, 'leaflet_unavailable');
        } elseif (! $qr->is_current) {
            $outcome = $this->invalid(VerificationMethod::Qr, 'credential_superseded', $leaflet->reference_number,
                'This QR code has been replaced or withdrawn by the institution and is no longer a valid credential. Please obtain the current official copy of the leaflet.');
        } elseif (! hash_equals($qr->document_hash, $leaflet->document_hash)) {
            $outcome = $this->invalid(VerificationMethod::Qr, 'document_changed', $leaflet->reference_number,
                'This QR code does not match the currently registered version of the leaflet.');
        } else {
            $outcome = $this->evaluate($leaflet, VerificationMethod::Qr, $leaflet->reference_number);
        }

        return $this->record($outcome, $request, $qr);
    }

    /** Apply the status / validity rules to an identified leaflet. */
    public function evaluate(Leaflet $leaflet, VerificationMethod $method, ?string $submitted): VerificationOutcome
    {
        $now = now();

        [$result, $reason, $message] = match ($leaflet->status) {
            LeafletStatus::Draft, LeafletStatus::Pending => [
                VerificationResult::Pending, 'not_approved',
                'This reference exists but the leaflet has not received institutional approval. Do not treat it as an official publication.',
            ],
            LeafletStatus::Approved => [
                VerificationResult::Pending, 'not_yet_active',
                'This leaflet has been approved but is not yet in circulation. It becomes valid on its official issue date.',
            ],
            LeafletStatus::Rejected => [
                VerificationResult::Rejected, 'rejected',
                'This leaflet was not approved for public circulation. Do not treat it as an official publication.',
            ],
            LeafletStatus::Revoked => [
                VerificationResult::Revoked, 'revoked',
                'This leaflet was issued by the institution but has since been officially withdrawn. Its contents should no longer be relied upon.',
            ],
            LeafletStatus::Expired => [
                VerificationResult::Expired, 'expired',
                'This leaflet is genuinely registered, but its validity period has ended. It is no longer valid.',
            ],
            LeafletStatus::Active => $leaflet->hasExpiredOn($now)
                ? [VerificationResult::Expired, 'expired', 'This leaflet is genuinely registered, but its validity period has ended. It is no longer valid.']
                : ($leaflet->issue_date->isAfter($now->copy()->endOfDay())
                    ? [VerificationResult::Pending, 'not_yet_active', 'This leaflet has been approved but is not yet in circulation.']
                    : [VerificationResult::Valid, 'authentic', 'This leaflet is an authentic publication of the institution and is currently valid.']),
        };

        return new VerificationOutcome($result, $method, $leaflet, $reason, $message, $now, $submitted);
    }

    private function invalid(VerificationMethod $method, string $reason, ?string $submitted = null, ?string $message = null): VerificationOutcome
    {
        return new VerificationOutcome(
            VerificationResult::Invalid,
            $method,
            null,
            $reason,
            $message ?? 'The leaflet could not be authenticated. No official record matches the details provided. Treat this leaflet as potentially fake and contact the institution.',
            now(),
            $submitted,
        );
    }

    private function record(VerificationOutcome $outcome, ?Request $request, ?LeafletQrCode $qr = null): VerificationOutcome
    {
        $log = new VerificationLog;
        $log->forceFill([
            'leaflet_id' => $outcome->leaflet?->id ?? $qr?->leaflet_id,
            'leaflet_qr_code_id' => $qr?->id,
            'submitted_reference' => $outcome->submittedReference,
            'method' => $outcome->method,
            'result' => $outcome->result,
            'reason' => $outcome->reason,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
            'created_at' => $outcome->checkedAt,
        ])->save();

        $outcome->log = $log;

        return $outcome;
    }
}
