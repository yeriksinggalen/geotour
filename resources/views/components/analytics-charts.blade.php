@props([
    'visitTrend',
    'capacityPressure',
    'monitoringSummary',
    'title' => 'Tren Kunjungan Wisatawan (30 Hari Terakhir)',
])

<section class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
        @php
            $pointCount = $visitTrend->count();
            $total30d = (int) $visitTrend->sum('total');
            $peakPoint = $visitTrend->sortByDesc('total')->first();
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>
                <p class="text-xs text-slate-500">
                    @if($pointCount > 0)
                        Total {{ number_format($total30d) }} kunjungan &bull; Puncak: <strong>{{ $peakPoint['label'] }}</strong> ({{ number_format($peakPoint['total']) }})
                    @else
                        Rekap observasi kunjungan harian 30 hari terakhir.
                    @endif
                </p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-[#FFF4E9] text-[#9A4512]">
                {{ $pointCount }} titik hari
            </span>
        </div>

        @if($visitTrend->isEmpty())
            <p class="text-sm text-slate-500 py-8 text-center">Belum ada data observasi kunjungan untuk grafik.</p>
        @else
            @php
                $maxVisit = max(1, (int) $visitTrend->max('total'));
                $svgW = 620;
                $plotLeft = 52;
                $plotRight = 604;
                $plotTop = 18;
                $plotBottom = 172;
                $plotW = $plotRight - $plotLeft;
                $plotH = $plotBottom - $plotTop;
                $n = max(1, $pointCount);
                $stepX = $n > 1 ? ($plotW / ($n - 1)) : 0;
                $barW = min(28, max(6, ($plotW / $n) * 0.52));

                $coords = [];
                foreach ($visitTrend->values() as $idx => $pt) {
                    $cx = $n > 1 ? ($plotLeft + ($idx * $stepX)) : ($plotLeft + ($plotW / 2));
                    $barH = max(4, round(($pt['total'] / $maxVisit) * $plotH));
                    $cy = $plotBottom - $barH;
                    $coords[] = [
                        'x' => round($cx, 1),
                        'y' => round($cy, 1),
                        'h' => $barH,
                        'pt' => $pt,
                        'idx' => $idx,
                    ];
                }

                $linePoints = collect($coords)->map(fn ($c) => "{$c['x']},{$c['y']}")->implode(' ');
                $firstX = $coords[0]['x'];
                $lastX = $coords[count($coords) - 1]['x'];
                $areaPoints = "{$firstX},{$plotBottom} {$linePoints} {$lastX},{$plotBottom}";
                $labelEvery = max(1, (int) ceil($n / 6));
            @endphp
            <svg viewBox="0 0 {{ $svgW }} 208" role="img" aria-label="{{ $title }}" class="w-full h-56">
                <defs>
                    <linearGradient id="gtVisitAreaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#D66A22" stop-opacity="0.28"/>
                        <stop offset="100%" stop-color="#D66A22" stop-opacity="0.02"/>
                    </linearGradient>
                </defs>

                @foreach([0.25, 0.5, 0.75, 1] as $frac)
                    @php $gy = $plotBottom - ($plotH * $frac); @endphp
                    <line x1="{{ $plotLeft }}" y1="{{ $gy }}" x2="{{ $plotRight }}" y2="{{ $gy }}" stroke="#F1F5F9" stroke-width="1"/>
                    <text x="{{ $plotLeft - 6 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="10" fill="#64748B">{{ number_format((int) round($maxVisit * $frac)) }}</text>
                @endforeach
                <line x1="{{ $plotLeft }}" y1="{{ $plotTop }}" x2="{{ $plotLeft }}" y2="{{ $plotBottom }}" stroke="#CBD5E1" stroke-width="1"/>
                <line x1="{{ $plotLeft }}" y1="{{ $plotBottom }}" x2="{{ $plotRight }}" y2="{{ $plotBottom }}" stroke="#CBD5E1" stroke-width="1"/>

                @if($n > 1)
                    <polygon points="{{ $areaPoints }}" fill="url(#gtVisitAreaGrad)"/>
                    <polyline points="{{ $linePoints }}" fill="none" stroke="#D66A22" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
                @endif

                @foreach($coords as $c)
                    <g>
                        <title>{{ $c['pt']['label'] }} ({{ $c['pt']['date'] }}): {{ number_format($c['pt']['total']) }} kunjungan (rata-rata {{ number_format($c['pt']['avg']) }} across {{ $c['pt']['records'] }} catatan)</title>
                        <rect x="{{ $c['x'] - ($barW / 2) }}" y="{{ $c['y'] }}" width="{{ $barW }}" height="{{ $c['h'] }}" rx="3" fill="#D66A22" fill-opacity="0.28"/>
                        <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="{{ $c['pt']['total'] === $peakPoint['total'] ? 4.5 : 3 }}" fill="{{ $c['pt']['total'] === $peakPoint['total'] ? '#9A4512' : '#D66A22' }}" stroke="#FFFFFF" stroke-width="1.5"/>
                        @if($c['idx'] % $labelEvery === 0 || $c['idx'] === $n - 1)
                            <text x="{{ $c['x'] }}" y="192" text-anchor="middle" font-size="10" fill="#475569">{{ $c['pt']['label'] }}</text>
                        @endif
                    </g>
                @endforeach
            </svg>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Beban Daya Dukung Destinasi</h2>
                <p class="text-xs text-slate-500">Rasio nilai observasi terbaru terhadap ambang batas kapasitas.</p>
            </div>
            <div class="flex items-center gap-1.5 text-[11px] font-semibold">
                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Normal: {{ $monitoringSummary['normal'] ?? 0 }}</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900">Warning: {{ $monitoringSummary['warning'] ?? 0 }}</span>
                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-800">Exceeded: {{ $monitoringSummary['exceeded'] ?? 0 }}</span>
            </div>
        </div>

        @if($capacityPressure->isEmpty())
            <p class="text-sm text-slate-500 py-8 text-center">Belum ada indikator monitoring untuk perbandingan kapasitas.</p>
        @else
            <div class="space-y-3">
                @foreach($capacityPressure as $row)
                    @php
                        $barCls = match ($row['status']) {
                            'exceeded' => 'bg-red-600',
                            'warning' => 'bg-amber-500',
                            default => 'bg-emerald-600',
                        };
                        $widthPct = min(100, max(4, (int) round(($row['ratio'] / 160) * 100)));
                    @endphp
                    <div class="space-y-1 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800 truncate">
                                {{ $row['name'] }}
                                <span class="font-mono text-[11px] text-slate-400">({{ $row['code'] }})</span>
                            </span>
                            <span class="font-bold shrink-0 {{ $row['status'] === 'exceeded' ? 'text-red-700' : ($row['status'] === 'warning' ? 'text-amber-700' : 'text-emerald-700') }}">
                                {{ $row['raw_ratio'] }}% batas
                            </span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden" title="{{ $row['indicator'] }}: {{ $row['value'] }}/{{ $row['threshold'] }} {{ $row['unit'] }}">
                            <div class="h-full rounded-full {{ $barCls }}" style="width: {{ $widthPct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
