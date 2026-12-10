@props([
    'open' => true,
    'highlightStatus' => null,
])

@php
    $userRole = auth()->user()?->role?->name;

    $steps = [
        ['no' => '1', 'actor' => 'Analyst / Manager', 'title' => 'Input Data & Foto', 'desc' => 'GeoJSON & kunjungan.', 'match' => ['spatial_analyst', 'destination_manager', 'administrator']],
        ['no' => '2', 'actor' => 'Dimulai dari: Spatial Analyst', 'title' => 'Analisis AHP & Kapasitas', 'desc' => 'Bobot CR ≤ 0.10 & zonasi.', 'match' => ['spatial_analyst']],
        ['no' => '3', 'actor' => 'Destination Manager', 'title' => 'Susun & Ajukan Plan', 'desc' => 'Draft v1 → kunci submitted.', 'match' => ['destination_manager']],
        ['no' => '4', 'actor' => 'Decision Maker', 'title' => 'Keputusan Immutable', 'desc' => 'Approve / Return v+1 / Reject.', 'match' => ['decision_maker']],
        ['no' => '5', 'actor' => 'Manager & Analyst', 'title' => 'Monitoring & Evaluasi', 'desc' => 'Pantau ambang batas & CCTV.', 'match' => ['destination_manager', 'spatial_analyst']],
    ];

    $roles = [
        ['slug' => 'spatial_analyst', 'name' => 'Spatial Analyst', 'badge' => 'Mulai (Step 2)', 'tone' => 'border-blue-200 bg-blue-50/40', 'duties' => 'Peta GeoJSON, AHP, daya dukung & evaluasi alert.'],
        ['slug' => 'destination_manager', 'name' => 'Destination Manager', 'badge' => 'Rencana (Step 3)', 'tone' => 'border-amber-200 bg-amber-50/40', 'duties' => 'Kunjungan, CCTV, draft rencana & revisi v+1.'],
        ['slug' => 'decision_maker', 'name' => 'Decision Maker', 'badge' => 'Putusan (Step 4)', 'tone' => 'border-emerald-200 bg-emerald-50/40', 'duties' => 'Review antrian submitted & keputusan permanen.'],
        ['slug' => 'administrator', 'name' => 'Administrator', 'badge' => 'Sistem & Audit', 'tone' => 'border-slate-200 bg-slate-50', 'duties' => 'Akun RBAC, bobot default & Audit Log.'],
    ];

    $planStatuses = [
        ['key' => 'draft', 'cls' => 'bg-slate-100 text-slate-800', 'meaning' => 'Masih dapat diedit Manager.'],
        ['key' => 'submitted', 'cls' => 'bg-amber-100 text-amber-900', 'meaning' => 'Terkunci menunggu Decision Maker.'],
        ['key' => 'approved', 'cls' => 'bg-emerald-100 text-emerald-800', 'meaning' => 'Disetujui resmi untuk dijalankan.'],
        ['key' => 'returned', 'cls' => 'bg-orange-100 text-orange-900', 'meaning' => 'Revisi dengan catatan → draft v+1.'],
        ['key' => 'rejected', 'cls' => 'bg-red-100 text-red-800', 'meaning' => 'Ditolak & diarsipkan.'],
    ];

    $restrictionStatuses = [
        ['label' => 'unrestricted', 'cls' => 'bg-emerald-100 text-emerald-800', 'meaning' => 'Bebas (diblokir Guardrail jika proteksi).'],
        ['label' => 'conditional', 'cls' => 'bg-amber-100 text-amber-900', 'meaning' => 'Terbatas kuota & mitigasi zona.'],
        ['label' => 'prohibited', 'cls' => 'bg-red-100 text-red-800', 'meaning' => 'Zona lindung, larangan pembangunan.'],
    ];

    $monitoringStatuses = [
        ['label' => 'normal', 'cls' => 'bg-emerald-100 text-emerald-800', 'meaning' => 'Aman (<85% ambang kapasitas).'],
        ['label' => 'warning', 'cls' => 'bg-amber-100 text-amber-900', 'meaning' => 'Mendekati batas (85%–100%).'],
        ['label' => 'exceeded', 'cls' => 'bg-red-100 text-red-800', 'meaning' => 'Melewati >100%, picu alert evaluasi.'],
    ];
@endphp

