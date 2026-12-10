<?php

namespace App\Http\Controllers;

use App\Models\AnalysisResult;
use App\Models\AnalysisRun;
use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\DestinationCamera;
use App\Models\MonitoringRecord;
use App\Models\SpatialPlan;
use App\Models\User;
use App\Models\VisitObservation;
use App\Services\AnalyticsChartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AnalyticsChartService $chartService): View
    {
        $user = $request->user();

        $summary = Cache::remember('dashboard:summary', now()->addSeconds(60), function () {
            $stats = [
                'destinations' => Destination::query()->count(),
                'active_destinations' => Destination::query()->where('status', 'active')->count(),
                'analysis_runs' => AnalysisRun::query()->count(),
                'pending_plans' => SpatialPlan::query()->where('status', 'submitted')->count(),
                'approved_plans' => SpatialPlan::query()->where('status', 'approved')->count(),
                'returned_drafts' => SpatialPlan::query()->where('status', 'draft')->whereNotNull('parent_plan_id')->count(),
                'exceeded_alerts' => MonitoringRecord::query()->where('status', 'exceeded')->count(),
                'warning_alerts' => MonitoringRecord::query()->where('status', 'warning')->count(),
                'total_visitors_30d' => (int) VisitObservation::query()
                    ->where('observed_at', '>=', now()->subDays(30)->toDateString())
                    ->sum('visitor_count'),
            ];

            $suitabilityDistribution = AnalysisResult::query()
                ->selectRaw('classification, COUNT(*) as total')
                ->groupBy('classification')
                ->pluck('total', 'classification')
                ->all();

            return compact('stats', 'suitabilityDistribution');
        });

        $stats = $summary['stats'];
        $suitabilityDistribution = $summary['suitabilityDistribution'];

        $recentDestinations = Destination::query()
            ->withCount(['spatialFeatures', 'analysisRuns', 'spatialPlans'])
            ->latest()
            ->limit(6)
            ->get();

        $pendingDecisions = SpatialPlan::query()
            ->with(['destination', 'creator', 'analysisRun'])
            ->where('status', 'submitted')
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $managerDrafts = $user->isDestinationManager()
            ? SpatialPlan::query()
                ->with(['destination', 'parentPlan.decision'])
                ->where('status', 'draft')
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $unanalyzedDestinations = $user->isSpatialAnalyst()
            ? Destination::query()
                ->withCount('spatialFeatures')
                ->doesntHave('analysisRuns')
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $recentAnalyses = $user->isSpatialAnalyst()
            ? AnalysisRun::query()->with(['destination', 'creator'])->withCount('results')->latest('run_at')->limit(5)->get()
            : collect();

        $recentAlerts = MonitoringRecord::query()
            ->with(['destination', 'recorder'])
            ->whereIn('status', ['exceeded', 'warning'])
            ->latest('observed_at')
            ->limit(6)
            ->get();

        $recentAudits = $user->isAdmin()
            ? AuditLog::query()->with('user')->latest('occurred_at')->limit(8)->get()
            : collect();

        $userCount = $user->isAdmin() ? User::query()->count() : null;
        $inactiveUserCount = $user->isAdmin() ? User::query()->where('is_active', false)->count() : null;

        $featuredCameras = DestinationCamera::query()
            ->with('destination:id,code,name')
            ->where('is_active', true)
            ->whereIn('provider', ['youtube_embed', 'hls_stream'])
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->limit(6)
            ->get();

        $charts = $chartService->build(null, 30);

        return view('dashboard.index', compact(
            'user',
            'stats',
            'recentDestinations',
            'pendingDecisions',
            'managerDrafts',
            'unanalyzedDestinations',
            'recentAnalyses',
            'recentAlerts',
            'suitabilityDistribution',
            'recentAudits',
            'userCount',
            'inactiveUserCount',
            'featuredCameras',
            'charts',
        ));
    }
}
