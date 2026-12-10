@extends('layouts.app')

@section('title', 'WebGIS Interaktif')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Peta Tematik WebGIS GeoTour</h1>
            <p class="text-sm text-slate-600">Visualisasi fitur spasial GeoJSON, kesesuaian AHP, beban daya dukung, dan zona konservasi.</p>
        </div>
        <span id="webgis-feature-count" class="text-xs font-semibold px-3 py-1.5 rounded-full bg-slate-200 text-slate-800">
            Memuat layer...
        </span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs grid sm:grid-cols-3 gap-3">
        <div>
            <label for="webgis-destination-filter" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Destinasi</label>
            <select id="webgis-destination-filter" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                <option value="">Semua Destinasi</option>
                @foreach($destinations as $dest)
                    <option value="{{ $dest->id }}" @selected((string)$selectedDestinationId === (string)$dest->id)>
                        {{ $dest->name }} {{ $dest->is_simulation ? '[Simulasi]' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="webgis-layer-filter" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Filter Layer Fitur</label>
            <select id="webgis-layer-filter" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                <option value="all">Semua Tipe Fitur</option>
                <option value="boundary">Batas Zona (Boundary)</option>
                <option value="attraction_point">Titik Daya Tarik</option>
                <option value="access_road">Jalur Akses</option>
                <option value="facility">Fasilitas Wisata</option>
                <option value="conservation_zone">Zona Konservasi</option>
                <option value="buffer_zone">Zona Penyangga (Buffer)</option>
            </select>
        </div>
        <div>
            <label for="webgis-thematic-filter" class="block text-xs font-semibold text-slate-600 uppercase mb-1">Mode Peta Tematik</label>
            <select id="webgis-thematic-filter" class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                <option value="suitability">Kesesuaian Lahan (AHP Overlay)</option>
                <option value="capacity">Rasio Beban Daya Dukung</option>
                <option value="restriction">Status Pembatasan &amp; Konservasi</option>
            </select>
        </div>
    </div>

    <div class="grid lg:grid-cols-4 gap-5 items-start">
        <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <div
                id="webgis-map"
                data-lat="{{ $mapCenter['lat'] ?? -7.95 }}"
                data-lng="{{ $mapCenter['lng'] ?? 113.55 }}"
                data-zoom="{{ $mapCenter['zoom'] ?? 8 }}"
                data-geojson-url="{{ route('webgis.geojson') }}"
                data-destination-base-url="{{ url('/destinations') }}"
            ></div>
        </div>

        <aside class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-2">Legenda Tematik</h2>
                <ul class="space-y-1.5 text-xs text-slate-700">
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-[#16805B] inline-block"></span> Sangat Sesuai / Unrestricted</li>
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-[#D66A22] inline-block"></span> Sesuai Bersyarat (Moderate)</li>
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-[#D97706] inline-block"></span> Peringatan Beban (&ge; 85%) / Conditional</li>
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-[#DC2626] inline-block"></span> Konservasi / Terlarang (Prohibited)</li>
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-[#2563EB] inline-block"></span> Belum Dianalisis / Kapasitas Aman</li>
                </ul>
            </div>

            <div class="border-t border-slate-200 pt-3">
                <h2 class="text-sm font-bold text-slate-900 mb-2">Inspektor Fitur</h2>
                <div id="webgis-inspector" class="text-xs text-slate-500">
                    Klik salah satu titik, garis, atau poligon pada peta untuk melihat atribut spasial dan hasil analisisnya.
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
