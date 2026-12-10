<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanAction extends Model
{
    protected $fillable = [
        'spatial_plan_id',
        'feature_id',
        'action',
        'priority',
        'restriction_status',
        'target_date',
        'rationale',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
        ];
    }

    public function spatialPlan(): BelongsTo
    {
        return $this->belongsTo(SpatialPlan::class, 'spatial_plan_id');
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(SpatialFeature::class, 'feature_id');
    }
}
