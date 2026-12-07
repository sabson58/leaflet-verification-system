<?php

namespace App\Enums;

enum LeafletStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';   // approved, issue date not yet reached
    case Active = 'active';       // approved and in circulation
    case Rejected = 'rejected';
    case Revoked = 'revoked';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Pending Approval',
            self::Approved => 'Approved (Scheduled)',
            self::Active => 'Active',
            self::Rejected => 'Rejected',
            self::Revoked => 'Revoked',
            self::Expired => 'Expired',
        };
    }

    /** Bootstrap colour key used by the status badge component. */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Pending => 'warning',
            self::Approved => 'info',
            self::Active => 'success',
            self::Rejected => 'danger',
            self::Revoked => 'dark',
            self::Expired => 'orange',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Draft => 'bi-pencil-square',
            self::Pending => 'bi-hourglass-split',
            self::Approved => 'bi-calendar-check',
            self::Active => 'bi-patch-check-fill',
            self::Rejected => 'bi-x-octagon',
            self::Revoked => 'bi-slash-circle',
            self::Expired => 'bi-clock-history',
        };
    }

    /** Statuses whose details may be edited by the owner. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }

    /** Statuses that have been through approval (a QR code exists). */
    public function isApprovedFamily(): bool
    {
        return in_array($this, [self::Approved, self::Active, self::Expired, self::Revoked], true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
