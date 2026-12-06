@extends('dashboard.kerangka')
@section('halaman')
@php
    $tgl = fn ($d) => $d ? date('d-m-Y', strtotime($d)) : '–';
    $tepat = \App\Support\Persen::angka($ringkas->jml_tepat, $ringkas->jml_dinilai);
@endphp
<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-[10px] bg-navy p-4 text-white">
        <p class="text-xs font-semibold text-navy-ink">Selesai sesuai tenggat</p>
        <p class="mt-3 text-[28px] leading-none font-bold">{{ $tepat ?? '–' }}@if ($tepat !== null)<span class="ml-1 text-xs font-normal text-navy-ink">%</span>@endif</p>
        <p class="mt-3 text-[11px] text-navy-ink">{{ $tepat === null ? 'Belum ada layanan yang jatuh tempo' : (int) $ringkas->jml_tepat.' dari '.(int) $ringkas->jml_dinilai.' layanan jatuh tempo' }} · {{ (int) $ringkas->jml_diperpanjang }} diperpanjang</p>
    </div>
</div>

@php
    $pctMinggu = array_map(fn ($m) => $m['dinilai'] ? 100 * $m['tepat'] / $m['dinilai'] : 0, $trenTepat);
    $teksMinggu = array_map(fn ($m) => \App\Support\Persen::teks($m['tepat'], $m['dinilai']), $trenTepat);
@endphp
<section class="kartu mt-4 p-5">
    <h2 class="judul text-[15px]">Berapa persen selesai tepat waktu tiap minggu?</h2>
    <p class="mt-0.5 mb-4 text-[11px] text-slate-500">Dari layanan yang masuk pada minggu itu (minggu dimulai Senin), berapa persen yang selesai tepat waktu. Angka dalam kurung = layanan yang sudah dinilai; layanan yang belum jatuh tempo belum dihitung.</p>
    <x-grafik-minggu :minggu="$minggu" :maks="100" judul="Persentase tepat waktu per minggu diterima" :seri="[['label' => 'Tepat waktu', 'warna' => 'bg-navy', 'nilai' => $pctMinggu, 'teks' => $teksMinggu]]" />
</section>

<div class="mt-4 grid gap-4 lg:grid-cols-3">
    @foreach (['divisi' => 'Per divisi', 'pic' => 'Per PIC', 'kategori' => 'Per kategori'] as $kunci => $judul)
        <section class="kartu p-5">
            <h2 class="judul text-[15px]">Tepat waktu {{ strtolower($judul) }}</h2>
            <ul class="mt-5 space-y-4 text-xs">
                @forelse ($tepatPer[$kunci] as $b)
                    <li>
                        <div class="mb-1.5 flex justify-between gap-3"><span class="text-slate-700">{{ $b->nama }}</span><span class="font-semibold text-slate-900"><x-persen :tepat="$b->jml_tepat" :dinilai="$b->jml_dinilai" /></span></div>
                        <x-batang :nilai="$b->pct_tepat" :maks="100" warna="bg-navy" />
                    </li>
                @empty
                    <li class="text-slate-500">Belum ada layanan yang jatuh tempo.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</div>

<section class="kartu mt-4 overflow-hidden">
    <div class="flex flex-wrap items-start justify-between gap-3 px-5 pt-5 pb-3">
        <div>
            <h2 class="judul text-[15px]">Layanan yang Melewati atau Mendekati Tenggat</h2>
            <p class="mt-0.5 text-[11px] text-slate-500">Diurutkan dari yang paling lama lewat tenggat. Klik Detail untuk membuka layanan.</p>
        </div>
        <form method="get" role="search" class="w-full sm:w-64">
            @foreach (request()->only(['dari', 'sampai', 'kategori', 'divisi', 'kanal', 'jenis']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <label class="relative block">
                <span class="sr-only">Cari nomor layanan</span>
                <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="m14 14 4 4" stroke-linecap="round"/></svg>
                <input name="q" value="{{ request('q') }}" placeholder="Cari nomor layanan" class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pr-3 pl-9 text-xs placeholder:text-slate-500 focus:border-primer focus:ring-2 focus:ring-primer/20 focus:outline-none">
            </label>
        </form>
    </div>
    <div class="relative overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-slate-50"><tr><th class="th">No. Layanan</th><th class="th">Tgl Masuk</th><th class="th">Jenis</th><th class="th">Unit Terkait</th><th class="th">PIC</th><th class="th">Status</th><th class="th">Tenggat</th><th class="th">Perpanjangan</th><th class="th">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($tenggat as $t)
                <tr>
                    <td class="td whitespace-nowrap"><a href="{{ route('layanan.show', $t->layanan_id) }}" class="tautan">{{ $t->nomor }}</a></td>
                    <td class="td whitespace-nowrap">{{ $tgl($t->tgl_diterima) }}</td>
                    <td class="td">{{ ucfirst($t->jenis) }}</td>
                    <td class="td">{{ $t->divisi ?? '–' }}</td>
                    <td class="td">{{ $t->pic ?? '–' }}</td>
                    <td class="td"><x-status :kode="$t->status_kode" :nama="$t->status" /></td>
                    <td class="td"><x-penanda :penanda="$t->penanda" :sisa="$t->sisa_hk" /></td>
                    <td class="td whitespace-nowrap">{{ $t->total_perpanjangan_hk ? '+'.$t->total_perpanjangan_hk.' HK ('.$t->jumlah_perpanjangan.'×)' : '–' }}</td>
                    <td class="td"><a href="{{ route('layanan.show', $t->layanan_id) }}" class="btn-garis px-3 py-1.5 text-xs">Detail<span class="sr-only"> {{ $t->nomor }}</span></a></td>
                </tr>
            @empty
                <tr><td colspan="9"><x-kosong judul="Semua layanan aktif masih dalam tenggat" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="kartu mt-4 overflow-hidden">
    <div class="px-5 pt-5 pb-3">
        <h2 class="judul text-[15px]">Perpanjangan tenggat dan alasannya</h2>
        <p class="mt-0.5 text-[11px] text-slate-500">{{ $perpanjangan->jumlah }} perpanjangan · total +{{ $perpanjangan->total_hk }} hari kerja pada layanan periode terpilih{{ $perpanjangan->jumlah > 20 ? ' · menampilkan 20 terbaru' : '' }}</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-slate-50"><tr><th class="th">Tanggal</th><th class="th">No. Layanan</th><th class="th text-right">Tambahan</th><th class="th">Alasan</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($perpanjangan->daftar as $p)
                <tr>
                    <td class="td whitespace-nowrap">{{ $tgl($p->tanggal) }}</td>
                    <td class="td whitespace-nowrap">{{ $p->nomor }}</td>
                    <td class="td text-right whitespace-nowrap">+{{ $p->tambahan_hk }} HK</td>
                    <td class="td whitespace-normal">{{ $p->alasan }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><x-kosong judul="Tidak ada perpanjangan pada periode ini" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
