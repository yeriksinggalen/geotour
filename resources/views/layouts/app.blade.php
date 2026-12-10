<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GeoTour') — Spatial Tourism &amp; Decision Support System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    @auth
        @php
            $user = auth()->user();
            $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
            $pendingCount = $navNotifications['pendingPlansCount'] ?? 0;
            $exceededCount = $navNotifications['exceededAlertsCount'] ?? 0;
        @endphp
        <div class="min-h-screen flex">
            <aside id="app-sidebar" class="app-sidebar bg-white border-r border-slate-200 flex flex-col justify-between overflow-y-auto">
                <div>
                    <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-slate-900 font-bold tracking-tight">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-[#D66A22] text-white font-bold shadow-xs" aria-hidden="true">GT</span>
                            <span>
                                <span class="block text-base leading-none">GeoTour</span>
                                <span class="block text-[11px] font-normal text-slate-500 mt-0.5">Spatial Tourism &amp; DSS</span>
                            </span>
                        </a>
                        <button
                            type="button"
                            popovertarget="app-sidebar"
                            popovertargetaction="hide"
                            aria-label="Tutup menu navigasi"
                            class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <nav aria-label="Primary" class="p-3.5 space-y-5">
                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Operasional</div>
                            <ul class="space-y-1">
                                <li>
                                    <a href="{{ route('dashboard') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
                                        <span>Dashboard</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('destinations.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('destinations.*')) aria-current="page" @endif>
                                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z"/><circle cx="12" cy="11" r="2.2"/></svg>
                                        <span>Destinasi</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('webgis.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('webgis.*')) aria-current="page" @endif>
                                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 0 1 3 16.382V5.618a1 1 0 0 1 1.447-.894L9 7m0 13 6-3m-6 3V7m6 10 4.553 2.276A1 1 0 0 0 21 18.382V7.618a1 1 0 0 0-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                                        <span>WebGIS Interaktif</span>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <div class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Analisis &amp; DSS</div>
                            <ul class="space-y-1">
                                <li>
                                    <a href="{{ route('analysis.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('analysis.*')) aria-current="page" @endif>
                                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6"/></svg>
                                        <span>Analisis &amp; AHP</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('plans.index') }}" class="sidebar-link flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('plans.*')) aria-current="page" @endif>
                                        <span class="flex items-center gap-3">
                                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                            <span>Rencana &amp; DSS</span>
                                        </span>
                                        @if($pendingCount > 0)
                                            <span class="text-[11px] font-semibold px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900">{{ $pendingCount }}</span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('monitoring.index') }}" class="sidebar-link flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('monitoring.*')) aria-current="page" @endif>
                                        <span class="flex items-center gap-3">
                                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h4l3-7 4 14 3-7h4"/></svg>
                                            <span>Monitoring</span>
                                        </span>
                                        @if($exceededCount > 0)
                                            <span class="text-[11px] font-semibold px-1.5 py-0.5 rounded-full bg-red-100 text-red-800">{{ $exceededCount }}</span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('reports.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Zm7 0v5h5M9 13h6M9 17h4"/></svg>
                                        <span>Laporan &amp; Ekspor</span>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        @if($user->isAdmin())
                            <div>
                                <div class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Administrasi</div>
                                <ul class="space-y-1">
                                    <li>
                                        <a href="{{ route('admin.users.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
                                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-2a4 4 0 0 0-8 0v2m8-10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm6 10v-1.5a3 3 0 0 0-2.5-2.96M18 4.13a4 4 0 0 1 0 7.75"/></svg>
                                            <span>Pengguna &amp; Peran</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('admin.settings.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-2.1a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V19a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H5a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3h.1a1.6 1.6 0 0 0 1-1.5V5a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8v.1a1.6 1.6 0 0 0 1.5 1H19a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1Z"/></svg>
                                            <span>Pengaturan</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('admin.audit-logs.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-slate-700 hover:bg-slate-100 transition" @if(request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif>
                                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 7v5c0 5 3.4 9.4 8 10.5 4.6-1.1 8-5.5 8-10.5V7l-8-4Z"/></svg>
                                            <span>Audit Log</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        @endif
                    </nav>
                </div>

                <div class="p-3.5 border-t border-slate-200 bg-slate-50/70 space-y-2.5">
                    <a href="{{ route('profile.show') }}" class="sidebar-link flex items-center gap-3 p-2 rounded-xl hover:bg-white transition" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                        <span class="h-9 w-9 rounded-full bg-[#26364A] text-white text-xs font-bold inline-flex items-center justify-center shrink-0">
                            {{ $initials ?: 'GT' }}
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold text-slate-900 truncate">{{ $user->name }}</span>
                            <span class="block text-[11px] text-slate-500 truncate">{{ $user->role?->display_name }}</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full py-2 px-3 rounded-xl text-xs font-semibold border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 transition">
                            Keluar dari Sesi
                        </button>
                    </form>
                </div>
            </aside>

            <div class="flex-1 min-w-0 flex flex-col">
                <header class="h-16 bg-white/95 backdrop-blur-md border-b border-slate-200 sticky top-0 z-20 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            id="sidebar-open-btn"
                            type="button"
                            popovertarget="app-sidebar"
                            popovertargetaction="show"
                            aria-controls="app-sidebar"
                            aria-expanded="false"
                            aria-label="Buka menu navigasi"
                            class="lg:hidden inline-flex items-center justify-center h-9 w-9 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 truncate">@yield('title', 'GeoTour')</div>
                            <div class="text-[11px] text-slate-500 hidden sm:block">GeoTour Spatial Information &amp; Decision Support System</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-[#FFF4E9] text-[#9A4512] border border-[#D66A22]/25">
                            {{ $user->role?->display_name }}
                        </span>

                        @if(isset($navNotifications))
                            <div>
                                <button
                                    id="notif-bell-btn"
                                    type="button"
                                    popovertarget="notifications-popover"
                                    popovertargetaction="toggle"
                                    aria-label="Notifikasi sistem ({{ $navNotifications['count'] }})"
                                    class="relative inline-flex items-center justify-center h-9 w-9 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 transition"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0"/></svg>
                                    @if($navNotifications['count'] > 0)
                                        <span class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-[#D66A22] text-white text-[10px] font-bold flex items-center justify-center">
                                            {{ $navNotifications['count'] > 99 ? '99+' : $navNotifications['count'] }}
                                        </span>
                                    @endif
                                </button>
                                <div id="notifications-popover" popover="auto" class="rounded-2xl border border-slate-200 bg-white shadow-xl text-sm">
                                    <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between gap-2 sticky top-0 bg-white">
                                        <div>
                                            <div class="font-bold text-slate-900">Notifikasi {{ $user->role?->display_name }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                @if($navNotifications['count'] > 0)
                                                    {{ $navNotifications['count'] }} belum dibaca
                                                @else
                                                    Semua notifikasi sudah dibaca
                                                @endif
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            @if(!empty($navNotifications['unreadKeys']))
                                                <form method="POST" action="{{ route('notifications.read') }}">
                                                    @csrf
                                                    @foreach($navNotifications['unreadKeys'] as $uKey)
                                                        <input type="hidden" name="notification_keys[]" value="{{ $uKey }}">
                                                    @endforeach
                                                    <button type="submit" class="px-2 py-1 rounded-lg border border-slate-200 text-[11px] font-semibold text-[#9A4512] hover:bg-[#FFF4E9] transition">
                                                        Tandai dibaca
                                                    </button>
                                                </form>
                                            @endif
                                            <button type="button" popovertarget="notifications-popover" popovertargetaction="hide" aria-label="Tutup notifikasi" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="p-3.5 space-y-4">
                                        @forelse($navNotifications['sections'] as $section)
                                            @php
                                                $toneClasses = match($section['tone']) {
                                                    'red' => ['badge' => 'bg-red-100 text-red-800', 'card' => 'border-red-200/80 bg-red-50/50 hover:bg-red-50', 'title' => 'text-red-800'],
                                                    'blue' => ['badge' => 'bg-blue-100 text-blue-800', 'card' => 'border-blue-200/80 bg-blue-50/50 hover:bg-blue-50', 'title' => 'text-blue-800'],
                                                    default => ['badge' => 'bg-amber-100 text-amber-900', 'card' => 'border-amber-200/80 bg-amber-50/50 hover:bg-amber-50', 'title' => 'text-amber-900'],
                                                };
                                            @endphp
                                            <div class="space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-[11px] font-bold uppercase tracking-wide {{ $toneClasses['title'] }}">{{ $section['title'] }}</span>
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $toneClasses['badge'] }}">{{ $section['count'] }}</span>
                                                </div>
                                                <div class="space-y-1.5">
                                                    @foreach($section['items'] as $item)
                                                        <a
                                                            href="{{ $item['url'] }}"
                                                            @if(!empty($item['key']) && empty($item['is_read']))
                                                                data-notif-key="{{ $item['key'] }}"
                                                                data-notif-url="{{ route('notifications.read') }}"
                                                            @endif
                                                            class="block rounded-xl border px-3 py-2 text-xs transition {{ !empty($item['is_read']) ? 'border-slate-200 bg-slate-50/60 opacity-70 hover:opacity-100' : $toneClasses['card'] }}"
                                                        >
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span class="font-semibold text-slate-900 truncate">{{ $item['title'] }}</span>
                                                                @if(empty($item['is_read']))
                                                                    <span class="h-2 w-2 rounded-full bg-[#D66A22] shrink-0" title="Belum dibaca"></span>
                                                                @endif
                                                            </div>
                                                            <div class="text-slate-600 truncate mt-0.5">{{ $item['subtitle'] }}</div>
                                                            @if(!empty($item['meta']))
                                                                <div class="text-[10px] text-slate-500 mt-0.5">{{ $item['meta'] }}</div>
                                                            @endif
                                                        </a>
                                                    @endforeach
                                                </div>
                                                <a href="{{ $section['footer_url'] }}" class="inline-block text-[11px] font-semibold text-[#9A4512] hover:underline">
                                                    {{ $section['footer_label'] }} &rarr;
                                                </a>
                                            </div>
                                        @empty
                                            <div class="py-6 text-center space-y-1">
                                                <div class="text-sm font-semibold text-slate-700">Semua Kondisi Terkendali</div>
                                                <p class="text-xs text-slate-500">Tidak ada tugas atau peringatan baru untuk peran Anda.</p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endif

                        <a href="{{ route('webgis.index') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-semibold transition">
                            Peta WebGIS
                        </a>
                    </div>
                </header>

                <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
                    @if(session('status'))
                        <div role="status" aria-live="polite" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                            <p class="font-semibold mb-1">Terjadi kesalahan validasi:</p>
                            <ul class="list-disc pl-5 space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>

                <footer class="border-t border-slate-200 bg-white py-3.5 px-4 sm:px-6 lg:px-8 text-xs text-slate-500">
                    <div class="max-w-[1440px] mx-auto flex flex-wrap items-center justify-between gap-2">
                        <span>GeoTour — Spatial Tourism Information &amp; Decision Support System</span>
                        <span>4-Role RBAC &bull; AHP Weighted Overlay &bull; Conservation Guardrail &bull; Audit Trail</span>
                    </div>
                </footer>
            </div>
        </div>
    @else
        <div class="min-h-screen flex flex-col">
            <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex items-center justify-center">
                <div class="w-full">
                    @if(session('status'))
                        <div role="status" aria-live="polite" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                            <p class="font-semibold mb-1">Terjadi kesalahan validasi:</p>
                            <ul class="list-disc pl-5 space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
            <footer class="border-t border-slate-200 bg-white py-3.5 px-4 text-xs text-slate-500 text-center">
                GeoTour — Spatial Tourism Information &amp; Decision Support System
            </footer>
        </div>
    @endauth

    <dialog id="geotour-confirm-dialog" aria-labelledby="confirm-dialog-title" class="m-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl max-w-md w-[92vw]">
        <h1 id="confirm-dialog-title" class="text-lg font-bold text-slate-900 mb-2">Konfirmasi Aksi</h1>
        <p id="confirm-dialog-body" class="text-sm text-slate-600 mb-5">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
        <form method="dialog" class="flex justify-end gap-2.5">
            <button value="cancel" autofocus class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-100">
                Batal
            </button>
            <button value="confirm" class="px-4 py-2 rounded-lg bg-[#D66A22] text-white text-sm font-semibold hover:bg-[#9A4512]">
                Ya, Lanjutkan
            </button>
        </form>
    </dialog>
</body>
</html>
