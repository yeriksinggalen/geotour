<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SpatialPlan extends Model
{
    protected $fillable = [
        'destination_id',
        'analysis_run_id',
        'created_by',
        'title',
        'version',
        'status',
        'parent_plan_id',
        'summary',
        'submitted_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function analysisRun(): BelongsTo
    {
        return $this->belongsTo(AnalysisRun::class, 'analysis_run_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parentPlan(): BelongsTo
    {
        return $this->belongsTo(SpatialPlan::class, 'parent_plan_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SpatialPlan::class, 'parent_plan_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(PlanAction::class, 'spatial_plan_id');
    }

    public function decision(): HasOne
    {
        return $this->hasOne(Decision::class, 'spatial_plan_id');
    }

    public function monitoringRecords(): HasMany
    {
        return $this->hasMany(MonitoringRecord::class, 'spatial_plan_id');
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }
}
