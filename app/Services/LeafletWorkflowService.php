<?php

namespace App\Services;

use App\Enums\LeafletStatus;
use App\Exceptions\WorkflowException;
use App\Models\Leaflet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Leaflet lifecycle:
 *
 *   DRAFT → PENDING → APPROVED → ACTIVE → EXPIRED (automatic)
 *              ↘ REJECTED        ↘ REVOKED → (restore) ACTIVE
 *              ↘ DRAFT (correction requested)
 *
 * APPROVED means approved but the issue date is still in the future; it is
 * promoted to ACTIVE automatically once the issue date arrives.
 */
class LeafletWorkflowService
{
    public function __construct(
        private LeafletService $leaflets,
        private QrCodeService $qr,
        private AuditLogger $audit,
    ) {}

    public function submit(Leaflet $leaflet, User $user): Leaflet
    {
        $this->assertStatus($leaflet, [LeafletStatus::Draft], 'Only draft leaflets can be submitted for approval.');

        return $this->transition($leaflet, $user, LeafletStatus::Pending, 'submitted', null, function (Leaflet $l) use ($user) {
            $l->submitted_by = $user->id;
            $l->submitted_at = now();
            $l->review_note = null;
            $l->rejection_reason = null;
        });
    }

    public function approve(Leaflet $leaflet, User $user, ?string $comment = null): Leaflet
    {
        $this->assertStatus($leaflet, [LeafletStatus::Pending], 'Only pending leaflets can be approved.');

        if ($leaflet->hasExpiredOn()) {
            throw new WorkflowException('This leaflet\'s expiry date has already passed. Ask the submitter to correct it before approval.');
        }

        $target = $leaflet->issue_date->isFuture() ? LeafletStatus::Approved : LeafletStatus::Active;

        return DB::transaction(function () use ($leaflet, $user, $comment, $target) {
            $this->transition($leaflet, $user, $target, 'approved', $comment, function (Leaflet $l) use ($user) {
                $l->approved_by = $user->id;
                $l->approved_at = now();
                $l->rejection_reason = null;
                $l->review_note = null;
            });

            // QR credentials are generated automatically on approval.
            $this->qr->issue($leaflet, $user, 'Superseded by new approval');
            $this->leaflets->history($leaflet, $user, 'qr_generated', null, null, 'Verification QR code issued');

            return $leaflet;
        });
    }

    public function reject(Leaflet $leaflet, User $user, string $reason): Leaflet
    {
        $this->assertStatus($leaflet, [LeafletStatus::Pending], 'Only pending leaflets can be rejected.');

        return $this->transition($leaflet, $user, LeafletStatus::Rejected, 'rejected', $reason, function (Leaflet $l) use ($user, $reason) {
            $l->rejected_by = $user->id;
            $l->rejected_at = now();
            $l->rejection_reason = $reason;
        });
    }

    public function requestCorrection(Leaflet $leaflet, User $user, string $note): Leaflet
    {
        $this->assertStatus($leaflet, [LeafletStatus::Pending], 'Corrections can only be requested on pending leaflets.');

        return $this->transition($leaflet, $user, LeafletStatus::Draft, 'correction_requested', $note, function (Leaflet $l) use ($note) {
            $l->review_note = $note;
        });
    }

    public function revoke(Leaflet $leaflet, User $user, string $reason): Leaflet
    {
        $this->assertStatus($leaflet, [LeafletStatus::Active, LeafletStatus::Approved, LeafletStatus::Expired], 'Only approved leaflets can be revoked.');

        return $this->transition($leaflet, $user, LeafletStatus::Revoked, 'revoked', $reason, function (Leaflet $l) use ($user, $reason) {
            $l->revoked_by = $user->id;
            $l->revoked_at = now();
            $l->revocation_reason = $reason;
        });
    }

    public function restore(Leaflet $leaflet, User $user, ?string $comment = null): Leaflet
    {
        $this->assertStatus($leaflet, [LeafletStatus::Revoked], 'Only revoked leaflets can be restored.');

        $target = match (true) {
            $leaflet->hasExpiredOn() => LeafletStatus::Expired,
            $leaflet->issue_date->isFuture() => LeafletStatus::Approved,
            default => LeafletStatus::Active,
        };

        return $this->transition($leaflet, $user, $target, 'restored', $comment, function (Leaflet $l) {
            $l->revoked_by = null;
            $l->revoked_at = null;
            $l->revocation_reason = null;
        });
    }

