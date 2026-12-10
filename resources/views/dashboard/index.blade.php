@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $totalSuitability = max(1, array_sum($suitabilityDistribution));
@endphp
<div class="space-y-6">
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Ringkasan {{ $user->role?->display_name }}</h1>
            <p class="text-sm text-slate-600">
                Selamat datang kembali, <strong>{{ $user->name }}</strong>.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($user->isSpatialAnalyst())
                <a href="{{ route('analysis.index') }}" class="px-4 py-2 rounded-xl bg-[#D66A22] text-white text-sm font-medium hover:bg-[#9A4512] transition">
                    Jalankan Analisis Baru
                </a>
            @elseif($user->isDestinationManager())
                <a href="{{ route('plans.index') }}" class="px-4 py-2 rounded-xl bg-[#D66A22] text-white text-sm font-medium hover:bg-[#9A4512] transition">
                    Susun Rencana DSS
                </a>
            @elseif($user->isDecisionMaker())
                <a href="{{ route('plans.index', ['status' => 'submitted']) }}" class="px-4 py-2 rounded-xl bg-[#D66A22] text-white text-sm font-medium hover:bg-[#9A4512] transition">
                    Tinjau Pengajuan ({{ $stats['pending_plans'] }})
                </a>
            @elseif($user->isAdmin())
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl bg-[#D66A22] text-white text-sm font-medium hover:bg-[#9A4512] transition">
                    Kelola Pengguna ({{ $userCount }})
                </a>
            @endif
        </div>
    </section>

    <section aria-label="Ringkasan KPI" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold text-slate-500 uppercase">Destinasi</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['destinations'] }}</div>
                <div class="mt-0.5 text-xs text-emerald-700 font-medium">{{ $stats['active_destinations'] }} aktif</div>
            </div>
            <span class="h-11 w-11 rounded-xl bg-emerald-50 text-emerald-700 inline-flex items-center justify-center shrink-0" aria-hidden="true">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z"/><circle cx="12" cy="11" r="2.2"/></svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold text-slate-500 uppercase">Analisis AHP</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['analysis_runs'] }}</div>
                <div class="mt-0.5 text-xs text-slate-600">{{ number_format($stats['total_visitors_30d']) }} kunjungan</div>
            </div>
            <span class="h-11 w-11 rounded-xl bg-blue-50 text-blue-700 inline-flex items-center justify-center shrink-0" aria-hidden="true">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold text-slate-500 uppercase">
                    {{ $user->isDestinationManager() ? 'Revisi / Draft' : 'Antrian Review' }}
                </div>
                <div class="mt-1 text-2xl font-bold text-[#9A4512]">
                    {{ $user->isDestinationManager() ? $stats['returned_drafts'] : $stats['pending_plans'] }}
                </div>
                <div class="mt-0.5 text-xs text-emerald-700 font-medium">{{ $stats['approved_plans'] }} disetujui</div>
            </div>
            <span class="h-11 w-11 rounded-xl bg-[#FFF4E9] text-[#D66A22] inline-flex items-center justify-center shrink-0" aria-hidden="true">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold text-slate-500 uppercase">Alert Ambang</div>
                <div class="mt-1 text-2xl font-bold {{ $stats['exceeded_alerts'] > 0 ? 'text-red-700' : 'text-slate-900' }}">{{ $stats['exceeded_alerts'] }}</div>
                <div class="mt-0.5 text-xs text-amber-700 font-medium">{{ $stats['warning_alerts'] }} peringatan</div>
            </div>
            <span class="h-11 w-11 rounded-xl {{ $stats['exceeded_alerts'] > 0 ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' }} inline-flex items-center justify-center shrink-0" aria-hidden="true">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
            </span>
        </div>
    </section>

    <section class="grid lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            @if($user->isSpatialAnalyst())
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Prioritas Analisis Spasial &amp; AHP</h2>
                    <a href="{{ route('analysis.index') }}" class="text-xs font-semibold text-[#9A4512] hover:underline">Buka modul analisis</a>
                </div>
                @if($unanalyzedDestinations->isNotEmpty())
                    <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-3.5 space-y-2">
                        <div class="text-xs font-bold uppercase text-blue-900">Destinasi Belum Dianalisis ({{ $unanalyzedDestinations->count() }})</div>
                        <div class="grid sm:grid-cols-2 gap-2">
                            @foreach($unanalyzedDestinations as $ud)
                                <a href="{{ route('destinations.show', $ud) }}" class="flex items-center justify-between bg-white rounded-lg border border-blue-100 px-3 py-2 text-xs hover:border-blue-300">
                                    <span class="font-semibold text-slate-900 truncate">{{ $ud->name }}</span>
                                    <span class="text-blue-700 shrink-0 ml-2">{{ $ud->spatial_features_count }} fitur</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div tabindex="0" role="region" aria-label="Riwayat analisis terbaru" class="table-wrapper">
                    <table>
                        <thead class="text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Run</th>
                                <th class="px-4 py-2.5">Destinasi</th>
                                <th class="px-4 py-2.5">Metode</th>
                                <th class="px-4 py-2.5">Fitur</th>
                                <th class="px-4 py-2.5">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach($recentAnalyses as $run)
                                <tr>
                                    <td class="px-4 py-2.5 font-mono text-xs">#{{ $run->id }}</td>
                                    <th class="px-4 py-2.5 text-left font-medium text-slate-900">{{ $run->destination?->name }}</th>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $run->method }}</td>
                                    <td class="px-4 py-2.5">{{ $run->results_count }}</td>
                                    <td class="px-4 py-2.5"><a href="{{ route('analysis.show', $run) }}" class="text-[#9A4512] font-semibold hover:underline">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @elseif($user->isDestinationManager())
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Draft &amp; Revisi Rencana Anda</h2>
                    <a href="{{ route('plans.index', ['status' => 'draft']) }}" class="text-xs font-semibold text-[#9A4512] hover:underline">Kelola rencana</a>
                </div>
                @if($managerDrafts->isEmpty())
                    <p class="text-sm text-slate-500">Tidak ada draft rencana aktif. Buat draft baru dari menu Rencana &amp; DSS.</p>
                @else
                    <div tabindex="0" role="region" aria-label="Draft dan revisi rencana" class="table-wrapper">
                        <table>
                            <thead class="text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Rencana</th>
                                    <th class="px-4 py-2.5">Destinasi</th>
                                    <th class="px-4 py-2.5">Versi</th>
                                    <th class="px-4 py-2.5">Catatan Revisi</th>
                                    <th class="px-4 py-2.5">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @foreach($managerDrafts as $draft)
                                    <tr>
                                        <th class="px-4 py-2.5 text-left font-medium text-slate-900">{{ $draft->title }}</th>
                                        <td class="px-4 py-2.5 text-slate-600">{{ $draft->destination?->name }}</td>
                                        <td class="px-4 py-2.5">v{{ $draft->version }}</td>
                                        <td class="px-4 py-2.5 text-xs text-amber-800">{{ $draft->parentPlan?->decision?->remarks ?? 'Draft baru' }}</td>
                                        <td class="px-4 py-2.5"><a href="{{ route('plans.show', $draft) }}" class="text-[#9A4512] font-semibold hover:underline">Edit &amp; Ajukan</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @elseif($user->isAdmin())
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Keamanan &amp; Aktivitas Audit Terbaru (D6)</h2>
                    <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-semibold text-[#9A4512] hover:underline">Seluruh log</a>
                </div>
                <div class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 flex items-center justify-between">
                        <span class="font-medium text-slate-700">Total Akun Terdaftar</span>
                        <span class="text-base font-bold text-slate-900">{{ $userCount }}</span>
                    </div>
                    <div class="rounded-xl border {{ $inactiveUserCount > 0 ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }} p-3 flex items-center justify-between">
                        <span class="font-medium text-slate-700">Akun Nonaktif</span>
                        <span class="text-base font-bold text-slate-900">{{ $inactiveUserCount }}</span>
                    </div>
                </div>
                <div tabindex="0" role="region" aria-label="Audit logs terbaru" class="table-wrapper">
                    <table>
                        <thead class="text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2">Waktu</th>
                                <th class="px-4 py-2">Pengguna</th>
                                <th class="px-4 py-2">Aksi</th>
                                <th class="px-4 py-2">Entitas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach($recentAudits as $log)
                                <tr>
                                    <td class="px-4 py-2 text-slate-500 whitespace-nowrap">{{ $log->occurred_at?->format('d M Y H:i:s') }}</td>
                                    <td class="px-4 py-2">{{ $log->user?->name ?? 'Guest / System' }}</td>
                                    <td class="px-4 py-2 font-mono text-xs text-[#9A4512]">{{ $log->action }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Antrian Persetujuan Rencana (Decision Maker)</h2>
                    <a href="{{ route('plans.index', ['status' => 'submitted']) }}" class="text-xs font-semibold text-[#9A4512] hover:underline">Lihat seluruh antrian</a>
                </div>
                @if($pendingDecisions->isEmpty())
                    <p class="text-sm text-slate-500">Tidak ada pengajuan menunggu keputusan saat ini.</p>
                @else
                    <div tabindex="0" role="region" aria-labelledby="pending-plans-cap" class="table-wrapper">
                        <table>
                            <caption id="pending-plans-cap" class="sr-only">Rencana yang menunggu keputusan Decision Maker</caption>
                            <thead class="text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Rencana</th>
                                    <th class="px-4 py-2.5">Destinasi</th>
                                    <th class="px-4 py-2.5">Versi</th>
                                    <th class="px-4 py-2.5">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @foreach($pendingDecisions as $plan)
                                    <tr>
                                        <th class="px-4 py-2.5 font-medium text-left text-slate-900">{{ $plan->title }}</th>
                                        <td class="px-4 py-2.5 text-slate-600">{{ $plan->destination?->name }}</td>
                                        <td class="px-4 py-2.5">v{{ $plan->version }}</td>
                                        <td class="px-4 py-2.5">
                                            <a href="{{ route('plans.show', $plan) }}" class="text-[#9A4512] font-semibold hover:underline">Tinjau &amp; Putuskan</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif

            <div class="space-y-2.5 pt-1">
                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Profil Klasifikasi Fitur Spasial</h3>
                @foreach([
                    'high_suitability' => ['Sangat Sesuai', 'bg-emerald-600'],
                    'moderate_suitability' => ['Sesuai Bersyarat', 'bg-[#D66A22]'],
                    'low_suitability' => ['Kurang Sesuai', 'bg-slate-400'],
                    'over_capacity' => ['Melebihi Kapasitas', 'bg-amber-600'],
                    'protected' => ['Konservasi Terproteksi', 'bg-red-600'],
                ] as $key => [$label, $barColor])
                    @php
                        $count = $suitabilityDistribution[$key] ?? 0;
                        $pct = round(($count / $totalSuitability) * 100);
                    @endphp
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-medium text-slate-700">{{ $label }}</span>
                            <span class="font-semibold text-slate-900">{{ $count }} ({{ $pct }}%)</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Peringatan Monitoring</h2>
                <a href="{{ route('monitoring.index') }}" class="text-xs font-semibold text-[#9A4512] hover:underline">Semua</a>
            </div>
            @if($recentAlerts->isEmpty())
                <p class="text-sm text-slate-500">Semua indikator dalam batas aman.</p>
            @else
                <ul class="space-y-3">
                    @foreach($recentAlerts as $alert)
                        @php($ratioPct = $alert->threshold > 0 ? min(100, round(($alert->value / $alert->threshold) * 100)) : 100)
                        <li class="rounded-xl border {{ $alert->status === 'exceeded' ? 'border-red-200 bg-red-50/60' : 'border-amber-200 bg-amber-50/60' }} p-3 text-sm space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900 text-xs">{{ $alert->destination?->name }}</span>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded {{ $alert->status === 'exceeded' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $alert->status }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-700">
                                {{ $alert->indicator }}: <strong>{{ $alert->value }} / {{ $alert->threshold }} {{ $alert->unit }}</strong>
                            </div>
                            <div class="h-1.5 rounded-full bg-white/80 overflow-hidden">
                                <div class="h-full rounded-full {{ $alert->status === 'exceeded' ? 'bg-red-600' : 'bg-amber-500' }}" style="width: {{ $ratioPct }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Galeri Destinasi Wisata Prioritas</h2>
            <a href="{{ route('destinations.index') }}" class="text-xs font-semibold text-[#9A4512] hover:underline">Lihat semua ({{ $stats['destinations'] }}) &rarr;</a>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($recentDestinations->take(6) as $idx => $dest)
                <article class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col">
                    <div class="relative h-44 bg-slate-200 overflow-hidden">
                        <x-destination-picture
                            :destination="$dest"
                            :priority="$idx === 0"
                            sizes="(max-width: 768px) 100vw, 400px"
                            class="w-full h-full object-cover"
                        />
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-transparent"></div>
                        <div class="absolute top-3 left-3 flex gap-1.5">
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white/90 text-slate-900">{{ ucfirst($dest->type) }}</span>
                            @if($dest->is_simulation)
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-400 text-amber-950">SIMULASI</span>
                            @endif
                        </div>
                        <div class="absolute bottom-3 left-3 right-3 text-white">
                            <div class="text-[11px] font-mono opacity-85">{{ $dest->code }}</div>
                            <h3 class="font-bold text-base leading-snug">{{ $dest->name }}</h3>
                        </div>
                    </div>
                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div class="grid grid-cols-3 gap-2 text-center bg-slate-50 rounded-xl p-2 text-xs">
                            <div>
                                <div class="font-bold text-slate-900">{{ $dest->spatial_features_count }}</div>
                                <div class="text-slate-500">Fitur</div>
                            </div>
                            <div>
                                <div class="font-bold text-slate-900">{{ $dest->analysis_runs_count }}</div>
                                <div class="text-slate-500">Analisis</div>
                            </div>
                            <div>
                                <div class="font-bold text-slate-900">{{ $dest->spatial_plans_count }}</div>
                                <div class="text-slate-500">Rencana</div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <a href="{{ route('destinations.show', $dest) }}" class="flex-1 text-center py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                                Detail Spasial
                            </a>
                            <a href="{{ route('webgis.index', ['destination_id' => $dest->id]) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Peta
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <x-analytics-charts
        :visit-trend="$charts['visitTrend']"
        :capacity-pressure="$charts['capacityPressure']"
        :monitoring-summary="$charts['monitoringSummary']"
    />

    <x-decision-workflow-guide :open="false" />

    @if($featuredCameras->isNotEmpty())
        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Pantauan CCTV Live Video</h2>
                    <p class="text-xs text-slate-500">Siaran video langsung dari Badan Geologi PVMBG, BPBD Sleman, JITV Pemda DIY, dan Dishub Bandung/Magelang.</p>
                </div>
                <button type="button" data-cctv-refresh class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Muat Ulang Stream
                </button>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($featuredCameras as $cam)
                    <x-cctv-card :camera="$cam" :show-destination="true" />
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
