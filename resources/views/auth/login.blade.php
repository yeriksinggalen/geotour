@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="max-w-5xl mx-auto py-6">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden grid md:grid-cols-12">
        <div class="md:col-span-6 relative min-h-[280px] md:min-h-[540px] bg-slate-900">
            <picture>
                <source type="image/webp" srcset="{{ asset('images/geotour-hero-640w.webp') }} 640w, {{ asset('images/geotour-hero.webp') }} 1280w" sizes="(max-width: 768px) 100vw, 520px">
                <img
                    src="{{ asset('images/geotour-hero.jpg') }}"
                    srcset="{{ asset('images/geotour-hero-640w.jpg') }} 640w, {{ asset('images/geotour-hero.jpg') }} 1280w"
                    sizes="(max-width: 768px) 100vw, 520px"
                    alt="Panorama pegunungan vulkanik Indonesia saat matahari terbit"
                    width="1280"
                    height="960"
                    fetchpriority="high"
                    decoding="async"
                    class="absolute inset-0 w-full h-full object-cover"
                >
            </picture>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/45 to-slate-900/20"></div>
            <div class="relative h-full p-6 sm:p-8 flex flex-col justify-between text-white">
                <div class="inline-flex items-center gap-2.5">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#D66A22] text-white font-bold shadow" aria-hidden="true">GT</span>
                    <span class="font-bold text-xl tracking-tight">GeoTour</span>
                </div>

                <div class="space-y-3">
                    <h1 class="text-2xl sm:text-3xl font-bold leading-tight">
                        Perencanaan Pariwisata Berbasis Spasial &amp; Daya Dukung
                    </h1>
                    <div class="flex flex-wrap gap-2 text-xs font-medium">
                        <span class="px-2.5 py-1 rounded-full bg-white/15 backdrop-blur-xs border border-white/20">WebGIS Tematik</span>
                        <span class="px-2.5 py-1 rounded-full bg-white/15 backdrop-blur-xs border border-white/20">AHP Weighted Overlay</span>
                        <span class="px-2.5 py-1 rounded-full bg-white/15 backdrop-blur-xs border border-white/20">Conservation Guardrail</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="md:col-span-6 p-6 sm:p-8 flex flex-col justify-between space-y-6">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Masuk ke Akun Anda</h2>
                <p class="text-sm text-slate-500 mt-0.5">Akses terpisah untuk 4 peran operasional sistem.</p>

                <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                            Email <span aria-hidden="true" class="text-red-600">*</span>
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            spellcheck="false"
                            enterkeyhint="next"
                            required
                            autofocus
                            class="w-full min-h-11 rounded-xl border border-slate-300 px-3.5 py-2 text-base text-slate-900 bg-white"
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="password" class="block text-sm font-medium text-slate-700">
                                Kata Sandi <span aria-hidden="true" class="text-red-600">*</span>
                            </label>
                            <button
                                type="button"
                                data-toggle-password="password"
                                aria-pressed="false"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="text-xs font-medium text-[#9A4512] hover:underline px-1.5 py-0.5 rounded"
                            >
                                Tampilkan
                            </button>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            enterkeyhint="done"
                            required
                            class="w-full min-h-11 rounded-xl border border-slate-300 px-3.5 py-2 text-base text-slate-900 bg-white"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 accent-[#D66A22] rounded">
                        <label for="remember" class="text-sm text-slate-700">Ingat sesi saya</label>
                    </div>

                    <button type="submit" class="w-full min-h-11 rounded-xl bg-[#D66A22] hover:bg-[#9A4512] text-white font-semibold text-base transition">
                        Masuk ke Sistem
                    </button>
                </form>
            </div>

            @if(app()->environment(['local', 'testing']))
                <div class="border-t border-slate-200 pt-4">
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Akses Cepat Demo (password: password)</div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" data-demo-email="admin@geotour.test" data-demo-password="password"
                                class="text-left px-3 py-2 rounded-xl border border-slate-200 hover:border-[#D66A22] hover:bg-[#FFF4E9]/50 transition">
                            <div class="font-semibold text-xs text-slate-900">Administrator</div>
                            <div class="text-[11px] text-slate-500 truncate">admin@geotour.test</div>
                        </button>
                        <button type="button" data-demo-email="analyst@geotour.test" data-demo-password="password"
                                class="text-left px-3 py-2 rounded-xl border border-slate-200 hover:border-[#D66A22] hover:bg-[#FFF4E9]/50 transition">
                            <div class="font-semibold text-xs text-slate-900">Spatial Analyst</div>
                            <div class="text-[11px] text-slate-500 truncate">analyst@geotour.test</div>
                        </button>
                        <button type="button" data-demo-email="manager@geotour.test" data-demo-password="password"
                                class="text-left px-3 py-2 rounded-xl border border-slate-200 hover:border-[#D66A22] hover:bg-[#FFF4E9]/50 transition">
                            <div class="font-semibold text-xs text-slate-900">Destination Manager</div>
                            <div class="text-[11px] text-slate-500 truncate">manager@geotour.test</div>
                        </button>
                        <button type="button" data-demo-email="maker@geotour.test" data-demo-password="password"
                                class="text-left px-3 py-2 rounded-xl border border-slate-200 hover:border-[#D66A22] hover:bg-[#FFF4E9]/50 transition">
                            <div class="font-semibold text-xs text-slate-900">Decision Maker</div>
                            <div class="text-[11px] text-slate-500 truncate">maker@geotour.test</div>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
