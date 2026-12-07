<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A verification credential for a leaflet. The raw token is never stored in
 * plain text: lookup is done via its SHA-256 hash and the token itself is kept
 * encrypted (APP_KEY) only so authorised staff can re-download the QR image.
 */
class LeafletQrCode extends Model
{
    protected $guarded = ['*'];

    protected $hidden = ['token_hash', 'token_encrypted'];

    protected function casts(): array
    {
        return [
            'token_encrypted' => 'encrypted',
            'is_current' => 'boolean',
            'invalidated_at' => 'datetime',
        ];
    }

    public function leaflet(): BelongsTo
    {
        return $this->belongsTo(Leaflet::class)->withTrashed();
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function plainToken(): string
    {
        return $this->token_encrypted;
    }
}
