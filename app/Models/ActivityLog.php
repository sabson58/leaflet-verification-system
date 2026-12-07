<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ActivityLog $log) {
            $log->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subjectTypeLabel(): ?string
    {
        return $this->subject_type ? Str::headline(class_basename($this->subject_type)) : null;
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, $s) {
                $q->where(function (Builder $q) use ($s) {
                    $q->where('description', 'like', "%{$s}%")
                        ->orWhere('subject_label', 'like', "%{$s}%");
                });
            })
            ->when($filters['action'] ?? null, fn (Builder $q, $a) => $q->where('action', $a))
            ->when($filters['user'] ?? null, fn (Builder $q, $u) => $q->where('user_id', $u))
            ->when($filters['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d));
    }
}
