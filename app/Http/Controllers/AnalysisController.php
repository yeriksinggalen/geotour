<?php

namespace App\Http\Controllers;

use App\Models\AnalysisRun;
use App\Models\Destination;
use App\Services\AhpCalculator;
use App\Services\SpatialAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnalysisController extends Controller
{
    public function __construct(
        private readonly SpatialAnalysisService $analysisService,
        private readonly AhpCalculator $ahp,
    ) {}

    public function index(): View
    {
        $runs = AnalysisRun::query()
            ->with(['destination', 'creator'])
            ->withCount('results')
            ->latest('run_at')
            ->paginate(10);

        $destinations = Destination::query()
            ->withCount(['spatialFeatures' => fn ($q) => $q->where('validation_status', 'valid')])
            ->orderBy('name')
            ->get();

        $defaultCriteria = SpatialAnalysisService::defaultCriteria();

        return view('analysis.index', compact('runs', 'destinations', 'defaultCriteria'));
    }

    public function show(AnalysisRun $analysisRun): View
    {
        $analysisRun->load([
            'destination',
            'creator',
            'criteria',
            'results.feature',
            'scores.criterion',
            'scores.feature',
        ]);

        return view('analysis.show', compact('analysisRun'));
    }

    public function run(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'destination_id' => ['required', 'exists:destinations,id'],
            'method' => ['required', Rule::in(['ahp_weighted_overlay', 'carrying_capacity', 'accessibility_buffer', 'combined_dss'])],
            'conservation_buffer_km' => ['required', 'numeric', 'min:0.05', 'max:25'],
            'area_per_visitor_sqm' => ['required', 'numeric', 'min:1', 'max:500'],
            'rotation_factor' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'criteria' => ['required', 'array', 'min:2'],
            'criteria.*.code' => ['required', 'string', 'max:40'],
            'criteria.*.name' => ['required', 'string', 'max:120'],
            'criteria.*.weight' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'pairwise_json' => ['nullable', 'string'],
        ]);

        $destination = Destination::query()->findOrFail($validated['destination_id']);

        $pairwise = null;
        if (! empty($validated['pairwise_json'])) {
            $decoded = json_decode($validated['pairwise_json'], true);
            if (! is_array($decoded)) {
                return back()->withErrors(['pairwise_json' => 'Format JSON matriks AHP tidak valid.'])->withInput();
            }
            $pairwise = $decoded;
        }

        $run = $this->analysisService->runAnalysis($destination, $request->user(), [
            'method' => $validated['method'],
            'conservation_buffer_km' => $validated['conservation_buffer_km'],
            'area_per_visitor_sqm' => $validated['area_per_visitor_sqm'],
            'rotation_factor' => $validated['rotation_factor'],
            'criteria' => $validated['criteria'],
            'pairwise_matrix' => $pairwise,
        ]);

        return redirect()
            ->route('analysis.show', $run)
            ->with('status', "Analisis spasial & AHP #{$run->id} untuk '{$destination->name}' selesai dijalankan.");
    }

    public function previewAhp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'matrix' => ['required', 'array', 'min:2', 'max:8'],
        ]);

        $result = $this->ahp->computeFromPairwiseMatrix($validated['matrix']);

        return response()->json($result);
    }
}
