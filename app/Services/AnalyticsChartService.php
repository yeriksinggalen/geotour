<?php

namespace App\Services;

use App\Models\MonitoringRecord;
use App\Models\VisitObservation;
use Illuminate\Support\Collection;

class AnalyticsChartService
{
    /**
     * Build 30-day visitor trend, carrying capacity pressure, and monitoring status breakdown.
     *
     * @return array{
     *     visitTrend: Collection<int, array{date: string, label: string, total: int, avg: int, records: int}>,
     *     capacityPressure: Collection<int, array{name: string, code: string, ratio: int, raw_ratio: int, status: string, indicator: string, value: float, threshold: float, unit: string, evidence_ref: string|null}>,
     *     monitoringSummary: Collection<string, int>
     * }
     */
    public function build(int|string|null $destinationId = null, int $days = 30): array
    {
        $cutoff = now()->subDays($days - 1)->toDateString();

        $rows = VisitObservation::query()
            ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
            ->where('observed_at', '>=', $cutoff)
            ->orderBy('observed_at')
            ->get(['observed_at', 'visitor_count'])
            ->groupBy(fn (VisitObservation $v) => $v->observed_at?->toDateString() ?? '');

        $visitTrend = collect();
        for ($d = $days - 1; $d >= 0; $d--) {
            $dateObj = now()->subDays($d);
            $dateKey = $dateObj->toDateString();
            $dayRows = $rows->get($dateKey);

            if ($dayRows && $dayRows->isNotEmpty()) {
                $visitTrend->push([
                    'date' => $dateKey,
                    'label' => $dateObj->format('d M'),
                    'total' => (int) $dayRows->sum('visitor_count'),
                    'avg' => (int) round($dayRows->avg('visitor_count') ?? 0),
                    'records' => $dayRows->count(),
                ]);
            }
        }

        // If filtered destination has observations older than 30 days, fall back gracefully to latest 30 points
        if ($visitTrend->isEmpty()) {
            $visitTrend = VisitObservation::query()
                ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
                ->orderBy('observed_at')
                ->get(['observed_at', 'visitor_count'])
                ->groupBy(fn (VisitObservation $v) => $v->observed_at?->toDateString() ?? '')
                ->map(fn ($group, $dateKey) => [
                    'date' => $dateKey,
                    'label' => $group->first()?->observed_at?->format('d M') ?? $dateKey,
                    'total' => (int) $group->sum('visitor_count'),
                    'avg' => (int) round($group->avg('visitor_count') ?? 0),
                    'records' => $group->count(),
                ])
                ->values()
                ->take(-$days)
                ->values();
        }

        $capacityPressure = MonitoringRecord::query()
            ->with('destination:id,code,name')
            ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
            ->where('threshold', '>', 0)
            ->orderByDesc('observed_at')
            ->get(['destination_id', 'indicator', 'value', 'threshold', 'unit', 'status', 'evidence_ref'])
            ->unique('destination_id')
            ->map(fn (MonitoringRecord $m) => [
                'name' => $m->destination?->name ?? '-',
                'code' => $m->destination?->code ?? '-',
                'ratio' => (int) min(160, round(($m->value / max(1, (float) $m->threshold)) * 100)),
                'raw_ratio' => (int) round(($m->value / max(1, (float) $m->threshold)) * 100),
                'status' => $m->status,
                'indicator' => $m->indicator,
                'value' => (float) $m->value,
                'threshold' => (float) $m->threshold,
                'unit' => $m->unit,
                'evidence_ref' => $m->evidence_ref,
            ])
            ->sortByDesc('raw_ratio')
            ->take(6)
            ->values();

        $monitoringSummary = MonitoringRecord::query()
            ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return compact('visitTrend', 'capacityPressure', 'monitoringSummary');
    }
}
