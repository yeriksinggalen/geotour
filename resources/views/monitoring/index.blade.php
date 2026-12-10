@extends('layouts.app')

@section('title', 'Monitoring & Evaluasi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Monitoring &amp; Evaluasi Berkelanjutan (D4)</h1>
            <p class="text-sm text-slate-600">Pantau indikator kapasitas, lingkungan, dan deteksi otomatis pelampauan ambang batas.</p>
        </div>

        <search>
            <form method="GET" action="{{ route('monitoring.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="mon-dest" class="sr-only">Destinasi</label>
                <select id="mon-dest" name="destination_id" class="min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                    <option value="">Semua Destinasi</option>
                    @foreach($destinations as $dest)
                        <option value="{{ $dest->id }}" @selected((string)$destinationId === (string)$dest->id)>{{ $dest->name }}</option>
                    @endforeach
                </select>
                <label for="mon-status" class="sr-only">Status</label>
                <select id="mon-status" name="status" class="min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                    <option value="">Semua Status</option>
                    <option value="normal" @selected($status === 'normal')>Normal</option>
                    <option value="warning" @selected($status === 'warning')>Warning</option>
                    <option value="exceeded" @selected($status === 'exceeded')>Exceeded</option>
                </select>
                <button type="submit" class="min-h-10 px-4 py-1.5 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-900">
                    Filter
                </button>
            </form>
        </search>
    </div>

    <div class="grid grid-cols-3 gap-4">
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
            <div class="text-xs font-semibold uppercase text-emerald-800">Normal</div>
            <div class="text-2xl font-bold text-emerald-900">{{ $summary['normal'] }}</div>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
            <div class="text-xs font-semibold uppercase text-amber-800">Mendekati Ambang (&ge;85%)</div>
            <div class="text-2xl font-bold text-amber-900">{{ $summary['warning'] }}</div>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-xl p-4">
            <div class="text-xs font-semibold uppercase text-red-800">Melampaui Batas (Reassessment)</div>
            <div class="text-2xl font-bold text-red-900">{{ $summary['exceeded'] }}</div>
        </div>
    </div>

    @php($canRecordMonitoring = auth()->user()->hasRole(['destination_manager', 'spatial_analyst']))
    <div class="{{ $canRecordMonitoring ? 'grid lg:grid-cols-12 gap-6 items-start' : 'space-y-5' }}">
        <div class="{{ $canRecordMonitoring ? 'lg:col-span-8' : '' }} bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div tabindex="0" role="region" aria-label="Catatan monitoring indikator" class="table-wrapper">
                <table>
                    <thead class="text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Destinasi</th>
                            <th class="px-4 py-2.5">Indikator</th>
                            <th class="px-4 py-2.5">Nilai / Batas</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Waktu</th>
                            <th class="px-4 py-2.5">Pencatat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($records as $rec)
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold text-slate-900">
                                    <div class="flex items-center gap-2.5">
                                        @if($rec->destination)
                                            <x-destination-picture :destination="$rec->destination" sizes="44px" class="h-9 w-12 rounded-lg object-cover border border-slate-200 shrink-0" />
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('destinations.show', $rec->destination_id) }}" class="hover:text-[#D66A22] hover:underline">{{ $rec->destination?->name }}</a>
                                            @if($rec->spatialPlan)
                                                <div class="text-xs font-normal text-slate-500 truncate max-w-[220px]">
                                                    <a href="{{ route('plans.show', $rec->spatialPlan) }}" class="text-[#9A4512] hover:underline">{{ $rec->spatialPlan->title }}</a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-2.5">
                                    {{ $rec->indicator }}
                                    @if($rec->evidence_ref)
                                        <div class="text-xs text-slate-500 font-mono">Ref: {{ $rec->evidence_ref }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 font-semibold">
                                    {{ $rec->value }} / {{ $rec->threshold }} <span class="text-xs font-normal text-slate-500">{{ $rec->unit }}</span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="text-xs px-2 py-0.5 rounded-full font-semibold {{ match($rec->status) {
                                        'exceeded' => 'bg-red-100 text-red-800',
                                        'warning' => 'bg-amber-100 text-amber-900',
                                        default => 'bg-emerald-100 text-emerald-800',
                                    } }}">{{ $rec->status }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $rec->observed_at?->format('d M Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $rec->recorder?->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada catatan monitoring.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $records->links() }}</div>
        </div>

        @if($canRecordMonitoring)
            <section class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs lg:sticky lg:top-22">
                <h2 class="text-base font-bold text-slate-900 mb-3">Catat Observasi Baru</h2>
                <form method="POST" action="{{ route('monitoring.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="m-dest" class="block text-sm font-medium text-slate-700 mb-1">Destinasi *</label>
                        <select id="m-dest" name="destination_id" data-cascade-source="m-plan" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            @foreach($destinations as $dest)
                                <option value="{{ $dest->id }}">{{ $dest->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="m-plan" class="block text-sm font-medium text-slate-700 mb-1">Rencana Terkait (Opsional)</label>
                        <select id="m-plan" name="spatial_plan_id" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            <option value="">Tidak ditautkan</option>
                            @foreach($plans as $pl)
                                <option value="{{ $pl->id }}" data-destination-id="{{ $pl->destination_id }}">{{ $pl->destination?->code }} &mdash; {{ $pl->title }} (v{{ $pl->version }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="m-indicator" class="block text-sm font-medium text-slate-700 mb-1">Indikator *</label>
                        <input id="m-indicator" name="indicator" type="text" required placeholder="Kepadatan Pengunjung Harian" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="m-value" class="block text-xs font-medium text-slate-700 mb-1">Nilai *</label>
                            <input id="m-value" name="value" type="number" step="0.01" required class="w-full min-h-10 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="m-threshold" class="block text-xs font-medium text-slate-700 mb-1">Ambang *</label>
                            <input id="m-threshold" name="threshold" type="number" step="0.01" min="0.01" required class="w-full min-h-10 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="m-unit" class="block text-xs font-medium text-slate-700 mb-1">Unit *</label>
                            <input id="m-unit" name="unit" type="text" required value="orang/hari" class="w-full min-h-10 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label for="m-observed" class="block text-sm font-medium text-slate-700 mb-1">Waktu Observasi *</label>
                        <input id="m-observed" name="observed_at" type="datetime-local" required value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="m-ref" class="block text-sm font-medium text-slate-700 mb-1">Referensi Bukti</label>
                        <input id="m-ref" name="evidence_ref" type="text" placeholder="LOG-2026-01" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="m-notes" class="block text-sm font-medium text-slate-700 mb-1">Catatan Evaluasi</label>
                        <textarea id="m-notes" name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"></textarea>
                    </div>
                    <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                        Simpan Observasi
                    </button>
                </form>
            </section>
        @endif
    </div>
</div>
@endsection
