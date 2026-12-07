<?php

namespace App\Enums;

enum VerificationResult: string
{
    case Valid = 'valid';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case Invalid = 'invalid';
    case Pending = 'pending';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Authentic & Valid',
            self::Expired => 'Expired',
            self::Revoked => 'Revoked',
            self::Invalid => 'Not Authenticated',
            self::Pending => 'Not Yet Approved',
            self::Rejected => 'Not Approved',
        };
    }

    public function shortLabel(): string
    {
        return strtoupper($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Expired => 'orange',
            self::Revoked => 'dark',
            self::Invalid => 'danger',
            self::Pending => 'warning',
            self::Rejected => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Valid => 'bi-patch-check-fill',
            self::Expired => 'bi-clock-history',
            self::Revoked => 'bi-slash-circle-fill',
            self::Invalid => 'bi-x-octagon-fill',
            self::Pending => 'bi-hourglass-split',
            self::Rejected => 'bi-shield-x',
        };
    }

    public function isSuccessful(): bool
    {
        return $this === self::Valid;
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->shortLabel()])->all();
    }
}
