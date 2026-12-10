@extends('layouts.app')

@section('title', 'Konfigurasi Sistem')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Konfigurasi Sistem GeoTour (D1)</h1>
        <p class="text-sm text-slate-600">Parameter bawaan daya dukung ruang, buffer konservasi, dan pusat peta WebGIS.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-5">
        @csrf
        <fieldset class="space-y-3">
            <legend class="text-base font-bold text-slate-900">Parameter Bawaan Daya Dukung &amp; Konservasi</legend>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="area_per_visitor_sqm" class="block text-sm font-medium text-slate-700 mb-1">Kebutuhan Ruang per Pengunjung (m&sup2;)</label>
                    <input id="area_per_visitor_sqm" name="area_per_visitor_sqm" type="number" step="0.5" min="1" value="{{ $capacityDefaults['area_per_visitor_sqm'] ?? 25 }}" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="rotation_factor" class="block text-sm font-medium text-slate-700 mb-1">Faktor Rotasi Harian</label>
                    <input id="rotation_factor" name="rotation_factor" type="number" step="0.1" min="0.5" value="{{ $capacityDefaults['rotation_factor'] ?? 2.0 }}" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="conservation_buffer_km" class="block text-sm font-medium text-slate-700 mb-1">Radius Buffer Konservasi (km)</label>
                    <input id="conservation_buffer_km" name="conservation_buffer_km" type="number" step="0.05" min="0.05" value="{{ $capacityDefaults['conservation_buffer_km'] ?? 0.5 }}" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="warning_ratio" class="block text-sm font-medium text-slate-700 mb-1">Rasio Peringatan Ambang Batas</label>
                    <input id="warning_ratio" name="warning_ratio" type="number" step="0.05" min="0.5" max="1" value="{{ $capacityDefaults['warning_ratio'] ?? 0.85 }}" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-3 border-t border-slate-200 pt-4">
            <legend class="text-base font-bold text-slate-900">Pusat Awal Peta WebGIS</legend>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label for="map_lat" class="block text-sm font-medium text-slate-700 mb-1">Latitude</label>
                    <input id="map_lat" name="map_lat" type="number" step="0.0001" value="{{ $mapCenter['lat'] ?? -7.95 }}" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="map_lng" class="block text-sm font-medium text-slate-700 mb-1">Longitude</label>
                    <input id="map_lng" name="map_lng" type="number" step="0.0001" value="{{ $mapCenter['lng'] ?? 113.55 }}" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="map_zoom" class="block text-sm font-medium text-slate-700 mb-1">Zoom Level</label>
                    <input id="map_zoom" name="map_zoom" type="number" min="2" max="18" value="{{ $mapCenter['zoom'] ?? 9 }}" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
            </div>
        </fieldset>

        <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
            Simpan Konfigurasi
        </button>
    </form>
</div>
@endsection
