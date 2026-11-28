@extends('dashboard.kerangka')
@section('halaman')
@php
    $tgl = fn ($d) => $d ? date('d-m-Y', strtotime($d)) : '–';
    $komposisi = [['Selesai', (int) $ringkas->selesai, '#1BAF7A'], ['Dalam Proses', (int) $ringkas->proses, '#1E65FF'], ['Menunggu Penanganan', (int) $ringkas->menunggu, '#EDA100']];
    $stop = 0;
    $donut = collect($komposisi)->map(function ($k) use (&$stop, $ringkas) {
        $dari = $stop; $stop += 100 * $k[1] / max(1, $ringkas->masuk);
        return "{$k[2]} {$dari}% {$stop}%";
    })->join(', ');
@endphp
<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="kartu p-4">
        <p class="text-xs font-semibold text-slate-900">Belum selesai</p>
        <p class="mt-3 text-[28px] leading-none font-bold text-slate-900">{{ (int) $ringkas->menunggu + (int) $ringkas->proses }}<span class="ml-2 text-xs font-normal text-slate-500">layanan</span></p>
        <p class="mt-3 text-[11px] text-slate-500">{{ (int) $ringkas->menunggu }} menunggu penanganan · {{ (int) $ringkas->proses }} dalam proses</p>
    </div>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <section class="kartu p-5">
        <h2 class="judul text-[15px]">Bagaimana status layanan periode ini?</h2>
        <p class="mt-0.5 text-[11px] text-slate-500">Komposisi status, {{ $tgl($dari) }} – {{ $tgl($sampai) }}</p>
        <div class="mt-5 flex flex-wrap items-center gap-6">
            <div class="relative size-36 shrink-0 rounded-full" style="background: {{ $ringkas->masuk ? "conic-gradient($donut)" : '#F1F5F9' }}" role="img" aria-label="Komposisi status layanan">
                <div class="absolute inset-5 grid place-items-center rounded-full bg-white text-center text-sm leading-tight font-bold text-slate-900">{{ (int) $ringkas->masuk }}<br>total</div>
            </div>
            <ul class="min-w-40 flex-1 space-y-3 text-xs">
                @foreach ($komposisi as [$nama, $n, $warna])
                    <li class="flex items-center gap-2"><span class="size-2.5 rounded-sm" style="background: {{ $warna }}"></span><span class="flex-1 text-slate-700">{{ $nama }}</span><span class="font-semibold text-slate-900">{{ $n }}</span></li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="kartu p-5">
        <h2 class="judul text-[15px]">Sudah berapa lama layanan belum selesai?</h2>
        <p class="mt-0.5 text-[11px] text-slate-500">Layanan belum selesai menurut hari kerja sejak diterima. Batas 5 dan 10 HK mengikuti tenggat lisan dan tertulis, 20 HK dengan perpanjangan.</p>
        <ul class="mt-5 space-y-4 text-xs">
            @foreach ($durasi as $kelompok => $n)
                <li class="grid grid-cols-[80px_1fr_32px] items-center gap-3"><span class="text-slate-700">{{ $kelompok }}</span><x-batang :nilai="$n" :maks="max($durasi)" :warna="$loop->last ? 'bg-red-600' : 'bg-primer'" /><span class="text-right font-semibold text-slate-900">{{ $n }}</span></li>
            @endforeach
        </ul>
    </section>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-[1fr_2fr]">
    <section class="kartu p-5">
        <h2 class="judul text-[15px]">Berapa lama di setiap tahap?</h2>
        <p class="mt-0.5 text-[11px] text-slate-500">Rata-rata lama sebelum pindah ke status berikutnya</p>
        <dl class="mt-5 space-y-3 text-xs">
            @forelse ($tahap as $kode => $jam)
                <div class="flex items-baseline justify-between gap-3 border-b border-slate-100 pb-2 last:border-0">
                    <dt class="text-slate-700">{{ $namaStatus[$kode] ?? $kode }}</dt>
                    <dd class="font-semibold text-slate-900">{{ number_format($jam, 1, ',', '.') }} jam @if ($jam > 24)<span class="font-normal text-slate-500">({{ number_format($jam / 24, 1, ',', '.') }} hari)</span>@endif</dd>
                </div>
            @empty
                <p class="text-slate-500">Belum ada perpindahan status pada periode ini.</p>
            @endforelse
        </dl>
    </section>

    <section class="kartu p-5">
        <h2 class="judul text-[15px]">Masuk dibanding selesai per minggu</h2>
        <p class="mt-0.5 mb-4 text-[11px] text-slate-500">Minggu dimulai Senin</p>
        <x-grafik-minggu :minggu="$minggu" judul="Layanan masuk dan selesai per minggu" :seri="[
            ['label' => 'Masuk', 'warna' => 'bg-primer', 'nilai' => $trenMasuk, 'teks' => null],
            ['label' => 'Selesai', 'warna' => 'bg-emerald-500', 'nilai' => $trenSelesai, 'teks' => null],
        ]" />
        <p class="mt-3 text-[11px] text-slate-500">Layanan masuk dihitung menurut tanggal diterima; layanan selesai dihitung menurut tanggal selesai di dalam periode, termasuk layanan lama yang baru selesai.</p>
    </section>
</div>
@endsection
