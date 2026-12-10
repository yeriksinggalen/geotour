<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitObservation extends Model
{
    protected $fillable = [
        'destination_id',
        'observed_at',
        'visitor_count',
        'period_type',
        'source',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'observed_at' => 'date',
            'visitor_count' => 'integer',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
