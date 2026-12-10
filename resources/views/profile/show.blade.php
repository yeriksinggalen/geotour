@extends('layouts.app')

@section('title', 'Profil & Keamanan Akun')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Profil &amp; Keamanan Akun</h1>
        <p class="text-sm text-slate-600">Kelola informasi akun dan perbarui kata sandi Anda secara berkala.</p>
    </div>

    <div class="grid md:grid-cols-2 gap-6 items-start">
        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900">Informasi Akun</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="profile-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                    <input id="profile-name" name="name" type="text" autocomplete="name" required value="{{ old('name', $user->name) }}"
                           class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="profile-email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input id="profile-email" type="email" value="{{ $user->email }}" disabled
                           class="w-full min-h-10 rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-sm text-slate-600">
                </div>
                <div>
                    <span class="block text-sm font-medium text-slate-700 mb-1">Peran RBAC</span>
                    <span class="inline-block text-xs px-3 py-1 rounded-full bg-[#FFF4E9] text-[#9A4512] font-semibold">
                        {{ $user->role?->display_name }}
                    </span>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
                    Simpan Nama
                </button>
            </form>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900">Ubah Kata Sandi</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi Saat Ini *</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
                           class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi Baru *</label>
                    <input id="new_password" name="password" type="password" autocomplete="new-password" minlength="8" aria-describedby="pwd-hint" required
                           class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <p id="pwd-hint" class="text-xs text-slate-500 mt-1">Minimal 8 karakter, kombinasi huruf dan angka.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi Baru *</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required
                           class="w-full min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <button type="submit" class="w-full min-h-10 rounded-lg bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
                    Perbarui Kata Sandi
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
