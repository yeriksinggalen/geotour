<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalysisCriterion extends Model
{
    protected $table = 'analysis_criteria';

    protected $fillable = [
        'analysis_run_id',
        'code',
        'name',
        'weight',
        'scale',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
        ];
    }

    public function analysisRun(): BelongsTo
    {
        return $this->belongsTo(AnalysisRun::class, 'analysis_run_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AnalysisScore::class, 'criterion_id');
    }
}
