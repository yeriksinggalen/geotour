<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalysisRun extends Model
{
    protected $fillable = [
        'destination_id',
        'created_by',
        'method',
        'parameters_json',
        'status',
        'run_at',
        'source_snapshot',
        'restriction_status',
    ];

    protected function casts(): array
    {
        return [
            'parameters_json' => 'array',
            'source_snapshot' => 'array',
            'run_at' => 'datetime',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(AnalysisCriterion::class, 'analysis_run_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AnalysisScore::class, 'analysis_run_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(AnalysisResult::class, 'analysis_run_id');
    }

    public function spatialPlans(): HasMany
    {
        return $this->hasMany(SpatialPlan::class, 'analysis_run_id');
    }
}
