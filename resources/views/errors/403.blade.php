@extends('layouts.app')

@section('title', '403 — Akses Dibatasi')

@section('content')
<div class="max-w-lg mx-auto py-16 text-center space-y-4">
    <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-red-100 text-red-700 font-bold text-xl">403</div>
    <h1 class="text-2xl font-bold text-slate-900">Akses Tidak Diizinkan</h1>
    <p class="text-sm text-slate-600">
        {{ $exception->getMessage() ?: 'Peran akun Anda tidak memiliki izin untuk mengakses halaman atau tindakan ini.' }}
    </p>
    <div class="pt-2">
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-block px-5 py-2.5 rounded-xl bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
            Kembali ke Dashboard
        </a>
    </div>
</div>
@endsection
