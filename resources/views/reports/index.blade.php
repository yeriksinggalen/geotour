@extends('layouts.app')

@section('title', 'Laporan & Ekspor')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Laporan Terpadu &amp; Ekspor Data</h1>
            <p class="text-sm text-slate-600">Rekapitulasi kesesuaian spasial, keputusan rencana, dan indikator pemantauan.</p>
        </div>
        <div class="flex flex-wrap gap-2 no-print">
            <a href="{{ route('reports.export', ['dataset' => 'analysis_results', 'destination_id' => $destinationId]) }}" class="px-3.5 py-2 rounded-lg bg-[#D66A22] text-white text-xs sm:text-sm font-semibold hover:bg-[#9A4512]">
                Ekspor Analisis (CSV)
            </a>
            <a href="{{ route('reports.export', ['dataset' => 'plans', 'destination_id' => $destinationId]) }}" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-xs sm:text-sm font-semibold hover:bg-slate-900">
                Ekspor Rencana (CSV)
            </a>
            <a href="{{ route('reports.export', ['dataset' => 'monitoring', 'destination_id' => $destinationId]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 text-xs sm:text-sm font-semibold hover:bg-slate-50">
                Ekspor Monitoring (CSV)
            </a>
            <button type="button" data-print-trigger class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 text-xs sm:text-sm font-semibold hover:bg-slate-50">
                Cetak / PDF
            </button>
        </div>
    </div>

    <search class="no-print">
        <form method="GET" action="{{ route('reports.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
            <label for="rep-dest" class="text-sm font-medium text-slate-700">Filter Destinasi:</label>
            <select id="rep-dest" name="destination_id" class="min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white min-w-[240px]">
                <option value="">Semua Destinasi ({{ $allDestinations->count() }})</option>
                @foreach($allDestinations as $d)
                    <option value="{{ $d->id }}" @selected((string)$destinationId === (string)$d->id)>{{ $d->code }} &mdash; {{ $d->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-10 px-4 py-1.5 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-900">
                Terapkan Filter
            </button>
        </form>
    </search>

    <x-analytics-charts
        :visit-trend="$visitTrend"
        :capacity-pressure="$capacityPressure"
        :monitoring-summary="$monitoringSummary"
    />

    @if($evidenceDestinations->isNotEmpty())
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Bukti Visual Destinasi &amp; Jejak Dokumentasi</h2>
                    <p class="text-xs text-slate-500">Foto lokasi destinasi beserta bukti observasi monitoring, status rencana, dan ketersediaan CCTV live.</p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                    {{ $evidenceDestinations->count() }} bukti destinasi
                </span>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($evidenceDestinations as $idx => $evDest)
                    @php
                        $latestRun = $evDest->analysisRuns->first();
                        $latestPlan = $evDest->spatialPlans->first();
                        $latestMon = $evDest->monitoringRecords->first();
                    @endphp
                    <article class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50/70 flex flex-col">
                        <div class="relative h-36 bg-slate-200 overflow-hidden">
                            <x-destination-picture
                                :destination="$evDest"
                                :priority="$idx === 0"
                                sizes="(max-width: 768px) 100vw, 400px"
                                class="w-full h-full object-cover"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent"></div>
                            <div class="absolute top-2 left-2 flex flex-wrap gap-1">
                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-white/90 text-slate-900">{{ $evDest->code }}</span>
                                @if($evDest->cameras_count > 0)
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-600 text-white">CCTV Live ({{ $evDest->cameras_count }})</span>
                                @endif
                            </div>
                            <div class="absolute bottom-2 left-2.5 right-2.5 text-white">
                                <a href="{{ route('destinations.show', $evDest) }}" class="font-bold text-sm hover:underline block truncate">{{ $evDest->name }}</a>
                            </div>
                        </div>
                        <div class="p-3 text-xs space-y-1.5 flex-1 flex flex-col justify-between">
                            <div class="space-y-1 text-slate-700">
                                <div>
                                    <span class="text-slate-500">Analisis Terakhir:</span>
                                    <strong class="text-slate-900">{{ $latestRun ? "{$latestRun->method} ({$latestRun->restriction_status})" : 'Belum dianalisis' }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500">Rencana DSS:</span>
                                    <strong class="text-slate-900">{{ $latestPlan ? "v{$latestPlan->version} • {$latestPlan->status}" : 'Belum ada rencana' }}</strong>
                                </div>
                                @if($latestMon)
                                    <div>
                                        <span class="text-slate-500">Bukti Monitoring:</span>
                                        <span class="font-mono font-semibold text-[#9A4512]">{{ $latestMon->evidence_ref ?? 'MON-#' . $latestMon->id }}</span>
                                        <span>({{ $latestMon->value }}/{{ $latestMon->threshold }} {{ $latestMon->unit }} &bull; {{ $latestMon->status }})</span>
                                    </div>
                                @endif
                            </div>
                            <div class="pt-1 border-t border-slate-200/80 flex items-center justify-between">
                                <a href="{{ route('destinations.show', $evDest) }}" class="text-[#9A4512] font-semibold hover:underline">Detail &amp; Bukti &rarr;</a>
                                <a href="{{ route('webgis.index', ['destination_id' => $evDest->id]) }}" class="text-slate-600 hover:underline">Peta WebGIS</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
        <h2 class="text-base font-bold text-slate-900">Ringkasan Destinasi</h2>
        <div tabindex="0" role="region" aria-label="Ringkasan laporan destinasi" class="table-wrapper">
            <table>
                <thead class="text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Foto</th>
                        <th class="px-4 py-2.5">Destinasi</th>
                        <th class="px-4 py-2.5">Tipe</th>
                        <th class="px-4 py-2.5">Fitur</th>
                        <th class="px-4 py-2.5">Kunjungan</th>
                        <th class="px-4 py-2.5">Analisis</th>
                        <th class="px-4 py-2.5">Rencana</th>
                        <th class="px-4 py-2.5">Monitoring</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @foreach($destinations as $dest)
                        <tr>
                            <td class="px-4 py-2">
                                <a href="{{ route('destinations.show', $dest) }}" class="block h-10 w-16 rounded-lg overflow-hidden bg-slate-100 border border-slate-200 shrink-0">
                                    <x-destination-picture :destination="$dest" sizes="64px" class="w-full h-full object-cover" />
                                </a>
                            </td>
                            <th class="px-4 py-2.5 text-left font-semibold text-slate-900">
                                <a href="{{ route('destinations.show', $dest) }}" class="hover:text-[#D66A22] hover:underline">{{ $dest->name }}</a>
                            </th>
                            <td class="px-4 py-2.5">{{ $dest->type }}</td>
                            <td class="px-4 py-2.5">{{ $dest->spatial_features_count }}</td>
                            <td class="px-4 py-2.5">{{ $dest->visit_observations_count }}</td>
                            <td class="px-4 py-2.5">{{ $dest->analysis_runs_count }}</td>
                            <td class="px-4 py-2.5">{{ $dest->spatial_plans_count }}</td>
                            <td class="px-4 py-2.5">{{ $dest->monitoring_records_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="no-print">{{ $destinations->links() }}</div>
    </section>

    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
        <h2 class="text-base font-bold text-slate-900">Keputusan Rencana Tata Ruang</h2>
        <div tabindex="0" role="region" aria-label="Laporan rencana dan keputusan" class="table-wrapper">
            <table>
                <thead class="text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Rencana</th>
                        <th class="px-4 py-2.5">Destinasi</th>
                        <th class="px-4 py-2.5">Versi</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Keputusan</th>
                        <th class="px-4 py-2.5">Decision Maker</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($plans as $plan)
                        <tr>
                            <th class="px-4 py-2.5 text-left font-medium text-slate-900">
                                <a href="{{ route('plans.show', $plan) }}" class="hover:text-[#D66A22] hover:underline">{{ $plan->title }}</a>
                            </th>
                            <td class="px-4 py-2.5">
                                <a href="{{ route('destinations.show', $plan->destination_id) }}" class="hover:text-[#D66A22] hover:underline">{{ $plan->destination?->name }}</a>
                            </td>
                            <td class="px-4 py-2.5">v{{ $plan->version }}</td>
                            <td class="px-4 py-2.5">{{ $plan->status }}</td>
                            <td class="px-4 py-2.5">{{ $plan->decision?->outcome ?? '-' }}</td>
                            <td class="px-4 py-2.5">{{ $plan->decision?->decider?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-5 text-center text-slate-500">Belum ada rencana pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="no-print">{{ $plans->links() }}</div>
    </section>

    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Indikator Monitoring Terbaru</h2>
            <a href="{{ route('monitoring.index', $destinationId ? ['destination_id' => $destinationId] : []) }}" class="text-xs font-semibold text-[#9A4512] hover:underline no-print">Lihat detail monitoring &rarr;</a>
        </div>
        <div tabindex="0" role="region" aria-label="Laporan monitoring" class="table-wrapper">
            <table>
                <thead class="text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Destinasi</th>
                        <th class="px-4 py-2.5">Indikator</th>
                        <th class="px-4 py-2.5">Nilai / Batas</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($alerts as $alert)
                        <tr>
                            <th class="px-4 py-2.5 text-left font-medium text-slate-900">
                                <a href="{{ route('destinations.show', $alert->destination_id) }}" class="hover:text-[#D66A22] hover:underline">{{ $alert->destination?->name }}</a>
                            </th>
                            <td class="px-4 py-2.5">{{ $alert->indicator }}</td>
                            <td class="px-4 py-2.5">{{ $alert->value }} / {{ $alert->threshold }} {{ $alert->unit }}</td>
                            <td class="px-4 py-2.5">{{ $alert->status }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ $alert->observed_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-5 text-center text-slate-500">Belum ada data monitoring.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
