@extends('layouts.app')

@section('title', '404 — Halaman Tidak Ditemukan')

@section('content')
<div class="max-w-lg mx-auto py-16 text-center space-y-4">
    <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-[#FFF4E9] text-[#9A4512] font-bold text-xl">404</div>
    <h1 class="text-2xl font-bold text-slate-900">Halaman Tidak Ditemukan</h1>
    <p class="text-sm text-slate-600">Data destinasi, analisis, atau rute yang Anda cari tidak tersedia atau telah dipindahkan.</p>
    <div class="pt-2">
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-block px-5 py-2.5 rounded-xl bg-[#D66A22] hover:bg-[#9A4512] text-white text-sm font-semibold">
            Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
