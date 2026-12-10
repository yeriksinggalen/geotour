@extends('layouts.app')

@section('title', 'Inventaris Destinasi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Destinasi &amp; Data Spasial (D2)</h1>
            <p class="text-sm text-slate-600">Galeri destinasi wisata, lapisan GeoJSON, dan observasi kunjungan.</p>
        </div>
        <search>
            <form method="GET" action="{{ route('destinations.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari destinasi</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari kode atau nama..."
                       class="min-h-10 rounded-xl border border-slate-300 px-3 py-1.5 text-sm bg-white">
                <label for="type" class="sr-only">Filter tipe</label>
                <select id="type" name="type" class="min-h-10 rounded-xl border border-slate-300 px-3 py-1.5 text-sm bg-white">
                    <option value="">Semua tipe</option>
                    @foreach(['natural', 'ecotourism', 'marine', 'cultural', 'agrotourism', 'heritage'] as $opt)
                        <option value="{{ $opt }}" @selected($type === $opt)>{{ ucfirst($opt) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="min-h-10 px-4 py-1.5 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900">
                    Filter
                </button>
            </form>
        </search>
    </div>

    @php($canEditData = auth()->user()->hasRole(['administrator', 'spatial_analyst', 'destination_manager']))
    <div class="{{ $canEditData ? 'grid lg:grid-cols-12 gap-6 items-start' : 'space-y-5' }}">
        <div class="{{ $canEditData ? 'lg:col-span-8 space-y-5' : 'space-y-5' }}">
            <div class="grid sm:grid-cols-2 {{ $canEditData ? '' : 'lg:grid-cols-3' }} gap-5">
                @forelse($destinations as $idx => $dest)
                    <article class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col">
                        <div class="relative h-44 bg-slate-200 overflow-hidden">
                            <x-destination-picture
                                :destination="$dest"
                                :priority="$idx === 0"
                                sizes="(max-width: 768px) 100vw, 420px"
                                class="w-full h-full object-cover"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent"></div>
                            <div class="absolute top-3 left-3 flex gap-1.5">
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white/90 text-slate-900">{{ ucfirst($dest->type) }}</span>
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $dest->status === 'active' ? 'bg-emerald-500 text-white' : 'bg-slate-700 text-white' }}">{{ $dest->status }}</span>
                            </div>
                            @if($dest->is_simulation)
                                <span class="absolute top-3 right-3 text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-400 text-amber-950">SIMULASI</span>
                            @endif
                            <div class="absolute bottom-3 left-3 right-3 text-white">
                                <div class="text-[11px] font-mono opacity-85">{{ $dest->code }}</div>
                                <h2 class="font-bold text-base leading-snug">{{ $dest->name }}</h2>
                            </div>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div class="grid grid-cols-3 gap-2 text-center bg-slate-50 rounded-xl p-2 text-xs">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $dest->spatial_features_count }}</div>
                                    <div class="text-slate-500">Fitur</div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $dest->analysis_runs_count }}</div>
                                    <div class="text-slate-500">Analisis</div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $dest->spatial_plans_count }}</div>
                                    <div class="text-slate-500">Rencana</div>
                                </div>
                            </div>

                            <div class="flex gap-2">
                                <a href="{{ route('destinations.show', $dest) }}" class="flex-1 text-center py-2 rounded-xl bg-[#D66A22] hover:bg-[#9A4512] text-white text-xs font-semibold transition">
                                    Kelola Destinasi
                                </a>
                                <a href="{{ route('webgis.index', ['destination_id' => $dest->id]) }}" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    WebGIS
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="sm:col-span-2 bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500">
                        Belum ada destinasi ditemukan.
                    </div>
                @endforelse
            </div>
            <div>{{ $destinations->links() }}</div>
        </div>

        @if($canEditData)
            <section class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs lg:sticky lg:top-22">
                <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Destinasi Baru</h2>
                <form method="POST" action="{{ route('destinations.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label for="dest-code" class="block text-sm font-medium text-slate-700 mb-1">Kode Unik *</label>
                        <input id="dest-code" name="code" type="text" required value="{{ old('code') }}" placeholder="GT-NEW-04"
                               class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="dest-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Destinasi *</label>
                        <input id="dest-name" name="name" type="text" required value="{{ old('name') }}"
                               class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="dest-type" class="block text-sm font-medium text-slate-700 mb-1">Tipe *</label>
                            <select id="dest-type" name="type" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                @foreach(['natural', 'ecotourism', 'marine', 'cultural', 'agrotourism', 'heritage'] as $opt)
                                    <option value="{{ $opt }}">{{ ucfirst($opt) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="dest-status" class="block text-sm font-medium text-slate-700 mb-1">Status *</label>
                            <select id="dest-status" name="status" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                <option value="active">Active</option>
                                <option value="draft">Draft</option>
                                <option value="restricted">Restricted</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="dest-source" class="block text-sm font-medium text-slate-700 mb-1">Sumber Data *</label>
                        <select id="dest-source" name="source" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            <option value="field_survey">Survei Lapangan</option>
                            <option value="government_gis">GIS Pemerintah</option>
                            <option value="satellite">Citra Satelit</option>
                            <option value="simulation">Simulasi</option>
                        </select>
                    </div>
                    <div>
                        <label for="dest-cover" class="block text-sm font-medium text-slate-700 mb-1">Foto Sampul (JPG/PNG/WebP)</label>
                        <input id="dest-cover" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-800 file:font-semibold hover:file:bg-slate-200">
                    </div>
                    <div>
                        <label for="dest-desc" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                        <textarea id="dest-desc" name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">{{ old('description') }}</textarea>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="is_simulation" name="is_simulation" type="checkbox" value="1" class="h-4 w-4 accent-[#D66A22]">
                        <label for="is_simulation" class="text-sm text-slate-700">Tandai sebagai data simulasi</label>
                    </div>
                    <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                        Simpan Destinasi
                    </button>
                </form>
            </section>
        @endif
    </div>
</div>
@endsection
