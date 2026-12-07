<?php

namespace App\Models;

use App\Enums\LeafletStatus;
use Database\Factories\LeafletFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Leaflet extends Model
{
    /** @use HasFactory<LeafletFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Only descriptive fields are mass assignable. Workflow fields (status,
     * approved_by, reference_number, document metadata...) are always set
     * explicitly by the service layer.
     */
    protected $fillable = [
        'title', 'description', 'leaflet_category_id', 'faculty', 'department',
        'issuing_office', 'issue_date', 'expiry_date', 'document_is_public',
    ];

    protected function casts(): array
    {
        return [
            'status' => LeafletStatus::class,
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'document_is_public' => 'boolean',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Leaflet $leaflet) {
            $leaflet->uuid ??= (string) Str::uuid();
        });
    }

    /** Admin URLs use the UUID, never the sequential primary key. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ---- Relationships -------------------------------------------------

    public function category(): BelongsTo
    {
        return $this->belongsTo(LeafletCategory::class, 'leaflet_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(LeafletQrCode::class)->latest('version');
    }

    public function currentQrCode(): HasOne
    {
        return $this->hasOne(LeafletQrCode::class)->where('is_current', true);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(LeafletApproval::class)->latest('created_at')->latest('id');
    }

    public function verificationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class);
    }

    // ---- Scopes --------------------------------------------------------

    public function scopeStatus(Builder $query, LeafletStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof LeafletStatus ? $status->value : $status);
    }

    /** Apply the standard admin/report filters from a request-like array. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, $search) {
                $q->where(function (Builder $q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('issuing_office', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $s) => $q->where('status', $s))
            ->when($filters['category'] ?? null, fn (Builder $q, $c) => $q->whereHas('category', fn ($cq) => $cq->where('slug', $c)))
            ->when($filters['department'] ?? null, fn (Builder $q, $d) => $q->where('department', $d))
            ->when($filters['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('issue_date', '>=', $d))
            ->when($filters['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('issue_date', '<=', $d));
    }

    // ---- Helpers -------------------------------------------------------

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }

    public function hasExpiredOn(?Carbon $date = null): bool
    {
        $date ??= now();

        return $this->expiry_date !== null && $this->expiry_date->endOfDay()->lt($date);
    }

    public function documentSizeForHumans(): string
    {
        $bytes = (int) $this->document_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1).' '.$units[$i];
    }

    public function isImageDocument(): bool
    {
        return str_starts_with((string) $this->document_mime, 'image/');
    }
}
