<?php

namespace App\Models;

use App\Enums\LeafletStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Immutable history of workflow actions performed on a leaflet. */
class LeafletApproval extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'from_status' => LeafletStatus::class,
            'to_status' => LeafletStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function leaflet(): BelongsTo
    {
        return $this->belongsTo(Leaflet::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return ucwords(str_replace('_', ' ', $this->action));
    }

    public function actionIcon(): string
    {
        return match ($this->action) {
            'created' => 'bi-plus-circle',
            'submitted' => 'bi-send',
            'approved' => 'bi-check2-circle',
            'activated' => 'bi-broadcast',
            'rejected' => 'bi-x-circle',
            'correction_requested' => 'bi-arrow-counterclockwise',
            'revoked' => 'bi-slash-circle',
            'restored' => 'bi-arrow-repeat',
            'expired' => 'bi-clock-history',
            'document_replaced' => 'bi-file-earmark-arrow-up',
            'qr_generated', 'qr_regenerated' => 'bi-qr-code',
            'updated' => 'bi-pencil',
            default => 'bi-dot',
        };
    }
}
