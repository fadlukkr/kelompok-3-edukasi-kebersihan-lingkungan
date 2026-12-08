@extends('layouts.app')
@section('title', 'Terlalu Banyak Percobaan')

@section('content')
<section class="flex-1 flex items-center justify-center p-4 bg-gradient-to-br from-forest-50 via-slate-50 to-emerald-50">
  <div class="w-full max-w-md bg-white/80 backdrop-blur-md rounded-2xl shadow-xl border border-slate-100 p-8 text-center">
    <div class="w-14 h-14 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
      <i data-lucide="shield-alert" class="w-8 h-8"></i>
    </div>
    <p class="text-xs font-bold uppercase tracking-wider text-amber-600 mb-1">429 Too Many Requests</p>
    <h1 class="text-xl font-bold text-slate-800 mb-2">Terlalu Banyak Percobaan</h1>
    <p class="text-sm text-slate-600 leading-relaxed mb-6">
      Anda telah melampaui batas percobaan yang diizinkan. Silakan tunggu sekitar 1 menit sebelum mencoba masuk kembali.
    </p>
    <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 w-full py-3 bg-forest-600 hover:bg-forest-700 text-white font-semibold rounded-xl shadow-lg shadow-forest-100 transition-all">
      <i data-lucide="arrow-left" class="w-4 h-4"></i>
      <span>Kembali ke Halaman Login</span>
    </a>
  </div>
</section>
@endsection