<section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden no-print">
    <details @if($open) open @endif class="group">
        <summary class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 cursor-pointer list-none hover:bg-slate-50/70 transition">
            <div class="flex items-center gap-3 min-w-0">
                <div class="hidden sm:flex -space-x-2 shrink-0" aria-hidden="true">
                    <img src="{{ asset('images/dest-ijen-640w.webp') }}" alt="" width="36" height="36" class="h-8 w-8 rounded-full object-cover ring-2 ring-white">
                    <img src="{{ asset('images/dest-cultural-640w.webp') }}" alt="" width="36" height="36" class="h-8 w-8 rounded-full object-cover ring-2 ring-white">
                    <img src="{{ asset('images/dest-karst-640w.webp') }}" alt="" width="36" height="36" class="h-8 w-8 rounded-full object-cover ring-2 ring-white">
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">
                        Panduan Alur Pengambilan Keputusan, Tanggung Jawab Peran &amp; Makna Status
                    </h2>
                    <p class="text-xs text-slate-500 truncate">
                        Diagram alur Spatial Analyst &rarr; Destination Manager &rarr; Decision Maker &amp; arti badge status.
                    </p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#9A4512] shrink-0">
                <span class="group-open:hidden">Buka Diagram &amp; Status</span>
                <span class="hidden group-open:inline">Tutup</span>
                <svg class="w-4 h-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
            </span>
        </summary>

        <div class="px-5 pb-5 pt-3 border-t border-slate-100 space-y-5">
            {{-- Visual Diagram + Photo Strip --}}
            <div class="grid lg:grid-cols-12 gap-4 items-center">
                <div class="lg:col-span-9 space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">1. Alur Pengambilan Keputusan</h3>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 overflow-x-auto">
                        <svg viewBox="0 0 860 112" role="img" aria-label="Diagram Alur Pengambilan Keputusan GeoTour" class="w-full min-w-[640px] h-28">
                            <defs>
                                <marker id="gtArrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#94A3B8"/>
                                </marker>
                                <marker id="gtReturnArrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#D66A22"/>
                                </marker>
                            </defs>
                            @foreach([
                                ['x' => 8,   'fill' => '#FFFFFF', 'stroke' => '#CBD5E1', 'num' => '1', 'badge' => '#334155', 't1' => 'Input Data', 't2' => 'Analyst / Manager'],
                                ['x' => 180, 'fill' => '#EFF6FF', 'stroke' => '#93C5FD', 'num' => '2', 'badge' => '#2563EB', 't1' => 'Analisis AHP', 't2' => 'Spatial Analyst'],
                                ['x' => 352, 'fill' => '#FFF7ED', 'stroke' => '#FDBA74', 'num' => '3', 'badge' => '#D66A22', 't1' => 'Draft & Ajukan', 't2' => 'Dest. Manager'],
                                ['x' => 524, 'fill' => '#ECFDF5', 'stroke' => '#6EE7B7', 'num' => '4', 'badge' => '#059669', 't1' => 'Putusan Final', 't2' => 'Decision Maker'],
                                ['x' => 696, 'fill' => '#FFFFFF', 'stroke' => '#CBD5E1', 'num' => '5', 'badge' => '#334155', 't1' => 'Monitoring Live', 't2' => 'Manager & Analyst'],
                            ] as $i => $node)
                                <rect x="{{ $node['x'] }}" y="12" width="148" height="60" rx="12" fill="{{ $node['fill'] }}" stroke="{{ $node['stroke'] }}" stroke-width="1.5"/>
                                <circle cx="{{ $node['x'] + 20 }}" cy="34" r="10" fill="{{ $node['badge'] }}"/>
                                <text x="{{ $node['x'] + 20 }}" y="38" text-anchor="middle" font-size="11" font-weight="700" fill="#FFFFFF">{{ $node['num'] }}</text>
                                <text x="{{ $node['x'] + 37 }}" y="37" font-size="12" font-weight="700" fill="#0F172A">{{ $node['t1'] }}</text>
                                <text x="{{ $node['x'] + 37 }}" y="55" font-size="10.5" fill="#475569">{{ $node['t2'] }}</text>
                                @if($i < 4)
                                    <line x1="{{ $node['x'] + 150 }}" y1="42" x2="{{ $node['x'] + 170 }}" y2="42" stroke="#94A3B8" stroke-width="2" marker-end="url(#gtArrow)"/>
                                @endif
                            @endforeach
                            {{-- Return loop arrow from Step 4 back to Step 3 --}}
                            <path d="M 598 74 L 598 96 L 426 96 L 426 75" fill="none" stroke="#D66A22" stroke-width="1.6" stroke-dasharray="4 3" marker-end="url(#gtReturnArrow)"/>
                            <rect x="465" y="86" width="96" height="18" rx="6" fill="#FFF4E9"/>
                            <text x="513" y="98" text-anchor="middle" font-size="9.5" font-weight="700" fill="#9A4512">return &rarr; revisi v+1</text>
                        </svg>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        @foreach($steps as $step)
                            @php($isMyStep = $userRole && in_array($userRole, $step['match'], true))
                            <div class="rounded-lg border px-2.5 py-2 text-[11px] {{ $isMyStep ? 'border-[#D66A22]/50 bg-[#FFF4E9]/50' : 'border-slate-200 bg-white' }}">
                                <div class="font-bold text-slate-900">{{ $step['no'] }}. {{ $step['title'] }}</div>
                                <div class="text-[#9A4512] font-medium truncate">{{ $step['actor'] }}</div>
                                <div class="text-slate-500">{{ $step['desc'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-3 grid grid-cols-2 gap-2">
                    @foreach([
                        ['images/dest-ijen-640w.webp', 'Konservasi'],
                        ['images/dest-cultural-640w.webp', 'Budaya'],
                        ['images/dest-agro-640w.webp', 'Agrowisata'],
                        ['images/dest-komodo-640w.webp', 'Bahari'],
                    ] as [$img, $cap])
                        <div class="relative h-20 rounded-xl overflow-hidden border border-slate-200">
                            <img src="{{ asset($img) }}" alt="{{ $cap }}" width="160" height="90" loading="lazy" class="w-full h-full object-cover">
                            <span class="absolute bottom-1 left-1.5 px-1.5 py-0.5 rounded bg-slate-950/75 text-white text-[10px] font-semibold">{{ $cap }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 2. Concise Role Responsibilities --}}
            <div class="space-y-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">2. Tanggung Jawab Masing-Masing Peran</h3>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                    @foreach($roles as $role)
                        @php($isCurrent = $userRole === $role['slug'])
                        <div class="rounded-xl border px-3 py-2.5 text-xs {{ $role['tone'] }} {{ $isCurrent ? 'ring-2 ring-[#D66A22]' : '' }}">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="font-bold text-slate-900">{{ $role['name'] }}</span>
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full {{ $isCurrent ? 'bg-[#D66A22] text-white' : 'bg-white/90 text-slate-700' }}">
                                    {{ $isCurrent ? 'Anda' : $role['badge'] }}
                                </span>
                            </div>
                            <p class="text-slate-600 mt-1 leading-snug">{{ $role['duties'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 3. Compact Status Meaning Pills --}}
            <div class="space-y-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">3. Makna Setiap Status di Sistem</h3>
                <div class="grid lg:grid-cols-3 gap-3">
                    <div class="rounded-xl border border-slate-200 p-3 space-y-1.5">
                        <div class="text-xs font-bold text-slate-900">Status Rencana (DSS)</div>
                        @foreach($planStatuses as $st)
                            <div class="flex items-center gap-2 text-xs rounded-md px-1.5 py-0.5 {{ $highlightStatus === $st['key'] ? 'bg-[#FFF4E9] ring-1 ring-[#D66A22]' : '' }}">
                                <span class="w-20 text-center shrink-0 px-1.5 py-0.5 rounded-full font-semibold {{ $st['cls'] }}">{{ $st['key'] }}</span>
                                <span class="text-slate-600">{{ $st['meaning'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 space-y-1.5">
                        <div class="text-xs font-bold text-slate-900">Status Pembatasan Zona</div>
                        @foreach($restrictionStatuses as $st)
                            <div class="flex items-center gap-2 text-xs px-1.5 py-0.5">
                                <span class="w-24 text-center shrink-0 px-1.5 py-0.5 rounded font-semibold {{ $st['cls'] }}">{{ $st['label'] }}</span>
                                <span class="text-slate-600">{{ $st['meaning'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 space-y-1.5">
                        <div class="text-xs font-bold text-slate-900">Status Monitoring Kapasitas</div>
                        @foreach($monitoringStatuses as $st)
                            <div class="flex items-center gap-2 text-xs px-1.5 py-0.5">
                                <span class="w-20 text-center shrink-0 px-1.5 py-0.5 rounded-full font-semibold uppercase {{ $st['cls'] }}">{{ $st['label'] }}</span>
                                <span class="text-slate-600">{{ $st['meaning'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </details>
</section>
