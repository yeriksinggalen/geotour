@extends('layouts.app')

@section('title', $plan->title)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="text-xs text-slate-500 mb-1">
                <a href="{{ route('plans.index') }}" class="hover:underline">Rencana &amp; DSS</a> / v{{ $plan->version }}
            </div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $plan->title }}</h1>
            <p class="text-sm text-slate-600 mt-1">
                Destinasi: <a href="{{ route('destinations.show', $plan->destination_id) }}" class="font-semibold text-[#9A4512] hover:underline">{{ $plan->destination?->name }}</a> &bull;
                Basis Analisis: <a href="{{ route('analysis.show', $plan->analysis_run_id) }}" class="text-[#9A4512] hover:underline">#{{ $plan->analysis_run_id }}</a> &bull;
                Status: <strong class="uppercase">{{ $plan->status }}</strong>
            </p>
            @if($plan->parentPlan)
                <p class="text-xs text-amber-800 mt-1">
                    Revisi dari: <a href="{{ route('plans.show', $plan->parentPlan) }}" class="underline font-semibold">{{ $plan->parentPlan->title }} (v{{ $plan->parentPlan->version }})</a>
                </p>
            @endif
        </div>

        @if(auth()->user()->isDestinationManager() && $plan->isEditable())
            <form method="POST" action="{{ route('plans.submit', $plan) }}"
                  data-confirm-title="Ajukan &amp; Kunci Revisi"
                  data-confirm="Setelah diajukan, draft v{{ $plan->version }} akan dikunci dan dikirim ke Decision Maker. Lanjutkan?">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                    Ajukan untuk Review
                </button>
            </form>
        @endif
    </div>

    @if($plan->summary)
        <div class="bg-white rounded-xl border border-slate-200 p-4 text-sm text-slate-700">
            {{ $plan->summary }}
        </div>
    @endif

    @php
        $statusHelp = match ($plan->status) {
            'draft' => 'Draft masih dapat diubah oleh Destination Manager (tambah/hapus aksi rekomendasi) sebelum diajukan untuk review.',
            'submitted' => 'Versi ini dikunci dan sedang menunggu keputusan permanen (Approve / Return / Reject) dari Decision Maker.',
            'approved' => 'Rencana telah disetujui secara resmi dan menjadi acuan implementasi serta pemantauan daya dukung.',
            'returned' => 'Rencana dikembalikan untuk revisi. Cek catatan keputusan dan lanjutkan penyempurnaan pada draft revisi versi terbaru.',
            'rejected' => 'Rencana ditolak pada versi ini dan disimpan sebagai arsip keputusan.',
            default => '',
        };
    @endphp
    @if($statusHelp !== '')
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-2">
            <span><strong class="uppercase text-slate-900">Arti Status {{ $plan->status }}:</strong> {{ $statusHelp }}</span>
        </div>
    @endif

    <x-decision-workflow-guide :open="false" :highlight-status="$plan->status" />

    @php
        $showActionForm = auth()->user()->isDestinationManager() && $plan->isEditable();
        $showDecisionForm = auth()->user()->isDecisionMaker() && $plan->status === 'submitted' && !$plan->decision;
        $hasSidePanel = $showActionForm || $showDecisionForm;
    @endphp

    <div class="{{ $hasSidePanel ? 'grid lg:grid-cols-12 gap-6 items-start' : 'space-y-6' }}">
        <div class="{{ $hasSidePanel ? 'lg:col-span-8 space-y-6' : 'space-y-6' }}">
            <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
                <h2 class="text-base font-bold text-slate-900">Daftar Aksi Rekomendasi ({{ $plan->actions->count() }})</h2>
                <div tabindex="0" role="region" aria-label="Aksi rencana tata ruang" class="table-wrapper">
                    <table>
                        <thead class="text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Aksi</th>
                                <th class="px-4 py-2.5">Fitur Target</th>
                                <th class="px-4 py-2.5">Prioritas</th>
                                <th class="px-4 py-2.5">Pembatasan</th>
                                <th class="px-4 py-2.5">Target</th>
                                @if(auth()->user()->isDestinationManager() && $plan->isEditable())
                                    <th class="px-4 py-2.5">Hapus</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($plan->actions as $act)
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-medium text-slate-900">
                                        {{ $act->action }}
                                        @if($act->rationale)
                                            <div class="text-xs font-normal text-slate-500">{{ $act->rationale }}</div>
                                        @endif
                                    </th>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $act->feature?->name ?? 'Umum' }}</td>
                                    <td class="px-4 py-2.5">{{ ucfirst($act->priority) }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="text-xs px-2 py-0.5 rounded {{ $act->restriction_status === 'prohibited' ? 'bg-red-100 text-red-800' : ($act->restriction_status === 'conditional' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800') }}">
                                            {{ $act->restriction_status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-slate-500">{{ $act->target_date?->format('d M Y') ?? '-' }}</td>
                                    @if(auth()->user()->isDestinationManager() && $plan->isEditable())
                                        <td class="px-4 py-2.5">
                                            <form method="POST" action="{{ route('plans.actions.destroy', [$plan, $act]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-red-700 hover:underline font-semibold">Hapus</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-4 text-center text-slate-500">Belum ada aksi rekomendasi pada rencana ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if($plan->decision)
                <section class="rounded-2xl border {{ $plan->decision->outcome === 'approve' ? 'border-emerald-300 bg-emerald-50/70' : ($plan->decision->outcome === 'return' ? 'border-amber-300 bg-amber-50/70' : 'border-red-300 bg-red-50/70') }} p-5 space-y-2">
                    <h2 class="text-base font-bold text-slate-900">Keputusan Resmi (Immutable — D5)</h2>
                    <p class="text-sm">
                        <strong>Outcome:</strong> {{ strtoupper($plan->decision->outcome) }} &bull;
                        <strong>Oleh:</strong> {{ $plan->decision->decider?->name }} &bull;
                        <strong>Waktu:</strong> {{ $plan->decision->decided_at?->format('d M Y H:i') }}
                    </p>
                    @if($plan->decision->remarks)
                        <p class="text-sm text-slate-700"><strong>Catatan:</strong> {{ $plan->decision->remarks }}</p>
                    @endif
                    @if($plan->revisions->isNotEmpty())
                        <p class="text-xs text-slate-700 pt-1">
                            Revisi berikutnya:
                            @foreach($plan->revisions as $rev)
                                <a href="{{ route('plans.show', $rev) }}" class="underline font-semibold">{{ $rev->title }} v{{ $rev->version }} ({{ $rev->status }})</a>
                            @endforeach
                        </p>
                    @endif
                </section>
            @endif
        </div>

        @if($hasSidePanel)
            <div class="lg:col-span-4 space-y-6">
                @if($showActionForm)
                <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Aksi Rekomendasi</h2>
                    <form method="POST" action="{{ route('plans.actions.store', $plan) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="feature_id" class="block text-sm font-medium text-slate-700 mb-1">Fitur Spasial Target</label>
                            <select id="feature_id" name="feature_id" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                <option value="">Seluruh Destinasi (Umum)</option>
                                @foreach($plan->destination->spatialFeatures as $feat)
                                    <option value="{{ $feat->id }}">
                                        {{ $feat->name }} ({{ $feat->feature_type }}){{ $feat->isProtected() ? ' [TERPROTEKSI]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="action-text" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Aksi *</label>
                            <input id="action-text" name="action" type="text" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="priority" class="block text-sm font-medium text-slate-700 mb-1">Prioritas *</label>
                                <select id="priority" name="priority" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    <option value="high">High</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div>
                                <label for="restriction_status" class="block text-sm font-medium text-slate-700 mb-1">Status Pembatasan *</label>
                                <select id="restriction_status" name="restriction_status" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    <option value="conditional">Conditional (Terbatas)</option>
                                    <option value="prohibited">Prohibited (Proteksi)</option>
                                    <option value="unrestricted">Unrestricted (Pengembangan)</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="target_date" class="block text-sm font-medium text-slate-700 mb-1">Target Selesai</label>
                            <input id="target_date" name="target_date" type="date" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="rationale" class="block text-sm font-medium text-slate-700 mb-1">Justifikasi Spasial</label>
                            <textarea id="rationale" name="rationale" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"></textarea>
                        </div>
                        <button type="submit" class="w-full min-h-10 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
                            Tambahkan Aksi
                        </button>
                    </form>
                </section>
            @endif

            @if(auth()->user()->isDecisionMaker() && $plan->status === 'submitted' && !$plan->decision)
                <section class="bg-white rounded-2xl border-2 border-[#D66A22] p-5 shadow-xs space-y-3">
                    <h2 class="text-base font-bold text-slate-900">Panel Keputusan (Decision Maker)</h2>
                    <p class="text-xs text-slate-600">Keputusan bersifat permanen per revisi. Mengembalikan rencana akan otomatis membuat draft revisi v{{ $plan->version + 1 }}.</p>
                    <form method="POST" action="{{ route('plans.decide', $plan) }}" class="space-y-3"
                          data-confirm-title="Konfirmasi Keputusan Final"
                          data-confirm="Keputusan ini akan disimpan secara permanen (immutable) untuk revisi v{{ $plan->version }}. Lanjutkan?">
                        @csrf
                        <fieldset class="space-y-1.5">
                            <legend class="text-sm font-medium text-slate-700">Pilih Keputusan *</legend>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="outcome" value="approve" required class="accent-emerald-700"> Setujui (Approve)
                            </label>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="outcome" value="return" required class="accent-amber-600"> Kembalikan untuk Revisi (Return)
                            </label>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="outcome" value="reject" required class="accent-red-700"> Tolak &amp; Arsipkan (Reject)
                            </label>
                        </fieldset>
                        <div>
                            <label for="remarks" class="block text-sm font-medium text-slate-700 mb-1">Catatan Keputusan</label>
                            <textarea id="remarks" name="remarks" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"></textarea>
                        </div>
                        <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                            Tetapkan Keputusan
                        </button>
                    </form>
                </section>
            @endif
            </div>
        @endif
    </div>
</div>
@endsection
