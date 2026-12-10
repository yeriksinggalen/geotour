@extends('layouts.app')

@section('title', '500 — Gangguan Server')

@section('content')
<div class="max-w-lg mx-auto py-16 text-center space-y-4">
    <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-200 text-slate-800 font-bold text-xl">500</div>
    <h1 class="text-2xl font-bold text-slate-900">Terjadi Gangguan Internal</h1>
    <p class="text-sm text-slate-600">Sistem mengalami kendala saat memproses permintaan. Silakan muat ulang atau hubungi Administrator.</p>
    <div class="pt-2">
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-block px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
            Muat Ulang Halaman
        </a>
    </div>
</div>
@endsection
