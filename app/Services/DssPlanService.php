<?php

namespace App\Services;

use App\Models\Decision;
use App\Models\PlanAction;
use App\Models\Role;
use App\Models\SpatialFeature;
use App\Models\SpatialPlan;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DssPlanService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Validate that a plan action respects destination consistency and conservation guardrails.
     *
     * @throws ValidationException
     */
    public function addAction(SpatialPlan $plan, array $data, User $actor): PlanAction
    {
        if (! $plan->isEditable()) {
            throw ValidationException::withMessages([
                'plan' => 'Rencana sudah dikunci (status: '.$plan->status.') dan tidak dapat diubah.',
            ]);
        }

        $feature = null;
        if (! empty($data['feature_id'])) {
            $feature = SpatialFeature::query()->findOrFail($data['feature_id']);
            if ($feature->destination_id !== $plan->destination_id) {
                throw ValidationException::withMessages([
                    'feature_id' => 'Fitur spasial harus berasal dari destinasi yang sama dengan rencana tata ruang.',
                ]);
            }

            $analysisRestriction = $plan->analysisRun?->results()
                ->where('feature_id', $feature->id)
                ->value('restriction_status');

            $isProtected = $feature->isProtected() || $analysisRestriction === 'prohibited';

            if ($isProtected && ($data['restriction_status'] ?? 'unrestricted') === 'unrestricted') {
                throw ValidationException::withMessages([
                    'restriction_status' => 'Fitur kawasan konservasi / terlarang tidak boleh diberi aksi pengembangan tanpa pembatasan (unrestricted).',
                ]);
            }
        }

        $action = PlanAction::query()->create([
            'spatial_plan_id' => $plan->id,
            'feature_id' => $feature?->id,
            'action' => $data['action'],
            'priority' => $data['priority'] ?? 'medium',
            'restriction_status' => $data['restriction_status'] ?? 'unrestricted',
            'target_date' => $data['target_date'] ?? null,
            'rationale' => $data['rationale'] ?? null,
        ]);

        $this->audit->log($actor, 'plan.action_added', 'spatial_plan', $plan->id, [
            'plan_action_id' => $action->id,
            'feature_id' => $feature?->id,
            'restriction_status' => $action->restriction_status,
        ]);

        return $action;
    }

    /**
     * Submit a draft plan for Decision Maker review and lock the revision.
     *
     * @throws ValidationException
     */
    public function submitPlan(SpatialPlan $plan, User $actor): SpatialPlan
    {
        if (! $plan->isEditable()) {
            throw ValidationException::withMessages([
                'plan' => 'Hanya rencana berstatus draft yang dapat diajukan.',
            ]);
        }

        $plan->loadMissing(['actions.feature', 'analysisRun.results']);

        if ($plan->actions->isEmpty()) {
            throw ValidationException::withMessages([
                'actions' => 'Rencana tata ruang harus memiliki minimal satu aksi sebelum diajukan.',
            ]);
        }

        $this->assertConservationCompliance($plan);

        $plan->update([
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->audit->log($actor, 'plan.submitted', 'spatial_plan', $plan->id, [
            'version' => $plan->version,
            'destination_id' => $plan->destination_id,
        ]);

        Cache::forget('dashboard:summary');

        Cache::forget('dashboard:summary');

        return $plan->refresh();
    }

    /**
     * Record an immutable decision (approve / return / reject) exclusively by a Decision Maker.
     *
     * @throws ValidationException
     */
    public function recordDecision(SpatialPlan $plan, User $decisionMaker, string $outcome, ?string $remarks = null): Decision
    {
        if (! $decisionMaker->hasRole(Role::DECISION_MAKER)) {
            throw ValidationException::withMessages([
                'role' => 'Hanya Decision Maker yang berwenang menetapkan persetujuan rencana.',
            ]);
        }

        if ($plan->status !== 'submitted') {
            throw ValidationException::withMessages([
                'plan' => 'Keputusan hanya dapat diberikan pada rencana yang berstatus submitted.',
            ]);
        }

        if ($plan->decision()->exists()) {
            throw ValidationException::withMessages([
                'decision' => 'Revisi rencana ini sudah memiliki keputusan yang bersifat permanen (immutable).',
            ]);
        }

        if (! in_array($outcome, ['approve', 'return', 'reject'], true)) {
            throw ValidationException::withMessages([
                'outcome' => 'Outcome keputusan harus approve, return, atau reject.',
            ]);
        }

        if ($outcome === 'approve') {
            $plan->loadMissing(['actions.feature', 'analysisRun.results']);
            $this->assertConservationCompliance($plan);
        }

        return DB::transaction(function () use ($plan, $decisionMaker, $outcome, $remarks) {
            $decision = Decision::query()->create([
                'spatial_plan_id' => $plan->id,
                'decided_by' => $decisionMaker->id,
                'outcome' => $outcome,
                'remarks' => $remarks,
                'decided_at' => now(),
            ]);

            if ($outcome === 'approve') {
                $plan->update([
                    'status' => 'approved',
                    'approved_at' => now(),
                ]);
            } elseif ($outcome === 'reject') {
                $plan->update([
                    'status' => 'rejected',
                ]);
            } else {
                $plan->update([
                    'status' => 'returned',
                ]);

                // Automatically create next draft revision linked via parent_plan_id
                $revision = SpatialPlan::query()->create([
                    'destination_id' => $plan->destination_id,
                    'analysis_run_id' => $plan->analysis_run_id,
                    'created_by' => $plan->created_by,
                    'title' => $plan->title,
                    'version' => $plan->version + 1,
                    'status' => 'draft',
                    'parent_plan_id' => $plan->id,
                    'summary' => $plan->summary,
                ]);

                foreach ($plan->actions as $oldAction) {
                    PlanAction::query()->create([
                        'spatial_plan_id' => $revision->id,
                        'feature_id' => $oldAction->feature_id,
                        'action' => $oldAction->action,
                        'priority' => $oldAction->priority,
                        'restriction_status' => $oldAction->restriction_status,
                        'target_date' => $oldAction->target_date,
                        'rationale' => $oldAction->rationale,
                    ]);
                }
            }

            $this->audit->log($decisionMaker, 'decision.'.$outcome, 'decision', $decision->id, [
                'spatial_plan_id' => $plan->id,
                'version' => $plan->version,
                'remarks' => $remarks,
            ]);

            Cache::forget('dashboard:summary');

            Cache::forget('dashboard:summary');

            return $decision;
        });
    }

    /**
     * Ensure no protected/restricted feature has prohibited unrestricted development.
     *
     * @throws ValidationException
     */
    public function assertConservationCompliance(SpatialPlan $plan): void
    {
        $restrictedFeatureIds = $plan->analysisRun?->results()
            ->where('restriction_status', 'prohibited')
            ->pluck('feature_id')
            ->all() ?? [];

        foreach ($plan->actions as $action) {
            if (! $action->feature) {
                continue;
            }

            $isProtected = $action->feature->isProtected()
                || in_array($action->feature_id, $restrictedFeatureIds, true);

            if ($isProtected && $action->restriction_status === 'unrestricted') {
                throw ValidationException::withMessages([
                    'conservation' => "Aksi '{$action->action}' melanggar aturan konservasi pada fitur terproteksi '{$action->feature->name}'.",
                ]);
            }
        }
    }
}
