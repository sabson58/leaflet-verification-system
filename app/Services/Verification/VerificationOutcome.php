<?php

namespace App\Services\Verification;

use App\Enums\VerificationMethod;
use App\Enums\VerificationResult;
use App\Models\Leaflet;
use App\Models\VerificationLog;
use Illuminate\Support\Carbon;

/** Immutable result of one verification attempt, passed to the result view. */
final class VerificationOutcome
{
    public function __construct(
        public readonly VerificationResult $result,
        public readonly VerificationMethod $method,
        public readonly ?Leaflet $leaflet,
        public readonly string $reason,
        public readonly string $message,
        public readonly Carbon $checkedAt,
        public readonly ?string $submittedReference = null,
        public ?VerificationLog $log = null,
    ) {}

    public function isValid(): bool
    {
        return $this->result === VerificationResult::Valid;
    }

    /** Registered leaflets whose details may be shown (valid, expired, revoked). */
    public function showsLeafletDetails(): bool
    {
        return $this->leaflet !== null && in_array($this->result, [
            VerificationResult::Valid, VerificationResult::Expired, VerificationResult::Revoked,
        ], true);
    }

    /** The document is only downloadable when the leaflet is valid AND flagged public. */
    public function documentIsPublic(): bool
    {
        return $this->isValid() && $this->leaflet?->document_is_public === true;
    }
}
