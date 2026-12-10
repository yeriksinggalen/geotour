<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\MonitoringRecord;
use App\Models\SpatialPlan;
use App\Services\MonitoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function __construct(
        private readonly MonitoringService $monitoringService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $destinationId = $request->query('destination_id');

        $records = MonitoringRecord::query()
            ->with(['destination', 'spatialPlan', 'recorder'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($destinationId, fn ($q) => $q->where('destination_id', $destinationId))
            ->latest('observed_at')
            ->paginate(12)
            ->withQueryString();

        $destinations = Destination::query()->orderBy('name')->get();
        $plans = SpatialPlan::query()->with('destination')->latest()->get();

        $summary = [
            'normal' => MonitoringRecord::query()->where('status', 'normal')->count(),
            'warning' => MonitoringRecord::query()->where('status', 'warning')->count(),
            'exceeded' => MonitoringRecord::query()->where('status', 'exceeded')->count(),
        ];

        return view('monitoring.index', compact('records', 'destinations', 'plans', 'summary', 'status', 'destinationId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'destination_id' => ['required', 'exists:destinations,id'],
            'spatial_plan_id' => ['nullable', 'exists:spatial_plans,id'],
            'indicator' => ['required', 'string', 'max:120'],
            'value' => ['required', 'numeric'],
            'unit' => ['required', 'string', 'max:40'],
            'threshold' => ['required', 'numeric', 'min:0.0001'],
            'observed_at' => ['required', 'date'],
            'evidence_ref' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $destination = Destination::query()->findOrFail($validated['destination_id']);
        $record = $this->monitoringService->record($destination, $request->user(), $validated);

        $msg = $record->status === 'exceeded'
            ? 'Observasi dicatat: PERINGATAN — Ambang batas terlampaui! Disarankan evaluasi ulang analisis/rencana.'
            : 'Observasi pemantauan berhasil dicatat.';

        return back()->with('status', $msg);
    }
}
