<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisScore extends Model
{
    protected $fillable = [
        'analysis_run_id',
        'criterion_id',
        'feature_id',
        'raw_score',
        'weighted_score',
    ];

    protected function casts(): array
    {
        return [
            'raw_score' => 'float',
            'weighted_score' => 'float',
        ];
    }

    public function analysisRun(): BelongsTo
    {
        return $this->belongsTo(AnalysisRun::class, 'analysis_run_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(AnalysisCriterion::class, 'criterion_id');
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(SpatialFeature::class, 'feature_id');
    }
}
