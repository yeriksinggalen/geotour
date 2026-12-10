<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringRecord extends Model
{
    protected $fillable = [
        'spatial_plan_id',
        'destination_id',
        'recorded_by',
        'indicator',
        'value',
        'unit',
        'threshold',
        'observed_at',
        'status',
        'evidence_ref',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'threshold' => 'float',
            'observed_at' => 'datetime',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function spatialPlan(): BelongsTo
    {
        return $this->belongsTo(SpatialPlan::class, 'spatial_plan_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
