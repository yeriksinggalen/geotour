@extends('layouts.app')

@section('title', $destination->name)

@section('content')
@php
    $canEditData = auth()->user()->hasRole(['administrator', 'spatial_analyst', 'destination_manager']);
@endphp

<div class="space-y-6">
    <section class="relative rounded-3xl overflow-hidden border border-slate-200 bg-slate-900 min-h-[240px] sm:min-h-[290px]">
        <x-destination-picture
            :destination="$destination"
            :priority="true"
            sizes="(max-width: 1280px) 100vw, 1280px"
            class="absolute inset-0 w-full h-full object-cover"
        />
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/50 to-slate-900/20"></div>
        <div class="relative h-full p-6 sm:p-8 flex flex-col justify-between gap-6 text-white">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-xs">
                    <a href="{{ route('destinations.index') }}" class="px-2.5 py-1 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-xs">Destinasi</a>
                    <span class="font-mono px-2.5 py-1 rounded-full bg-white/15 backdrop-blur-xs">{{ $destination->code }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/90 font-semibold">{{ ucfirst($destination->status) }}</span>
                    @if($destination->is_simulation)
                        <span class="px-2.5 py-1 rounded-full bg-amber-400 text-amber-950 font-bold">SIMULASI</span>
                    @endif
                </div>
                <a href="{{ route('webgis.index', ['destination_id' => $destination->id]) }}" class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow">
                    Buka di Peta WebGIS
                </a>
            </div>

            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl">
                    <h1 class="text-2xl sm:text-3xl font-bold leading-tight">{{ $destination->name }}</h1>
                    @if($destination->description)
                        <p class="text-sm text-slate-200 mt-1.5">{{ $destination->description }}</p>
                    @endif
                </div>
                <div class="flex gap-3 text-center">
                    <div class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-xs border border-white/15">
                        <div class="text-lg font-bold">{{ $destination->spatialFeatures->count() }}</div>
                        <div class="text-[11px] text-slate-200">Fitur Spasial</div>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-xs border border-white/15">
                        <div class="text-lg font-bold">{{ $destination->analysisRuns->count() }}</div>
                        <div class="text-[11px] text-slate-200">Analisis</div>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-xs border border-white/15">
                        <div class="text-lg font-bold">{{ $destination->spatialPlans->count() }}</div>
                        <div class="text-[11px] text-slate-200">Rencana</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="{{ $canEditData ? 'grid lg:grid-cols-12 gap-6 items-start' : 'grid lg:grid-cols-2 gap-6 items-start' }}">
        <div class="{{ $canEditData ? 'lg:col-span-8 space-y-6' : 'lg:col-span-2 grid lg:grid-cols-2 gap-6 items-start' }}">
            <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
                <h2 class="text-base font-bold text-slate-900">Fitur Spasial &amp; GeoJSON ({{ $destination->spatialFeatures->count() }})</h2>
                <div tabindex="0" role="region" aria-label="Fitur spasial destinasi" class="table-wrapper">
                    <table>
                        <thead class="text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Nama Fitur</th>
                                <th class="px-4 py-2.5">Tipe</th>
                                <th class="px-4 py-2.5">Geometri / CRS</th>
                                <th class="px-4 py-2.5">Proteksi</th>
                                @if($canEditData)
                                    <th class="px-4 py-2.5">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($destination->spatialFeatures as $feat)
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-medium text-slate-900">{{ $feat->name }}</th>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $feat->feature_type }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ $feat->geometry_json['type'] ?? '-' }} ({{ $feat->crs }})</td>
                                    <td class="px-4 py-2.5">
                                        @if($feat->isProtected())
                                            <span class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-800 font-semibold">Terproteksi</span>
                                        @else
                                            <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">Normal</span>
                                        @endif
                                    </td>
                                    @if($canEditData)
                                        <td class="px-4 py-2.5">
                                            <form method="POST" action="{{ route('features.destroy', $feat) }}"
                                                  data-confirm-title="Hapus Fitur Spasial"
                                                  data-confirm="Hapus fitur '{{ $feat->name }}' dari destinasi ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Hapus</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-4 text-center text-slate-500">Belum ada fitur spasial.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
                <h2 class="text-base font-bold text-slate-900">Observasi Kunjungan (D3)</h2>
                <div tabindex="0" role="region" aria-label="Riwayat kunjungan" class="table-wrapper">
                    <table>
                        <thead class="text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Tanggal</th>
                                <th class="px-4 py-2.5">Jumlah Pengunjung</th>
                                <th class="px-4 py-2.5">Periode</th>
                                <th class="px-4 py-2.5">Sumber</th>
                                <th class="px-4 py-2.5">Dicatat Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($destination->visitObservations as $visit)
                                <tr>
                                    <td class="px-4 py-2.5">{{ $visit->observed_at?->format('d M Y') }}</td>
                                    <td class="px-4 py-2.5 font-semibold">{{ number_format($visit->visitor_count) }}</td>
                                    <td class="px-4 py-2.5">{{ $visit->period_type }}</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $visit->source }}</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $visit->recorder?->name }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-4 text-center text-slate-500">Belum ada catatan kunjungan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            @if($destination->cameras->isNotEmpty())
                <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3 {{ $canEditData ? '' : 'lg:col-span-2' }}">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-slate-900">Pantauan CCTV Live Video ({{ $destination->cameras->count() }})</h2>
                        <button type="button" data-cctv-refresh class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Muat Ulang Stream
                        </button>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach($destination->cameras as $cam)
                            <x-cctv-card :camera="$cam" :can-delete="$canEditData" />
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3 {{ $canEditData ? '' : 'lg:col-span-2' }}">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Analisis, Rencana &amp; Monitoring Terkait</h2>
                    <a href="{{ route('reports.index', ['destination_id' => $destination->id]) }}" class="text-xs font-semibold text-[#9A4512] hover:underline">Laporan Destinasi &rarr;</a>
                </div>
                <div class="grid sm:grid-cols-3 gap-4 text-xs">
                    <div class="rounded-xl border border-slate-200 p-3 space-y-1.5">
                        <div class="font-bold text-slate-800 uppercase">Analisis Spasial ({{ $destination->analysisRuns->count() }})</div>
                        @forelse($destination->analysisRuns as $run)
                            <a href="{{ route('analysis.show', $run) }}" class="block text-[#9A4512] hover:underline truncate">
                                #{{ $run->id }} &bull; {{ $run->method }} ({{ $run->restriction_status }})
                            </a>
                        @empty
                            <span class="text-slate-500">Belum ada analisis.</span>
                        @endforelse
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 space-y-1.5">
                        <div class="font-bold text-slate-800 uppercase">Rencana DSS ({{ $destination->spatialPlans->count() }})</div>
                        @forelse($destination->spatialPlans as $pl)
                            <a href="{{ route('plans.show', $pl) }}" class="block text-[#9A4512] hover:underline truncate">
                                v{{ $pl->version }} ({{ $pl->status }}) &bull; {{ $pl->title }}
                            </a>
                        @empty
                            <span class="text-slate-500">Belum ada rencana.</span>
                        @endforelse
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 space-y-1.5">
                        <div class="font-bold text-slate-800 uppercase">Monitoring ({{ $destination->monitoringRecords->count() }})</div>
                        @forelse($destination->monitoringRecords->take(4) as $mon)
                            <a href="{{ route('monitoring.index', ['destination_id' => $destination->id, 'status' => $mon->status]) }}" class="block text-slate-700 hover:text-[#9A4512] hover:underline truncate">
                                <span class="font-semibold uppercase">{{ $mon->status }}</span> &bull; {{ $mon->indicator }}
                            </a>
                        @empty
                            <span class="text-slate-500">Belum ada catatan.</span>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>

        @if($canEditData)
            <div class="lg:col-span-4 space-y-6">
                <details class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                    <summary class="text-base font-bold text-slate-900 cursor-pointer">Perbarui Profil &amp; Foto Destinasi</summary>
                    <form method="POST" action="{{ route('destinations.update', $destination) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="edit-name" class="block text-sm font-medium text-slate-700 mb-1">Nama *</label>
                            <input id="edit-name" name="name" type="text" required value="{{ $destination->name }}" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="edit-type" class="block text-sm font-medium text-slate-700 mb-1">Tipe *</label>
                                <select id="edit-type" name="type" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    @foreach(['natural', 'ecotourism', 'marine', 'cultural', 'agrotourism', 'heritage'] as $opt)
                                        <option value="{{ $opt }}" @selected($destination->type === $opt)>{{ ucfirst($opt) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="edit-status" class="block text-sm font-medium text-slate-700 mb-1">Status *</label>
                                <select id="edit-status" name="status" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    @foreach(['active', 'draft', 'restricted', 'inactive'] as $st)
                                        <option value="{{ $st }}" @selected($destination->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <input type="hidden" name="source" value="{{ $destination->source }}">
                        <div>
                            <label for="edit-cover" class="block text-sm font-medium text-slate-700 mb-1">Ganti Foto Sampul</label>
                            <input id="edit-cover" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-slate-600">
                        </div>
                        <div>
                            <label for="edit-desc" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                            <textarea id="edit-desc" name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">{{ $destination->description }}</textarea>
                        </div>
                        <button type="submit" class="w-full min-h-10 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
                            Perbarui Destinasi
                        </button>
                    </form>
                </details>

                <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Fitur GeoJSON</h2>
                    <form method="POST" action="{{ route('destinations.features.store', $destination) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="feat-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Fitur *</label>
                            <input id="feat-name" name="name" type="text" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="feat-type" class="block text-sm font-medium text-slate-700 mb-1">Tipe *</label>
                                <select id="feat-type" name="feature_type" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    <option value="attraction_point">Attraction Point</option>
                                    <option value="boundary">Boundary</option>
                                    <option value="access_road">Access Road</option>
                                    <option value="facility">Facility</option>
                                    <option value="conservation_zone">Conservation Zone</option>
                                    <option value="buffer_zone">Buffer Zone</option>
                                </select>
                            </div>
                            <div>
                                <label for="feat-crs" class="block text-sm font-medium text-slate-700 mb-1">CRS *</label>
                                <select id="feat-crs" name="crs" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    <option value="EPSG:4326">EPSG:4326</option>
                                    <option value="EPSG:3857">EPSG:3857</option>
                                    <option value="LOCAL:SIMULATION">LOCAL:SIMULATION</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="geometry_raw" class="block text-sm font-medium text-slate-700 mb-1">GeoJSON Geometry *</label>
                            <div class="mb-2 rounded-xl border border-slate-200 overflow-hidden bg-slate-100">
                                <div
                                    id="feature-picker-map"
                                    data-lat="{{ $pickerCenter['lat'] }}"
                                    data-lng="{{ $pickerCenter['lng'] }}"
                                ></div>
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-slate-50 border-t border-slate-200 text-xs">
                                    <span id="picker-mode-hint" class="text-slate-600">Klik peta untuk isi titik/simpul koordinat otomatis.</span>
                                    <button type="button" id="picker-clear-btn" class="px-2.5 py-1 rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 font-medium">
                                        Reset Titik
                                    </button>
                                </div>
                            </div>
                            <textarea id="geometry_raw" name="geometry_raw" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono">{{ json_encode(['type' => 'Point', 'coordinates' => [round($pickerCenter['lng'], 5), round($pickerCenter['lat'], 5)]]) }}</textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="daily_capacity" class="block text-xs font-medium text-slate-700 mb-1">Kapasitas Harian</label>
                                <input id="daily_capacity" name="daily_capacity" type="number" min="1" placeholder="350" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                            <div>
                                <label for="feat-source" class="block text-xs font-medium text-slate-700 mb-1">Sumber *</label>
                                <input id="feat-source" name="source" type="text" required value="field_survey" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <input id="is_protected" name="is_protected" type="checkbox" value="1" class="h-4 w-4 accent-[#D66A22]">
                            <label for="is_protected" class="text-sm text-slate-700">Zona Terproteksi / Konservasi</label>
                        </div>
                        <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                            Validasi &amp; Simpan Fitur
                        </button>
                    </form>
                </section>

                <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900 mb-3">Catat Kunjungan Wisata</h2>
                    <form method="POST" action="{{ route('destinations.visits.store', $destination) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="observed_at" class="block text-sm font-medium text-slate-700 mb-1">Tanggal *</label>
                            <input id="observed_at" name="observed_at" type="date" required value="{{ now()->toDateString() }}" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="visitor_count" class="block text-sm font-medium text-slate-700 mb-1">Jumlah *</label>
                                <input id="visitor_count" name="visitor_count" type="number" min="0" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                            <div>
                                <label for="period_type" class="block text-sm font-medium text-slate-700 mb-1">Periode *</label>
                                <select id="period_type" name="period_type" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    <option value="daily">Harian</option>
                                    <option value="weekly">Mingguan</option>
                                    <option value="monthly">Bulanan</option>
                                    <option value="seasonal">Musiman</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="visit-source" class="block text-sm font-medium text-slate-700 mb-1">Sumber *</label>
                            <input id="visit-source" name="source" type="text" required value="gate_ticketing" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <button type="submit" class="w-full min-h-10 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
                            Simpan Observasi Kunjungan
                        </button>
                    </form>
                </section>

                <details class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                    <summary class="text-base font-bold text-slate-900 cursor-pointer">Hubungkan Kamera CCTV</summary>
                    <form method="POST" action="{{ route('destinations.cameras.store', $destination) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="cam-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Kamera *</label>
                            <input id="cam-name" name="name" type="text" required placeholder="Kawah Utara / Gerbang Utama" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="cam-provider" class="block text-sm font-medium text-slate-700 mb-1">Sumber Feed *</label>
                            <select id="cam-provider" name="provider" data-cctv-provider required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                <option value="youtube_embed">YouTube Live Video Stream</option>
                                <option value="hls_stream">HLS Live Video Stream (.m3u8)</option>
                                <option value="magma_esdm">MAGMA Indonesia (Snapshot Berkala)</option>
                                <option value="snapshot_url">URL Snapshot Gambar (HTTPS)</option>
                            </select>
                        </div>
                        <div data-cctv-magma-fields class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label for="cam-station" class="block text-xs font-medium text-slate-700 mb-1">Stasiun MAGMA</label>
                                <select id="cam-station" name="source_code" class="w-full min-h-10 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    @foreach($magmaStations as $stCode => $stLabel)
                                        <option value="{{ $stCode }}">{{ $stCode }} &mdash; {{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="cam-index" class="block text-xs font-medium text-slate-700 mb-1">Kamera #</label>
                                <input id="cam-index" name="camera_index" type="number" min="0" max="10" value="0" class="w-full min-h-10 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                            </div>
                        </div>
                        <div data-cctv-url-fields hidden>
                            <label for="cam-url" class="block text-sm font-medium text-slate-700 mb-1">URL Stream / Snapshot *</label>
                            <input id="cam-url" name="stream_url" type="url" placeholder="https://www.youtube.com/watch?v=..." class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <div class="flex items-center gap-2">
                            <input id="cam-featured" name="is_featured" type="checkbox" value="1" class="h-4 w-4 accent-[#D66A22]">
                            <label for="cam-featured" class="text-sm text-slate-700">Tampilkan di Dashboard</label>
                        </div>
                        <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                            Simpan Kamera CCTV
                        </button>
                    </form>
                </details>
            </div>
        @endif
    </div>
</div>
@endsection
