<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpatialFeature extends Model
{
    protected $fillable = [
        'destination_id',
        'name',
        'feature_type',
        'geometry_json',
        'attributes_json',
        'source',
        'crs',
        'validation_status',
    ];

    protected function casts(): array
    {
        return [
            'geometry_json' => 'array',
            'attributes_json' => 'array',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AnalysisScore::class, 'feature_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(AnalysisResult::class, 'feature_id');
    }

    public function planActions(): HasMany
    {
        return $this->hasMany(PlanAction::class, 'feature_id');
    }

    public function isProtected(): bool
    {
        if (in_array($this->feature_type, ['conservation_zone', 'buffer_zone'], true)) {
            return true;
        }

        $attrs = $this->attributes_json ?? [];

        return (bool) ($attrs['is_protected'] ?? false)
            || ($attrs['restriction_status'] ?? null) === 'prohibited';
    }
}
