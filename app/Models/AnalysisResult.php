<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisResult extends Model
{
    protected $fillable = [
        'analysis_run_id',
        'feature_id',
        'composite_score',
        'capacity_value',
        'visitor_load_ratio',
        'classification',
        'restriction_status',
        'result_json',
    ];

    protected function casts(): array
    {
        return [
            'composite_score' => 'float',
            'capacity_value' => 'float',
            'visitor_load_ratio' => 'float',
            'result_json' => 'array',
        ];
    }

    public function analysisRun(): BelongsTo
    {
        return $this->belongsTo(AnalysisRun::class, 'analysis_run_id');
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(SpatialFeature::class, 'feature_id');
    }
}
