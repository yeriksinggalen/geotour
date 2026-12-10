<?php

namespace App\Http\Controllers;

use App\Models\AnalysisRun;
use App\Models\Destination;
use App\Models\PlanAction;
use App\Models\SpatialPlan;
use App\Services\AuditLogger;
use App\Services\DssPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(
        private readonly DssPlanService $dssService,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');

        $plans = SpatialPlan::query()
            ->with(['destination', 'analysisRun', 'creator', 'decision.decider'])
            ->withCount('actions')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $destinations = Destination::query()->orderBy('name')->get();
        $analysisRuns = AnalysisRun::query()->with('destination')->latest('run_at')->get();

        return view('plans.index', compact('plans', 'destinations', 'analysisRuns', 'status'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'destination_id' => ['required', 'exists:destinations,id'],
            'analysis_run_id' => ['required', 'exists:analysis_runs,id'],
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['nullable', 'string'],
        ]);

        $run = AnalysisRun::query()->findOrFail($validated['analysis_run_id']);
        if ($run->destination_id !== (int) $validated['destination_id']) {
            return back()->withErrors([
                'analysis_run_id' => 'Analisis yang dipilih tidak berasal dari destinasi yang sama.',
            ])->withInput();
        }

        $plan = SpatialPlan::query()->create([
            'destination_id' => $validated['destination_id'],
            'analysis_run_id' => $run->id,
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'version' => 1,
            'status' => 'draft',
            'summary' => $validated['summary'] ?? null,
        ]);

        $this->audit->log($request->user(), 'plan.created', 'spatial_plan', $plan->id, [
            'destination_id' => $plan->destination_id,
            'analysis_run_id' => $run->id,
        ]);

        return redirect()
            ->route('plans.show', $plan)
            ->with('status', "Draft rencana '{$plan->title}' berhasil dibuat. Tambahkan aksi rencana sebelum mengajukan.");
    }

    public function show(SpatialPlan $plan): View
    {
        $plan->load([
            'destination.spatialFeatures',
            'analysisRun.results.feature',
            'analysisRun.criteria',
            'creator',
            'parentPlan',
            'revisions',
            'actions.feature',
            'decision.decider',
            'monitoringRecords.recorder',
        ]);

        return view('plans.show', compact('plan'));
    }

    public function storeAction(Request $request, SpatialPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'feature_id' => ['nullable', 'exists:spatial_features,id'],
            'action' => ['required', 'string', 'max:255'],
            'priority' => ['required', Rule::in(['high', 'medium', 'low'])],
            'restriction_status' => ['required', Rule::in(['unrestricted', 'conditional', 'prohibited'])],
            'target_date' => ['nullable', 'date'],
            'rationale' => ['nullable', 'string'],
        ]);

        $this->dssService->addAction($plan, $validated, $request->user());

        return back()->with('status', 'Aksi rekomendasi berhasil ditambahkan ke rencana.');
    }

    public function destroyAction(Request $request, SpatialPlan $plan, PlanAction $action): RedirectResponse
    {
        if (! $plan->isEditable() || $action->spatial_plan_id !== $plan->id) {
            abort(403, 'Aksi tidak dapat dihapus pada rencana yang sudah dikunci.');
        }

        $actionId = $action->id;
        $action->delete();

        $this->audit->log($request->user(), 'plan.action_deleted', 'spatial_plan', $plan->id, [
            'plan_action_id' => $actionId,
        ]);

        return back()->with('status', 'Aksi rencana berhasil dihapus.');
    }

    public function submit(Request $request, SpatialPlan $plan): RedirectResponse
    {
        $this->dssService->submitPlan($plan, $request->user());

        return back()->with('status', 'Rencana berhasil diajukan untuk peninjauan Decision Maker dan revisi telah dikunci.');
    }

    public function decide(Request $request, SpatialPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'outcome' => ['required', Rule::in(['approve', 'return', 'reject'])],
            'remarks' => ['nullable', 'string'],
        ]);

        $decision = $this->dssService->recordDecision(
            $plan,
            $request->user(),
            $validated['outcome'],
            $validated['remarks'] ?? null
        );

        $message = match ($decision->outcome) {
            'approve' => 'Rencana resmi disetujui dan dipublikasikan secara internal.',
            'return' => 'Rencana dikembalikan dengan catatan. Revisi draft baru otomatis dibuat.',
            'reject' => 'Rencana ditolak dan keputusan diarsipkan secara permanen.',
        };

        return back()->with('status', $message);
    }
}
