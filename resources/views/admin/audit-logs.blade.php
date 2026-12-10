@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Audit Logs Sistem (D6)</h1>
            <p class="text-sm text-slate-600">Rekam jejak seluruh kejadian autentikasi, perubahan data spasial, analisis, rencana, keputusan, dan monitoring.</p>
        </div>

        <search>
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex items-center gap-2">
                <label for="action" class="sr-only">Filter aksi</label>
                <input id="action" name="action" type="search" value="{{ $actionFilter }}" placeholder="Filter aksi (mis. decision)..."
                       class="min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                <button type="submit" class="min-h-10 px-4 py-1.5 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-900">
                    Cari
                </button>
            </form>
        </search>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div tabindex="0" role="region" aria-label="Tabel audit log" class="table-wrapper">
            <table>
                <thead class="text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Waktu</th>
                        <th class="px-4 py-2.5">Pengguna</th>
                        <th class="px-4 py-2.5">Peran</th>
                        <th class="px-4 py-2.5">Aksi</th>
                        <th class="px-4 py-2.5">Entitas</th>
                        <th class="px-4 py-2.5">Metadata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-2.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->occurred_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $log->user?->name ?? 'Guest / System' }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $log->user?->role?->display_name ?? '-' }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-[#9A4512]">{{ $log->action }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ json_encode($log->metadata_json) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada log audit.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $logs->links() }}</div>
    </div>
</div>
@endsection
