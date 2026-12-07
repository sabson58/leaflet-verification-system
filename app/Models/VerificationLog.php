<?php

namespace App\Models;

use App\Enums\VerificationMethod;
use App\Enums\VerificationResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VerificationLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'method' => VerificationMethod::class,
            'result' => VerificationResult::class,
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VerificationLog $log) {
            $log->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function leaflet(): BelongsTo
    {
        return $this->belongsTo(Leaflet::class)->withTrashed();
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(LeafletQrCode::class, 'leaflet_qr_code_id');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, $s) {
                $q->where(function (Builder $q) use ($s) {
                    $q->where('submitted_reference', 'like', "%{$s}%")
                        ->orWhereHas('leaflet', fn ($lq) => $lq->where('reference_number', 'like', "%{$s}%"));
                });
            })
            ->when($filters['result'] ?? null, fn (Builder $q, $r) => $q->where('result', $r))
            ->when($filters['method'] ?? null, fn (Builder $q, $m) => $q->where('method', $m))
            ->when($filters['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d));
    }

    public function reasonLabel(): ?string
    {
        return $this->reason ? ucfirst(str_replace('_', ' ', $this->reason)) : null;
    }
}
