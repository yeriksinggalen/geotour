<?php

namespace App\Services;

use App\Models\Destination;
use App\Models\MonitoringRecord;
use App\Models\SpatialPlan;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class MonitoringService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Record a monitoring observation and automatically evaluate threshold status.
     *
     * @throws ValidationException
     */
    public function record(Destination $destination, User $recorder, array $data): MonitoringRecord
    {
        $plan = null;
        if (! empty($data['spatial_plan_id'])) {
            $plan = SpatialPlan::query()->findOrFail($data['spatial_plan_id']);
            if ($plan->destination_id !== $destination->id) {
                throw ValidationException::withMessages([
                    'spatial_plan_id' => 'Rencana tata ruang yang dipilih tidak sesuai dengan destinasi.',
                ]);
            }
        }

        $value = (float) $data['value'];
        $threshold = (float) $data['threshold'];

        $status = match (true) {
            $threshold > 0 && $value >= $threshold => 'exceeded',
            $threshold > 0 && $value >= ($threshold * 0.85) => 'warning',
            default => 'normal',
        };

        $record = MonitoringRecord::query()->create([
            'spatial_plan_id' => $plan?->id,
            'destination_id' => $destination->id,
            'recorded_by' => $recorder->id,
            'indicator' => $data['indicator'],
            'value' => $value,
            'unit' => $data['unit'],
            'threshold' => $threshold,
            'observed_at' => $data['observed_at'] ?? now(),
            'status' => $status,
            'evidence_ref' => $data['evidence_ref'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit->log($recorder, 'monitoring.recorded', 'monitoring_record', $record->id, [
            'destination_id' => $destination->id,
            'indicator' => $record->indicator,
            'status' => $status,
        ]);

        Cache::forget('dashboard:summary');

        Cache::forget('dashboard:summary');

        return $record;
    }
}
