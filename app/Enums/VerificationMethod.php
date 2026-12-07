<?php

namespace App\Enums;

enum VerificationMethod: string
{
    case Manual = 'manual';
    case Qr = 'qr';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Reference Number',
            self::Qr => 'QR Code',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $m) => [$m->value => $m->label()])->all();
    }
}
