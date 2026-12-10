@extends('layouts.app')

@section('title', "Hasil Analisis #{$analysisRun->id}")

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="text-xs text-slate-500 mb-1">
                <a href="{{ route('analysis.index') }}" class="hover:underline">Analisis Spasial</a> /
                <a href="{{ route('destinations.show', $analysisRun->destination_id) }}" class="hover:underline">{{ $analysisRun->destination?->name }}</a> /
                #{{ $analysisRun->id }}
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Analisis #{{ $analysisRun->id }} &mdash; {{ $analysisRun->destination?->name }}</h1>
            <p class="text-sm text-slate-600">
                Metode: <strong>{{ $analysisRun->method }}</strong> &bull;
                Analis: {{ $analysisRun->creator?->name }} &bull;
                Waktu: {{ $analysisRun->run_at?->format('d M Y H:i') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('destinations.show', $analysisRun->destination_id) }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm font-medium hover:bg-slate-50">
                Detail Destinasi
            </a>
            <a href="{{ route('webgis.index', ['destination_id' => $analysisRun->destination_id]) }}" class="px-4 py-2 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-blue-700">
                Visualisasikan di WebGIS
            </a>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6 items-start">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <h2 class="text-base font-bold text-slate-900">Kriteria &amp; Bobot AHP</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach($analysisRun->criteria as $criterion)
                    <li class="py-2 flex items-center justify-between">
                        <div>
                            <span class="font-mono text-xs font-bold text-[#9A4512]">{{ $criterion->code }}</span>
                            <span class="text-slate-800 ml-1">{{ $criterion->name }}</span>
                        </div>
                        <span class="font-semibold text-slate-900">{{ number_format($criterion->weight * 100, 1) }}%</span>
                    </li>
                @endforeach
            </ul>
            @if(!empty($analysisRun->parameters_json['ahp_consistency']))
                @php($cr = $analysisRun->parameters_json['ahp_consistency'])
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-xs text-emerald-900">
                    <strong>Consistency Ratio (CR):</strong> {{ $cr['cr'] }} (&lambda;max = {{ $cr['lambda_max'] }})
                </div>
            @endif
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 text-xs text-slate-700 space-y-1">
                <div><strong>Rata-rata Pengunjung/Hari:</strong> {{ $analysisRun->source_snapshot['avg_daily_visitors'] ?? 0 }}</div>
                <div><strong>Buffer Konservasi:</strong> {{ $analysisRun->parameters_json['conservation_buffer_km'] ?? 0.5 }} km</div>
                <div><strong>Status Pembatasan Run:</strong> {{ $analysisRun->restriction_status }}</div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <h2 class="text-base font-bold text-slate-900">Hasil Penilaian &amp; Daya Dukung per Fitur</h2>
            <div tabindex="0" role="region" aria-label="Tabel hasil analisis per fitur" class="table-wrapper">
                <table>
                    <thead class="text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Fitur</th>
                            <th class="px-4 py-2.5">Skor Komposit</th>
                            <th class="px-4 py-2.5">Kapasitas</th>
                            <th class="px-4 py-2.5">Rasio Beban</th>
                            <th class="px-4 py-2.5">Klasifikasi</th>
                            <th class="px-4 py-2.5">Pembatasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach($analysisRun->results as $res)
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold text-slate-900">
                                    {{ $res->feature?->name }}
                                    <div class="text-xs font-normal text-slate-500">{{ $res->feature?->feature_type }}</div>
                                </th>
                                <td class="px-4 py-2.5 font-semibold">{{ number_format($res->composite_score, 2) }}</td>
                                <td class="px-4 py-2.5">{{ number_format($res->capacity_value ?? 0, 0) }}</td>
                                <td class="px-4 py-2.5">{{ number_format(($res->visitor_load_ratio ?? 0) * 100, 1) }}%</td>
                                <td class="px-4 py-2.5">
                                    <span class="text-xs px-2 py-0.5 rounded-full {{ $res->classification === 'protected' || $res->classification === 'over_capacity' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $res->classification }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="text-xs font-semibold {{ $res->restriction_status === 'prohibited' ? 'text-red-700' : ($res->restriction_status === 'conditional' ? 'text-amber-700' : 'text-emerald-700') }}">
                                        {{ $res->restriction_status }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
