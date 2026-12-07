<?php

namespace App\Models;

use Database\Factories\LeafletCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeafletCategory extends Model
{
    /** @use HasFactory<LeafletCategoryFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function leaflets(): HasMany
    {
        return $this->hasMany(Leaflet::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** A category is "in use" if any leaflet (including archived ones) references it. */
    public function isInUse(): bool
    {
        return Leaflet::withTrashed()->where('leaflet_category_id', $this->id)->exists();
    }
}
