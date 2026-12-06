@extends('layouts.app', ['judul' => 'Dashboard'])
@section('remah', 'Beranda / Dashboard')
@section('isi')
{{-- KF18/B.9: muat ulang tiap 30 detik; URL yang sama dimuat ulang sehingga filter di query string tetap terbawa. --}}
<meta http-equiv="refresh" content="30">
@php
    $halamanList = [
        'dashboard' => 'Volume Layanan',
        'dashboard.kinerja' => 'Kinerja PIC & Divisi',
        'dashboard.status' => 'Pelacakan Status',
        'dashboard.tenggat' => 'Kepatuhan Tenggat',
    ];
    $saringan = request()->only(['dari', 'sampai', 'divisi', 'kategori', 'kanal', 'jenis']);
@endphp
<h1 class="judul text-[22px]">Dashboard Pemantauan Layanan</h1>
<p class="mt-1 inline-flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
    Ringkasan kinerja layanan konsumen dari data mart ·
    <span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>diperbarui {{ $diperbarui ? date('d-m-Y H:i:s', strtotime($diperbarui)) : 'belum pernah' }}
</p>

<div class="kartu mt-5 overflow-hidden">
    @include('partials.filter', ['cari' => false])
    <nav class="flex gap-7 overflow-x-auto overflow-y-hidden px-5" aria-label="Halaman dashboard">
        @foreach ($halamanList as $rute => $label)
            @php $on = request()->routeIs($rute); @endphp
            <a href="{{ route($rute, $saringan) }}" @if ($on) aria-current="page" @endif @class([
                '-mb-px border-b-2 py-3.5 text-[13px] whitespace-nowrap',
                'border-primer font-semibold text-primer' => $on,
                'border-transparent text-slate-600 hover:text-slate-900' => ! $on,
            ])>{{ $label }}</a>
        @endforeach
    </nav>
</div>

@yield('halaman')
@endsection
