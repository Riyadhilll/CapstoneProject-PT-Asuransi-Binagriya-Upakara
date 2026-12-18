@extends('layouts.app', ['judul' => 'Notifikasi'])
@section('remah', 'Notifikasi')
@section('isi')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="judul text-[22px]">Notifikasi</h1>
        <p class="mt-1 text-xs text-slate-500">{{ auth()->user()->peran === \App\Enums\Peran::Pic ? 'Layanan yang baru ditugaskan atau dialihkan kepada Anda.' : 'Perubahan status, perpanjangan tenggat, dan pengalihan PIC pada layanan yang Anda catat.' }}</p>
    </div>
    @if ($belumDibaca > 0)
        <form method="post" action="{{ route('notifikasi.baca-semua') }}">
            @csrf
            <button class="btn-primer">Tandai semua dibaca ({{ $belumDibaca }})</button>
        </form>
    @endif
</div>

<div class="mt-5 flex gap-2 border-b border-slate-200 pb-3 text-xs font-semibold">
    <a href="{{ route('notifikasi.index', ['filter' => 'semua']) }}" @class(['rounded-lg px-3 py-1.5', 'bg-navy text-white' => $filter === 'semua', 'text-slate-600 hover:bg-slate-100' => $filter !== 'semua'])>Semua</a>
    <a href="{{ route('notifikasi.index', ['filter' => 'belum']) }}" @class(['rounded-lg px-3 py-1.5', 'bg-navy text-white' => $filter === 'belum', 'text-slate-600 hover:bg-slate-100' => $filter !== 'belum'])>Belum Dibaca ({{ $belumDibaca }})</a>
</div>

<section class="kartu mt-4 divide-y divide-slate-100 overflow-hidden">
    @forelse ($notifikasi as $n)
        @php $sudah = $n->dibacaOleh->isNotEmpty(); @endphp
        <a href="{{ route('notifikasi.baca', $n) }}" @class(['flex flex-wrap items-start justify-between gap-3 px-5 py-4 transition hover:bg-slate-50', 'bg-primer-muda/25' => ! $sudah])>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    @unless ($sudah)<span class="size-2 rounded-full bg-primer" aria-label="Belum dibaca"></span>@endunless
                    <p class="text-sm font-semibold text-slate-900">{{ $n->layanan?->konsumen?->nama ?? 'Nasabah' }}</p>
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{{ $n->layanan?->nomor }}</span>
                    <span class="text-[11px] text-slate-500">{{ ucfirst($n->layanan?->jenis ?? '') }}</span>
                </div>
                <p class="mt-1 text-xs font-medium text-slate-800">{{ $n->kalimatNotifikasi(auth()->user(), $namaStatus, $namaPengguna, $namaDivisi) }}</p>
                @if ($n->catatan)
                    <p class="mt-1 text-xs text-slate-600">Catatan: {{ $n->catatan }}</p>
                @endif
            </div>
            <div class="text-right text-[11px] text-slate-500">
                <p class="font-medium text-slate-700">{{ $n->pengguna?->nama ?? 'Sistem' }}</p>
                <p>{{ $n->pada->format('d-m-Y H:i') }}</p>
            </div>
        </a>
    @empty
        <p class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada notifikasi untuk ditampilkan.</p>
    @endforelse
</section>

<div class="mt-4">{{ $notifikasi->links() }}</div>
@endsection
