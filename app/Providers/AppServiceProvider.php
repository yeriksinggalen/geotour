<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\MonitoringRecord;
use App\Models\NotificationRead;
use App\Models\Role;
use App\Models\SpatialPlan;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('api-geodata', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('cctv-stream', function (Request $request) {
            return Limit::perMinute(300)->by($request->user()?->id ?: $request->ip());
        });

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }

            $user->loadMissing('role');

            $pendingPlansCount = SpatialPlan::query()->where('status', 'submitted')->count();
            $exceededAlertsCount = MonitoringRecord::query()->where('status', 'exceeded')->count();

            $sections = [];
            $totalBadgeCount = 0;

            if ($user->hasRole(Role::DECISION_MAKER)) {
                $pendingPlans = SpatialPlan::query()
                    ->with('destination:id,name')
                    ->where('status', 'submitted')
                    ->latest('submitted_at')
                    ->limit(4)
                    ->get(['id', 'destination_id', 'title', 'version', 'submitted_at']);

                if ($pendingPlansCount > 0) {
                    $sections[] = [
                        'title' => 'Menunggu Keputusan Anda',
                        'tone' => 'amber',
                        'count' => $pendingPlansCount,
                        'footer_label' => 'Lihat semua pengajuan',
                        'footer_url' => route('plans.index', ['status' => 'submitted']),
                        'items' => $pendingPlans->map(fn (SpatialPlan $p) => [
                            'key' => "plan-submitted:{$p->id}:v{$p->version}",
                            'title' => "{$p->title} (v{$p->version})",
                            'subtitle' => $p->destination?->name ?? '-',
                            'meta' => $p->submitted_at?->diffForHumans() ?? 'Baru diajukan',
                            'url' => route('plans.show', $p),
                        ])->all(),
                    ];
                }

                $exceededAlerts = MonitoringRecord::query()
                    ->with('destination:id,name')
                    ->where('status', 'exceeded')
                    ->latest('observed_at')
                    ->limit(3)
                    ->get(['id', 'destination_id', 'indicator', 'value', 'threshold', 'unit', 'observed_at']);

                if ($exceededAlertsCount > 0) {
                    $sections[] = [
                        'title' => 'Alert Ambang Batas',
                        'tone' => 'red',
                        'count' => $exceededAlertsCount,
                        'footer_label' => 'Buka monitoring',
                        'footer_url' => route('monitoring.index', ['status' => 'exceeded']),
                        'items' => $exceededAlerts->map(fn (MonitoringRecord $a) => [
                            'key' => "alert:{$a->id}:".($a->observed_at?->timestamp ?? 0),
                            'title' => $a->destination?->name ?? '-',
                            'subtitle' => "{$a->indicator}: {$a->value}/{$a->threshold} {$a->unit}",
                            'meta' => $a->observed_at?->diffForHumans() ?? '',
                            'url' => route('monitoring.index', ['status' => 'exceeded', 'destination_id' => $a->destination_id]),
                        ])->all(),
                    ];
                }

                $totalBadgeCount = $pendingPlansCount + $exceededAlertsCount;
            } elseif ($user->hasRole(Role::DESTINATION_MANAGER)) {
                $revisionsCount = SpatialPlan::query()
                    ->where('status', 'draft')
                    ->whereNotNull('parent_plan_id')
                    ->count();

                $revisions = SpatialPlan::query()
                    ->with(['destination:id,name', 'parentPlan.decision'])
                    ->where('status', 'draft')
                    ->whereNotNull('parent_plan_id')
                    ->latest()
                    ->limit(4)
                    ->get();

                if ($revisionsCount > 0) {
                    $sections[] = [
                        'title' => 'Revisi Draft Dikembalikan',
                        'tone' => 'amber',
                        'count' => $revisionsCount,
                        'footer_label' => 'Kelola draft rencana',
                        'footer_url' => route('plans.index', ['status' => 'draft']),
                        'items' => $revisions->map(fn (SpatialPlan $p) => [
                            'key' => "plan-rev:{$p->id}:v{$p->version}",
                            'title' => "{$p->title} (v{$p->version})",
                            'subtitle' => $p->parentPlan?->decision?->remarks ?: ($p->destination?->name ?? '-'),
                            'meta' => $p->destination?->name ?? '',
                            'url' => route('plans.show', $p),
                        ])->all(),
                    ];
                }

                $exceededAlerts = MonitoringRecord::query()
                    ->with('destination:id,name')
                    ->where('status', 'exceeded')
                    ->latest('observed_at')
                    ->limit(4)
                    ->get(['id', 'destination_id', 'indicator', 'value', 'threshold', 'unit', 'observed_at']);

                if ($exceededAlertsCount > 0) {
                    $sections[] = [
                        'title' => 'Tindak Lanjut Ambang Batas',
                        'tone' => 'red',
                        'count' => $exceededAlertsCount,
                        'footer_label' => 'Semua alert monitoring',
                        'footer_url' => route('monitoring.index', ['status' => 'exceeded']),
                        'items' => $exceededAlerts->map(fn (MonitoringRecord $a) => [
                            'key' => "mgr-alert:{$a->id}:".($a->observed_at?->timestamp ?? 0),
                            'title' => $a->destination?->name ?? '-',
                            'subtitle' => "{$a->indicator}: {$a->value}/{$a->threshold} {$a->unit}",
                            'meta' => $a->observed_at?->diffForHumans() ?? '',
                            'url' => route('monitoring.index', ['status' => 'exceeded', 'destination_id' => $a->destination_id]),
                        ])->all(),
                    ];
                }

                $totalBadgeCount = $revisionsCount + $exceededAlertsCount;
            } elseif ($user->hasRole(Role::SPATIAL_ANALYST)) {
                $unanalyzedCount = Destination::query()->doesntHave('analysisRuns')->count();
                $unanalyzed = Destination::query()
                    ->doesntHave('analysisRuns')
                    ->latest()
                    ->limit(4)
                    ->get(['id', 'code', 'name', 'type']);

                if ($unanalyzedCount > 0) {
                    $sections[] = [
                        'title' => 'Destinasi Belum Dianalisis',
                        'tone' => 'blue',
                        'count' => $unanalyzedCount,
                        'footer_label' => 'Buka modul analisis',
                        'footer_url' => route('analysis.index'),
                        'items' => $unanalyzed->map(fn (Destination $d) => [
                            'key' => "dest-unanalyzed:{$d->id}",
                            'title' => $d->name,
                            'subtitle' => "{$d->code} • ".ucfirst($d->type),
                            'meta' => 'Siap dianalisis',
                            'url' => route('destinations.show', $d),
                        ])->all(),
                    ];
                }

                $exceededAlerts = MonitoringRecord::query()
                    ->with('destination:id,name')
                    ->where('status', 'exceeded')
                    ->latest('observed_at')
                    ->limit(4)
                    ->get(['id', 'destination_id', 'indicator', 'value', 'threshold', 'unit', 'observed_at']);

                if ($exceededAlertsCount > 0) {
                    $sections[] = [
                        'title' => 'Perlu Evaluasi Ulang Spasial',
                        'tone' => 'red',
                        'count' => $exceededAlertsCount,
                        'footer_label' => 'Lihat alert monitoring',
                        'footer_url' => route('monitoring.index', ['status' => 'exceeded']),
                        'items' => $exceededAlerts->map(fn (MonitoringRecord $a) => [
                            'key' => "analyst-alert:{$a->id}:".($a->observed_at?->timestamp ?? 0),
                            'title' => $a->destination?->name ?? '-',
                            'subtitle' => "{$a->indicator}: {$a->value}/{$a->threshold} {$a->unit}",
                            'meta' => $a->observed_at?->diffForHumans() ?? '',
                            'url' => route('analysis.index'),
                        ])->all(),
                    ];
                }

                $totalBadgeCount = $unanalyzedCount + $exceededAlertsCount;
            } else {
                // Administrator
                $failedLoginsCount = AuditLog::query()
                    ->where('action', 'auth.login_failed')
                    ->where('occurred_at', '>=', now()->subDay())
                    ->count();
                $inactiveUsersCount = User::query()->where('is_active', false)->count();

                if ($failedLoginsCount > 0) {
                    $failedLogs = AuditLog::query()
                        ->where('action', 'auth.login_failed')
                        ->where('occurred_at', '>=', now()->subDay())
                        ->latest('occurred_at')
                        ->limit(3)
                        ->get();

                    $sections[] = [
                        'title' => 'Keamanan & Login Gagal (24j)',
                        'tone' => 'red',
                        'count' => $failedLoginsCount,
                        'footer_label' => 'Buka audit log',
                        'footer_url' => route('admin.audit-logs.index', ['action' => 'login_failed']),
                        'items' => $failedLogs->map(fn (AuditLog $l) => [
                            'key' => "failed-login:{$l->id}",
                            'title' => $l->metadata_json['email'] ?? 'Percobaan tidak dikenal',
                            'subtitle' => 'IP: '.($l->metadata_json['ip'] ?? '-'),
                            'meta' => $l->occurred_at?->diffForHumans() ?? '',
                            'url' => route('admin.audit-logs.index', ['action' => 'login_failed']),
                        ])->all(),
                    ];
                }

                if ($inactiveUsersCount > 0 || $exceededAlertsCount > 0) {
                    $sysItems = [];
                    if ($inactiveUsersCount > 0) {
                        $sysItems[] = [
                            'key' => "admin-inactive:{$inactiveUsersCount}",
                            'title' => "{$inactiveUsersCount} akun pengguna nonaktif",
                            'subtitle' => 'Periksa status akses pengguna',
                            'meta' => 'Manajemen User',
                            'url' => route('admin.users.index'),
                        ];
                    }
                    if ($exceededAlertsCount > 0) {
                        $sysItems[] = [
                            'key' => "admin-exceeded:{$exceededAlertsCount}",
                            'title' => "{$exceededAlertsCount} indikator monitoring melampaui batas",
                            'subtitle' => 'Pantau status operasional destinasi',
                            'meta' => 'Monitoring',
                            'url' => route('monitoring.index', ['status' => 'exceeded']),
                        ];
                    }
                    $sections[] = [
                        'title' => 'Status Sistem & Operasional',
                        'tone' => 'amber',
                        'count' => $inactiveUsersCount + $exceededAlertsCount,
                        'footer_label' => 'Kelola pengguna',
                        'footer_url' => route('admin.users.index'),
                        'items' => $sysItems,
                    ];
                }

                $totalBadgeCount = $failedLoginsCount + $inactiveUsersCount + $exceededAlertsCount;
            }

            $allKeys = [];
            foreach ($sections as $section) {
                foreach ($section['items'] as $item) {
                    if (! empty($item['key'])) {
                        $allKeys[] = $item['key'];
                    }
                }
            }

            $readMap = $allKeys === []
                ? []
                : NotificationRead::query()
                    ->where('user_id', $user->id)
                    ->whereIn('notification_key', $allKeys)
                    ->pluck('notification_key')
                    ->flip()
                    ->all();

            $unreadKeys = [];
            $readListedCount = 0;
            foreach ($sections as &$section) {
                $sectionUnread = 0;
                foreach ($section['items'] as &$item) {
                    $key = $item['key'] ?? '';
                    $isRead = $key !== '' && isset($readMap[$key]);
                    $item['is_read'] = $isRead;
                    if ($isRead) {
                        $readListedCount++;
                    } else {
                        $sectionUnread++;
                        if ($key !== '') {
                            $unreadKeys[] = $key;
                        }
                    }
                }
                unset($item);
                $section['unread_count'] = $sectionUnread;
            }
            unset($section);

            $unreadCount = $unreadKeys === [] ? 0 : max(count($unreadKeys), $totalBadgeCount - $readListedCount);

            $view->with('navNotifications', [
                'sections' => $sections,
                'count' => $unreadCount,
                'totalCount' => $totalBadgeCount,
                'unreadKeys' => $unreadKeys,
                'pendingPlansCount' => $pendingPlansCount,
                'exceededAlertsCount' => $exceededAlertsCount,
            ]);
        });
    }
}
