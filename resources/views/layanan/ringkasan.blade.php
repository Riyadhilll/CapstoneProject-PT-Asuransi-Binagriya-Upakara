@extends('layouts.app', ['judul' => 'Ringkasan '.$layanan->nomor])
@section('remah', 'Daftar Layanan / Detail Layanan / Ringkasan')
@section('isi')
@php
    $tgl = fn ($d, $jam = true) => $d ? $d->format($jam ? 'd-m-Y, H:i' : 'd-m-Y') : '–';
@endphp
<div class="mx-auto max-w-3xl">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('layanan.show', $layanan) }}" class="btn-garis">&larr; Kembali ke detail</a>
        <button type="button" onclick="window.print()" class="btn-primer">Cetak</button>
    </div>

    <article class="kartu mt-4 p-6 print:mt-0 print:border-0 print:p-0 print:shadow-none">
        <header class="border-b border-slate-200 pb-4">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">PT Asuransi Binagriya Upakara</p>
            <h1 class="judul mt-1 text-[22px]">Ringkasan Layanan</h1>
            <p class="mt-1 text-sm text-slate-700">Nomor tiket <span class="font-bold text-slate-900">{{ $layanan->nomor }}</span></p>
        </header>

        @foreach ([
            'Identitas Layanan' => [
                'Nomor layanan' => $layanan->nomor,
                'Tanggal diterima' => $tgl($layanan->diterima_pada),
                'Kanal' => $layanan->kanal->nama,
                'Kategori' => $layanan->kategori->nama,
                'Jenis' => ucfirst($layanan->jenis),
                'Bentuk' => ucfirst($layanan->bentuk),
                'Petugas pencatat' => $layanan->pencatat->nama,
            ],
            'Informasi Nasabah' => [
                'Nama' => $layanan->konsumen->nama,
                'Email' => $layanan->konsumen->email ?? 'Tidak ada',
                'Telepon' => $layanan->konsumen->telepon,
            ],
        ] as $judul => $isi)
            <section class="mt-5 break-inside-avoid">
                <h2 class="text-sm font-semibold text-slate-900">{{ $judul }}</h2>
                <dl class="mt-2 grid grid-cols-[160px_1fr] gap-x-4 gap-y-1.5 text-xs">
                    @foreach ($isi as $k => $v)<dt class="text-slate-500">{{ $k }}</dt><dd class="text-slate-900">{{ $v }}</dd>@endforeach
                </dl>
            </section>
        @endforeach

        <section class="mt-5 break-inside-avoid">
            <h2 class="text-sm font-semibold text-slate-900">Pertanyaan atau Pengaduan</h2>
            <p class="mt-2 text-xs leading-relaxed whitespace-pre-line text-slate-800">{{ $layanan->uraian }}</p>
        </section>

        <section class="mt-5 break-inside-avoid">
            <h2 class="text-sm font-semibold text-slate-900">Penanganan</h2>
            @if ($layanan->selesai_saat_diterima)
                <p class="mt-2 text-xs text-slate-800">Diselesaikan langsung saat diterima</p>
            @else
                <dl class="mt-2 grid grid-cols-[160px_1fr] gap-x-4 gap-y-1.5 text-xs">
                    <dt class="text-slate-500">Divisi tujuan</dt><dd class="text-slate-900">{{ $layanan->divisiTujuan?->nama ?? '–' }}</dd>
                    <dt class="text-slate-500">PIC saat ini</dt><dd class="text-slate-900">{{ $layanan->pic?->nama ?? '–' }}</dd>
                    <dt class="text-slate-500">Status saat ini</dt><dd class="text-slate-900">{{ $layanan->status->nama }}</dd>
                    <dt class="text-slate-500">Tenggat</dt><dd class="text-slate-900">{{ $layanan->tenggat ? $tgl($layanan->tenggat, false) : 'Belum berjalan (dokumen belum lengkap)' }}</dd>
                    <dt class="text-slate-500">Perpanjangan</dt>
                    <dd class="text-slate-900">
                        @forelse ($layanan->perpanjangan as $p)
                            <p>+{{ $p->tambahan_hk }} hari kerja ({{ $tgl($p->pada, false) }}): {{ $p->alasan }}</p>
                        @empty
                            Tidak ada
                        @endforelse
                    </dd>
                </dl>
            @endif
        </section>

        <section class="mt-5">
            <h2 class="text-sm font-semibold text-slate-900">Riwayat Singkat</h2>
            <ol class="mt-2 space-y-1.5 text-xs">
                @foreach ($layanan->riwayat as $r)
                    <li class="grid grid-cols-[120px_1fr] gap-x-4 break-inside-avoid">
                        <span class="text-slate-500">{{ $tgl($r->pada) }}</span>
                        <span class="text-slate-900">{{ $r->ringkasan($namaStatus, $namaPengguna, $namaDivisi) }} · {{ $r->pengguna->nama }}@if ($r->catatan)<span class="block text-slate-600">{{ $r->catatan }}</span>@endif</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="mt-5 break-inside-avoid">
            <h2 class="text-sm font-semibold text-slate-900">Penyelesaian</h2>
            @if ($layanan->status_kode === 'SELESAI')
                <dl class="mt-2 grid grid-cols-[160px_1fr] gap-x-4 gap-y-1.5 text-xs">
                    <dt class="text-slate-500">Tanggal selesai</dt><dd class="text-slate-900">{{ $tgl($layanan->selesai_pada) }}</dd>
                    <dt class="text-slate-500">Hasil penyelesaian</dt><dd class="whitespace-pre-line text-slate-900">{{ $layanan->hasil }}</dd>
                    <dt class="text-slate-500">Metode penyampaian</dt><dd class="text-slate-900">{{ \App\Models\Layanan::METODE[$layanan->metode_penyampaian] ?? $layanan->metode_penyampaian }}</dd>
                </dl>
            @else
                <p class="mt-2 text-xs text-slate-800">Belum selesai</p>
            @endif
        </section>

        <p class="mt-6 border-t border-slate-200 pt-3 text-[10px] text-slate-500">Dicetak {{ now()->format('d-m-Y, H:i') }} oleh {{ auth()->user()->nama }}</p>
    </article>
</div>
@endsection
