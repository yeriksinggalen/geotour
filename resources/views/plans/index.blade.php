@extends('layouts.app')

@section('title', 'Rencana Tata Ruang & DSS')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Decision Support System: Rencana &amp; Persetujuan (D4/D5)</h1>
            <p class="text-sm text-slate-600">Susun rencana tata ruang berbasis hasil analisis, ajukan revisi terkunci, dan tetapkan keputusan.</p>
        </div>

        <search>
            <form method="GET" action="{{ route('plans.index') }}" class="flex items-center gap-2">
                <label for="status" class="sr-only">Filter status rencana</label>
                <select id="status" name="status" class="min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                    <option value="">Semua Status</option>
                    @foreach(['draft', 'submitted', 'approved', 'returned', 'rejected'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="min-h-10 px-4 py-1.5 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-900">
                    Filter
                </button>
            </form>
        </search>
    </div>

    <x-decision-workflow-guide :open="true" />

    @php($isManager = auth()->user()->isDestinationManager())
    <div class="{{ $isManager ? 'grid lg:grid-cols-12 gap-6 items-start' : 'space-y-5' }}">
        <div class="{{ $isManager ? 'lg:col-span-8' : '' }} bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Daftar Rencana Tata Ruang</h2>
                <div class="flex flex-wrap gap-1.5 text-xs">
                    @foreach(['' => 'Semua', 'submitted' => 'Menunggu Review', 'approved' => 'Disetujui', 'draft' => 'Draft', 'returned' => 'Dikembalikan', 'rejected' => 'Ditolak'] as $stKey => $stLabel)
                        <a href="{{ route('plans.index', $stKey !== '' ? ['status' => $stKey] : []) }}"
                           class="px-2.5 py-1 rounded-full border transition {{ (string)$status === (string)$stKey ? 'bg-[#FFF4E9] border-[#D66A22] text-[#9A4512] font-semibold' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            {{ $stLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div tabindex="0" role="region" aria-label="Daftar rencana tata ruang" class="table-wrapper">
                <table>
                    <thead class="text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Destinasi &amp; Rencana</th>
                            <th class="px-4 py-2.5">Versi</th>
                            <th class="px-4 py-2.5">Aksi</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Keputusan</th>
                            <th class="px-4 py-2.5">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($plans as $plan)
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold text-slate-900">
                                    <div class="flex items-center gap-3">
                                        @if($plan->destination)
                                            <a href="{{ route('destinations.show', $plan->destination_id) }}" class="h-10 w-14 rounded-lg overflow-hidden bg-slate-100 border border-slate-200 shrink-0 block">
                                                <x-destination-picture :destination="$plan->destination" sizes="56px" class="w-full h-full object-cover" />
                                            </a>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-900">{{ $plan->title }}</div>
                                            <a href="{{ route('destinations.show', $plan->destination_id) }}" class="text-xs font-normal text-[#9A4512] hover:underline">{{ $plan->destination?->name }}</a>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-2.5">v{{ $plan->version }}</td>
                                <td class="px-4 py-2.5">{{ $plan->actions_count }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="text-xs px-2 py-0.5 rounded-full font-semibold {{ match($plan->status) {
                                        'approved' => 'bg-emerald-100 text-emerald-800',
                                        'submitted' => 'bg-amber-100 text-amber-900',
                                        'returned' => 'bg-orange-100 text-orange-900',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        default => 'bg-slate-100 text-slate-700',
                                    } }}">{{ $plan->status }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">
                                    {{ $plan->decision ? ucfirst($plan->decision->outcome).' ('.$plan->decision->decider?->name.')' : '-' }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <a href="{{ route('plans.show', $plan) }}" class="text-[#9A4512] font-semibold hover:underline">Buka</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada rencana tata ruang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $plans->links() }}</div>
        </div>

        @if($isManager)
            <section class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs lg:sticky lg:top-22">
                <h2 class="text-base font-bold text-slate-900 mb-3">Buat Draft Rencana Baru</h2>
                <form method="POST" action="{{ route('plans.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="plan-dest" class="block text-sm font-medium text-slate-700 mb-1">Destinasi *</label>
                        <select id="plan-dest" name="destination_id" data-cascade-source="plan-run" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            @foreach($destinations as $dest)
                                <option value="{{ $dest->id }}">{{ $dest->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="plan-run" class="block text-sm font-medium text-slate-700 mb-1">Basis Analisis Spasial *</label>
                        <select id="plan-run" name="analysis_run_id" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            @foreach($analysisRuns as $run)
                                <option value="{{ $run->id }}" data-destination-id="{{ $run->destination_id }}">#{{ $run->id }} &mdash; {{ $run->destination?->name }} ({{ $run->method }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="plan-title" class="block text-sm font-medium text-slate-700 mb-1">Judul Rencana *</label>
                        <input id="plan-title" name="title" type="text" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="plan-summary" class="block text-sm font-medium text-slate-700 mb-1">Ringkasan Strategi</label>
                        <textarea id="plan-summary" name="summary" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"></textarea>
                    </div>
                    <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                        Buat Draft Rencana
                    </button>
                </form>
            </section>
        @endif
    </div>
</div>
@endsection
