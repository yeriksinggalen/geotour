@extends('layouts.app')

@section('title', 'Analisis Spasial & AHP')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Analisis Spasial, Daya Dukung &amp; AHP (D3)</h1>
        <p class="text-sm text-slate-600">
            Menjalankan analisis aksesibilitas jalan, kedekatan zona konservasi, daya dukung pengunjung, serta pembobotan Analytic Hierarchy Process (AHP).
        </p>
    </div>

    @php($isAnalyst = auth()->user()->isSpatialAnalyst())
    <div class="{{ $isAnalyst ? 'grid lg:grid-cols-12 gap-6 items-start' : 'space-y-5' }}">
        <div class="{{ $isAnalyst ? 'lg:col-span-7' : '' }} bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Riwayat Eksekusi Analisis</h2>
                @if(!$isAnalyst)
                    <span class="text-xs px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">Mode Tinjauan &bull; Eksekusi oleh Spatial Analyst</span>
                @endif
            </div>
            <div tabindex="0" role="region" aria-label="Daftar analisis spasial" class="table-wrapper">
                <table>
                    <thead class="text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">ID</th>
                            <th class="px-4 py-2.5">Destinasi</th>
                            <th class="px-4 py-2.5">Metode</th>
                            <th class="px-4 py-2.5">Fitur</th>
                            <th class="px-4 py-2.5">Pembatasan</th>
                            <th class="px-4 py-2.5">Analis</th>
                            <th class="px-4 py-2.5">Hasil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($runs as $run)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs">#{{ $run->id }}</td>
                                <th class="px-4 py-2.5 text-left font-semibold text-slate-900">
                                    <div class="flex items-center gap-2.5">
                                        @if($run->destination)
                                            <x-destination-picture :destination="$run->destination" sizes="44px" class="h-8 w-11 rounded-md object-cover border border-slate-200 shrink-0" />
                                        @endif
                                        <a href="{{ route('destinations.show', $run->destination_id) }}" class="hover:text-[#D66A22] hover:underline">{{ $run->destination?->name }}</a>
                                    </div>
                                </th>
                                <td class="px-4 py-2.5 text-slate-600">{{ $run->method }}</td>
                                <td class="px-4 py-2.5">{{ $run->results_count }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="text-xs px-2 py-0.5 rounded-full {{ $run->restriction_status === 'conditional' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">
                                        {{ $run->restriction_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $run->creator?->name }}</td>
                                <td class="px-4 py-2.5">
                                    <a href="{{ route('analysis.show', $run) }}" class="text-[#9A4512] font-semibold hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada analisis dijalankan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $runs->links() }}</div>
        </div>

        @if($isAnalyst)
            <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
                <h2 class="text-base font-bold text-slate-900">Jalankan Analisis Baru</h2>
                <form method="POST" action="{{ route('analysis.run') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="destination_id" class="block text-sm font-medium text-slate-700 mb-1">Destinasi *</label>
                        <select id="destination_id" name="destination_id" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            @foreach($destinations as $dest)
                                <option value="{{ $dest->id }}">
                                    {{ $dest->name }} ({{ $dest->spatial_features_count }} fitur valid)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="method" class="block text-sm font-medium text-slate-700 mb-1">Metode Analisis *</label>
                        <select id="method" name="method" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            <option value="ahp_weighted_overlay">AHP &amp; Weighted Overlay</option>
                            <option value="combined_dss">Combined Spatial + Carrying Capacity DSS</option>
                            <option value="carrying_capacity">Carrying Capacity (RCC/ECC)</option>
                            <option value="accessibility_buffer">Accessibility &amp; Conservation Buffer</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="conservation_buffer_km" class="block text-xs font-medium text-slate-700 mb-1">Buffer (km)</label>
                            <input id="conservation_buffer_km" name="conservation_buffer_km" type="number" step="0.1" min="0.05" value="0.5" required class="w-full min-h-9 rounded-lg border border-slate-300 px-2.5 py-1 text-sm">
                        </div>
                        <div>
                            <label for="area_per_visitor_sqm" class="block text-xs font-medium text-slate-700 mb-1">m&sup2;/org</label>
                            <input id="area_per_visitor_sqm" name="area_per_visitor_sqm" type="number" step="1" min="1" value="25" required class="w-full min-h-9 rounded-lg border border-slate-300 px-2.5 py-1 text-sm">
                        </div>
                        <div>
                            <label for="rotation_factor" class="block text-xs font-medium text-slate-700 mb-1">Rotasi</label>
                            <input id="rotation_factor" name="rotation_factor" type="number" step="0.1" min="0.5" value="2.0" required class="w-full min-h-9 rounded-lg border border-slate-300 px-2.5 py-1 text-sm">
                        </div>
                    </div>

                    <fieldset class="border border-slate-200 rounded-xl p-3 space-y-2">
                        <legend class="text-xs font-bold text-slate-700 px-1">Bobot Kriteria AHP</legend>
                        @foreach($defaultCriteria as $idx => $c)
                            <div class="grid grid-cols-12 gap-2 items-center text-xs">
                                <input type="hidden" name="criteria[{{ $idx }}][code]" value="{{ $c['code'] }}">
                                <input type="hidden" name="criteria[{{ $idx }}][name]" value="{{ $c['name'] }}">
                                <span class="col-span-8 text-slate-700 truncate" title="{{ $c['name'] }}">{{ $c['code'] }} &mdash; {{ $c['name'] }}</span>
                                <input id="criterion-weight-{{ $idx }}" name="criteria[{{ $idx }}][weight]" type="number" step="0.01" min="0.01" value="{{ $c['weight'] }}" required class="col-span-4 rounded border border-slate-300 px-2 py-1 text-right">
                            </div>
                        @endforeach
                    </fieldset>

                    <details class="border border-slate-200 rounded-xl p-3 text-xs">
                        <summary class="font-semibold text-slate-800 cursor-pointer">Opsional: Matriks Pairwise AHP (Uji CR &le; 0.10)</summary>
                        <div class="mt-3 space-y-2">
                            <p class="text-slate-500">Isi segitiga atas skala Saaty (1–9). Sistem menghitung otomatis kebalikan (1/x) dan Consistency Ratio (CR).</p>
                            <div class="overflow-x-auto">
                                <table class="w-full text-center border-collapse">
                                    <thead>
                                        <tr>
                                            <th class="p-1"></th>
                                            @foreach($defaultCriteria as $c)
                                                <th class="p-1 font-mono">{{ $c['code'] }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($defaultCriteria as $r => $rc)
                                            <tr>
                                                <th class="p-1 font-mono text-left">{{ $rc['code'] }}</th>
                                                @foreach($defaultCriteria as $col => $cc)
                                                    <td class="p-0.5">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0.11"
                                                            max="9"
                                                            value="1"
                                                            data-ahp-cell="1"
                                                            data-row="{{ $r }}"
                                                            data-col="{{ $col }}"
                                                            @disabled($r >= $col)
                                                            class="w-12 rounded border border-slate-300 px-1 py-0.5 text-center {{ $r >= $col ? 'bg-slate-100 text-slate-500' : 'bg-white' }}"
                                                        >
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <input type="hidden" id="pairwise_json" name="pairwise_json" value="">
                            <button type="button" id="ahp-preview-btn" data-preview-url="{{ route('analysis.ahp-preview') }}" data-matrix-size="{{ count($defaultCriteria) }}"
                                    class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-medium hover:bg-slate-900">
                                Hitung Bobot &amp; Cek CR
                            </button>
                            <div id="ahp-preview-output" class="text-xs text-slate-600"></div>
                        </div>
                    </details>

                    <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                        Jalankan Analisis Spasial
                    </button>
                </form>
            </section>
        @endif
    </div>
</div>
@endsection
