<?php

namespace App\Http\Controllers;

use App\Models\AnalysisResult;
use App\Models\Destination;
use App\Models\MonitoringRecord;
use App\Models\SpatialPlan;
use App\Services\AnalyticsChartService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request, AnalyticsChartService $chartService): View
    {
        $destinationId = $request->query('destination_id');

        $allDestinations = Destination::query()->orderBy('name')->get(['id', 'name', 'code']);

        $destinations = Destination::query()
            ->withCount(['spatialFeatures', 'visitObservations', 'analysisRuns', 'spatialPlans', 'monitoringRecords', 'cameras'])
            ->with([
                'analysisRuns' => fn ($q) => $q->latest('run_at')->limit(1),
                'spatialPlans' => fn ($q) => $q->with('decision')->latest()->limit(1),
                'monitoringRecords' => fn ($q) => $q->latest('observed_at')->limit(1),
            ])
            ->when($destinationId, fn ($q) => $q->where('id', $destinationId))
            ->orderBy('name')
            ->paginate(10, ['*'], 'dest_page')
            ->withQueryString();

        $evidenceDestinations = Destination::query()
            ->withCount(['cameras'])
            ->with([
                'analysisRuns' => fn ($q) => $q->latest('run_at')->limit(1),
                'spatialPlans' => fn ($q) => $q->with('decision')->latest()->limit(1),
                'monitoringRecords' => fn ($q) => $q->latest('observed_at')->limit(1),
            ])
            ->when($destinationId, fn ($q) => $q->where('id', $destinationId))
            ->when(! $destinationId, fn ($q) => $q->whereHas('monitoringRecords')->orWhereHas('cameras'))
            ->orderBy('id')
            ->limit(6)
            ->get();

        $plans = SpatialPlan::query()
            ->with(['destination', 'decision.decider'])
            ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
            ->latest()
            ->paginate(10, ['*'], 'plan_page')
            ->withQueryString();

        $alerts = MonitoringRecord::query()
            ->with(['destination', 'spatialPlan'])
            ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
            ->latest('observed_at')
            ->limit(15)
            ->get();

        $charts = $chartService->build($destinationId, 30);

        return view('reports.index', [
            'allDestinations' => $allDestinations,
            'destinations' => $destinations,
            'evidenceDestinations' => $evidenceDestinations,
            'plans' => $plans,
            'alerts' => $alerts,
            'destinationId' => $destinationId,
            'visitTrend' => $charts['visitTrend'],
            'capacityPressure' => $charts['capacityPressure'],
            'monitoringSummary' => $charts['monitoringSummary'],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $dataset = $request->query('dataset', 'analysis_results');
        $destinationId = $request->query('destination_id');

        $this->audit->log($request->user(), 'report.exported', 'report', null, [
            'dataset' => $dataset,
            'destination_id' => $destinationId,
        ]);

        $filename = "geotour-{$dataset}-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($dataset, $destinationId) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for proper Excel encoding
            fwrite($handle, "\xEF\xBB\xBF");

            if ($dataset === 'plans') {
                fputcsv($handle, ['ID', 'Destinasi', 'Judul', 'Versi', 'Status', 'Keputusan', 'Pengambil Keputusan', 'Tanggal Keputusan']);
                SpatialPlan::query()
                    ->with(['destination', 'decision.decider'])
                    ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
                    ->orderBy('id')
                    ->chunk(100, function ($rows) use ($handle) {
                        foreach ($rows as $plan) {
                            fputcsv($handle, $this->sanitizeRow([
                                $plan->id,
                                $plan->destination?->name,
                                $plan->title,
                                $plan->version,
                                $plan->status,
                                $plan->decision?->outcome ?? '-',
                                $plan->decision?->decider?->name ?? '-',
                                $plan->decision?->decided_at?->toIso8601String() ?? '-',
                            ]));
                        }
                    });
            } elseif ($dataset === 'monitoring') {
                fputcsv($handle, ['ID', 'Destinasi', 'Indikator', 'Nilai', 'Unit', 'Ambang Batas', 'Status', 'Waktu Observasi', 'Referensi']);
                MonitoringRecord::query()
                    ->with('destination')
                    ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
                    ->orderByDesc('observed_at')
                    ->chunk(100, function ($rows) use ($handle) {
                        foreach ($rows as $rec) {
                            fputcsv($handle, $this->sanitizeRow([
                                $rec->id,
                                $rec->destination?->name,
                                $rec->indicator,
                                $rec->value,
                                $rec->unit,
                                $rec->threshold,
                                $rec->status,
                                $rec->observed_at?->toIso8601String(),
                                $rec->evidence_ref ?? '-',
                            ]));
                        }
                    });
            } else {
                fputcsv($handle, ['Run ID', 'Destinasi', 'Fitur', 'Tipe Fitur', 'Skor Komposit', 'Kapasitas', 'Rasio Beban', 'Klasifikasi', 'Pembatasan']);
                AnalysisResult::query()
                    ->with(['analysisRun.destination', 'feature'])
                    ->when($destinationId, fn ($q) => $q->whereHas('analysisRun', fn ($r) => $r->where('destination_id', $destinationId)))
                    ->orderBy('id')
                    ->chunk(100, function ($rows) use ($handle) {
                        foreach ($rows as $res) {
                            fputcsv($handle, $this->sanitizeRow([
                                $res->analysis_run_id,
                                $res->analysisRun?->destination?->name,
                                $res->feature?->name,
                                $res->feature?->feature_type,
                                $res->composite_score,
                                $res->capacity_value,
                                $res->visitor_load_ratio,
                                $res->classification,
                                $res->restriction_status,
                            ]));
                        }
                    });
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR).
     */
    private function sanitizeRow(array $row): array
    {
        return array_map(function ($cell) {
            if (! is_string($cell) || $cell === '') {
                return $cell;
            }

            if (preg_match('/^[=+\-@\t\r]/', $cell) === 1) {
                return "'".$cell;
            }

            return $cell;
        }, $row);
    }
}
