<?php

namespace App\Services;

use App\Models\Leaflet;
use App\Models\LeafletQrCode;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\DB;

/**
 * Issues and renders QR verification credentials.
 *
 * - Tokens are 256-bit random values (random_bytes), base64url encoded.
 * - Only the SHA-256 hash is used for lookups; the token itself is stored
 *   encrypted so the QR image can be re-rendered for authorised staff.
 * - Regenerating invalidates every earlier credential of the leaflet.
 */
class QrCodeService
{
    public function __construct(private AuditLogger $audit) {}

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function issue(Leaflet $leaflet, ?User $by = null, string $reason = 'Initial issue'): LeafletQrCode
    {
        return DB::transaction(function () use ($leaflet, $by, $reason) {
            $previous = $leaflet->qrCodes()->where('is_current', true)->lockForUpdate()->get();
            foreach ($previous as $old) {
                $old->forceFill([
                    'is_current' => false,
                    'invalidated_at' => now(),
                    'invalidation_reason' => $reason,
                ])->save();
            }

            $token = $this->generateToken();
            $version = (int) $leaflet->qrCodes()->max('version') + 1;

            $qr = new LeafletQrCode;
            $qr->forceFill([
                'leaflet_id' => $leaflet->id,
                'token_hash' => self::hashToken($token),
                'token_encrypted' => $token,
                'version' => $version,
                'document_hash' => $leaflet->document_hash,
                'is_current' => true,
                'generated_by' => $by?->id,
            ])->save();

            $leaflet->unsetRelation('currentQrCode');

            return $qr;
        });
    }

    public function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public function verificationUrl(LeafletQrCode $qr): string
    {
        return route('verify.token', ['token' => $qr->plainToken()]);
    }

    public function png(LeafletQrCode $qr, int $size = 420, bool $withLabel = true): string
    {
        $builder = new Builder(
            writer: new PngWriter,
            data: $this->verificationUrl($qr),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 14,
            foregroundColor: new Color(11, 37, 69),
            backgroundColor: new Color(255, 255, 255),
            labelText: $withLabel ? $qr->leaflet->reference_number : '',
        );

        return $builder->build()->getString();
    }

    public function dataUri(LeafletQrCode $qr, int $size = 420, bool $withLabel = false): string
    {
        return 'data:image/png;base64,'.base64_encode($this->png($qr, $size, $withLabel));
    }
}
