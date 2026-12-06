@extends('dashboard.kerangka')
@section('halaman')
@php
    $langsung = \App\Support\Persen::angka($ringkas->jml_langsung, $ringkas->masuk);
    $totalJenis = max(1, $perJenis->sum());
@endphp
<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="kartu p-4">
        <p class="text-xs font-semibold text-slate-900">Layanan diterima</p>
        <p class="mt-3 text-[28px] leading-none font-bold text-slate-900">{{ (int) $ringkas->masuk }}<span class="ml-2 text-xs font-normal text-slate-500">layanan</span></p>
        <p class="mt-3 text-[11px] text-slate-500">{{ $langsung === null ? 'Belum ada layanan pada periode ini' : $langsung.'% selesai saat diterima' }}</p>
    </div>
</div>

<section class="kartu mt-4 p-5">
    <h2 class="judul text-[15px]">Berapa layanan masuk tiap minggu?</h2>
    <p class="mt-0.5 mb-4 text-[11px] text-slate-500">Jumlah layanan per minggu diterima (minggu dimulai Senin), periode terpilih</p>
    <x-grafik-minggu :minggu="$minggu" judul="Layanan masuk per minggu" :seri="[['label' => 'Layanan masuk', 'warna' => 'bg-primer', 'nilai' => $trenMasuk, 'teks' => null]]" />
</section>

<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <section class="kartu p-5">
        <h2 class="judul text-[15px]">Kategori apa yang paling banyak?</h2>
        <p class="mt-0.5 text-[11px] text-slate-500">Jumlah layanan per kategori, periode terpilih</p>
        <ul class="mt-5 space-y-4 text-xs">
            @forelse ($perKategori as $k)
                <li class="grid grid-cols-[120px_1fr_32px] items-center gap-3"><span class="text-slate-700">{{ $k->nama }}</span><x-batang :nilai="$k->n" :maks="$perKategori->max('n')" /><span class="text-right font-semibold text-slate-900">{{ $k->n }}</span></li>
            @empty
                <li class="text-slate-500">Belum ada data.</li>
            @endforelse
        </ul>
    </section>

    <section class="kartu p-5">
        <h2 class="judul text-[15px]">Lewat kanal apa layanan masuk?</h2>
        <p class="mt-0.5 text-[11px] text-slate-500">Jumlah layanan per kanal, periode terpilih</p>
        <ul class="mt-5 space-y-4 text-xs">
            @forelse ($perKanal as $k)
                <li class="grid grid-cols-[120px_1fr_32px] items-center gap-3"><span class="text-slate-700">{{ $k->nama }}</span><x-batang :nilai="$k->n" :maks="$perKanal->max('n')" /><span class="text-right font-semibold text-slate-900">{{ $k->n }}</span></li>
            @empty
                <li class="text-slate-500">Belum ada data.</li>
            @endforelse
        </ul>
    </section>

    <section class="kartu p-5">
        <h2 class="judul text-[15px]">Pertanyaan atau pengaduan?</h2>
        <p class="mt-0.5 text-[11px] text-slate-500">Jumlah layanan per jenis, periode terpilih</p>
        <ul class="mt-5 space-y-4 text-xs">
            @foreach (['pertanyaan' => 'Pertanyaan', 'pengaduan' => 'Pengaduan'] as $j => $nama)
                <li class="grid grid-cols-[120px_1fr_32px] items-center gap-3"><span class="text-slate-700">{{ $nama }}</span><x-batang :nilai="$perJenis[$j] ?? 0" :maks="$perJenis->max()" /><span class="text-right font-semibold text-slate-900">{{ $perJenis[$j] ?? 0 }}</span></li>
            @endforeach
        </ul>
        <p class="mt-5 text-[11px] text-slate-500">{{ round(100 * ($perJenis['pertanyaan'] ?? 0) / $totalJenis) }}% pertanyaan · {{ round(100 * ($perJenis['pengaduan'] ?? 0) / $totalJenis) }}% pengaduan</p>
    </section>
</div>
@endsection
