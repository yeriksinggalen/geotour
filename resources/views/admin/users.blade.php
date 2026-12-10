@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Peran')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Manajemen Pengguna &amp; Peran (D1)</h1>
        <p class="text-sm text-slate-600">Kelola akun dan penetapan empat peran RBAC GeoTour.</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div tabindex="0" role="region" aria-label="Daftar pengguna sistem" class="table-wrapper">
                <table>
                    <thead class="text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Nama</th>
                            <th class="px-4 py-2.5">Email</th>
                            <th class="px-4 py-2.5">Peran &amp; Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach($users as $u)
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold text-slate-900">{{ $u->name }}</th>
                                <td class="px-4 py-2.5 text-slate-600">{{ $u->email }}</td>
                                <td class="px-4 py-2.5">
                                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role_id" aria-label="Peran untuk {{ $u->name }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->id }}" @selected($u->role_id === $role->id)>{{ $role->display_name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="is_active" aria-label="Status aktif untuk {{ $u->name }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white">
                                            <option value="1" @selected($u->is_active)>Aktif</option>
                                            <option value="0" @selected(!$u->is_active)>Nonaktif</option>
                                        </select>
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-800 text-white text-xs font-medium hover:bg-slate-900">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div>{{ $users->links() }}</div>
        </div>

        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Pengguna Baru</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="u-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                    <input id="u-name" name="name" type="text" autocomplete="name" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="u-email" class="block text-sm font-medium text-slate-700 mb-1">Email *</label>
                    <input id="u-email" name="email" type="email" autocomplete="email" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="u-role" class="block text-sm font-medium text-slate-700 mb-1">Peran *</label>
                    <select id="u-role" name="role_id" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="u-pass" class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi (min. 8 karakter) *</label>
                    <input id="u-pass" name="password" type="password" autocomplete="new-password" minlength="8" required class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                    Buat Pengguna
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