    /**
     * Replace the document of an approved leaflet. The old QR code is
     * invalidated immediately and the leaflet must be re-approved.
     */
    public function replaceApprovedDocument(Leaflet $leaflet, User $user, UploadedFile $file, string $reason): Leaflet
    {
        $this->assertStatus($leaflet, [LeafletStatus::Approved, LeafletStatus::Active], 'Only approved or active leaflets use this action.');

        return DB::transaction(function () use ($leaflet, $user, $file, $reason) {
            $from = $leaflet->status;
            $leaflet->forceFill($this->leaflets->storeDocument($leaflet, $file, $leaflet->document_version + 1));
            $leaflet->forceFill([
                'status' => LeafletStatus::Pending,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
                'approved_by' => null,
                'approved_at' => null,
                'updated_by' => $user->id,
            ])->save();

            $leaflet->qrCodes()->where('is_current', true)->update([
                'is_current' => false,
                'invalidated_at' => now(),
                'invalidation_reason' => 'Document replaced',
            ]);

            $this->leaflets->history($leaflet, $user, 'document_replaced', $from, LeafletStatus::Pending,
                "Document replaced (version {$leaflet->document_version}): {$reason}");
            $this->audit->log('leaflet.document_replaced', "Replaced document of {$leaflet->reference_number}; re-approval required", $leaflet, [
                'reason' => $reason, 'document_version' => $leaflet->document_version,
            ], $user);

            return $leaflet;
        });
    }

    public function regenerateQr(Leaflet $leaflet, User $user, string $reason): void
    {
        if (! $leaflet->status->isApprovedFamily()) {
            throw new WorkflowException('QR codes can only be issued for approved leaflets.');
        }

        DB::transaction(function () use ($leaflet, $user, $reason) {
            $qr = $this->qr->issue($leaflet, $user, 'Regenerated: '.$reason);
            $this->leaflets->history($leaflet, $user, 'qr_regenerated', null, null, "QR code regenerated (version {$qr->version}): {$reason}");
            $this->audit->log('leaflet.qr_regenerated', "Regenerated QR code for {$leaflet->reference_number}; previous codes invalidated", $leaflet, [
                'reason' => $reason, 'version' => $qr->version,
            ], $user);
        });
    }

    /** Generate a QR for an approved leaflet that has none (e.g. legacy data). */
    public function generateMissingQr(Leaflet $leaflet, User $user): void
    {
        if (! $leaflet->status->isApprovedFamily()) {
            throw new WorkflowException('QR codes can only be issued for approved leaflets.');
        }
        if ($leaflet->currentQrCode()->exists()) {
            throw new WorkflowException('This leaflet already has an active QR code.');
        }

        DB::transaction(function () use ($leaflet, $user) {
            $this->qr->issue($leaflet, $user);
            $this->leaflets->history($leaflet, $user, 'qr_generated', null, null, 'Verification QR code issued');
            $this->audit->log('leaflet.qr_generated', "Generated QR code for {$leaflet->reference_number}", $leaflet, [], $user);
        });
    }

    /**
     * Promote APPROVED → ACTIVE when the issue date arrives and
     * ACTIVE/APPROVED → EXPIRED once the expiry date has passed.
     *
     * @return array{activated:int, expired:int}
     */
    public function syncScheduledStatuses(): array
    {
        $today = now()->toDateString();
        $counts = ['activated' => 0, 'expired' => 0];

        Leaflet::query()
            ->whereIn('status', [LeafletStatus::Active->value, LeafletStatus::Approved->value])
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', $today)
            ->get()->each(function (Leaflet $l) use (&$counts) {
                $from = $l->status;
                $l->forceFill(['status' => LeafletStatus::Expired])->save();
                $this->leaflets->history($l, null, 'expired', $from, LeafletStatus::Expired, 'Expiry date passed (automatic)');
                $counts['expired']++;
            });

        Leaflet::query()
            ->where('status', LeafletStatus::Approved->value)
            ->whereDate('issue_date', '<=', $today)
            ->get()->each(function (Leaflet $l) use (&$counts) {
                $l->forceFill(['status' => LeafletStatus::Active])->save();
                $this->leaflets->history($l, null, 'activated', LeafletStatus::Approved, LeafletStatus::Active, 'Issue date reached (automatic)');
                $counts['activated']++;
            });

        return $counts;
    }

    // ---------------------------------------------------------------------

    private function transition(Leaflet $leaflet, User $user, LeafletStatus $to, string $action, ?string $comment, ?callable $mutate = null): Leaflet
    {
        return DB::transaction(function () use ($leaflet, $user, $to, $action, $comment, $mutate) {
            // Re-read with a lock so two reviewers can't act on the same leaflet concurrently.
            $locked = Leaflet::query()->whereKey($leaflet->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== $leaflet->status) {
                throw new WorkflowException('This leaflet was changed by someone else. Please reload and try again.');
            }

            $from = $leaflet->status;
            if ($mutate) {
                $mutate($leaflet);
            }
            $leaflet->status = $to;
            $leaflet->save();

            $this->leaflets->history($leaflet, $user, $action, $from, $to, $comment);
            $this->audit->log('leaflet.'.$action, ucfirst(str_replace('_', ' ', $action))." leaflet {$leaflet->reference_number}", $leaflet, array_filter([
                'from' => $from->value,
                'to' => $to->value,
                'comment' => $comment,
            ]), $user);

            return $leaflet;
        });
    }

    private function assertStatus(Leaflet $leaflet, array $allowed, string $message): void
    {
        if (! in_array($leaflet->status, $allowed, true)) {
            throw new WorkflowException($message);
        }
    }
}
