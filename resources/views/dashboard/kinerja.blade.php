@extends('dashboard.kerangka')
@section('halaman')
@php $angka = fn ($v, $des = 1) => $v === null ? '–' : number_format((float) $v, $des, ',', '.'); @endphp
<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="kartu p-4">
        <p class="text-xs font-semibold text-slate-900">Rata-rata lama penyelesaian</p>
        <p class="mt-3 text-[28px] leading-none font-bold text-slate-900">{{ $angka($ringkas->rata_hk) }}<span class="ml-2 text-xs font-normal text-slate-500">hari kerja</span></p>
        <p class="mt-3 text-[11px] text-slate-500">Dihitung dari layanan diteruskan yang telah selesai</p>
    </div>
</div>

@foreach ([['Kinerja per Divisi', 'Divisi', $perDivisi, false], ['Kinerja per PIC', 'PIC', $perPic, true]] as [$judul, $kolom, $baris, $pic])
    <section class="kartu mt-4 overflow-hidden">
        <div class="px-5 pt-5 pb-3">
            <h2 class="judul text-[15px]">{{ $judul }}</h2>
            <p class="mt-0.5 text-[11px] text-slate-500">Layanan yang diterima pada periode terpilih. Tepat waktu dihitung dari layanan yang sudah jatuh tempo; pengalihan = tugas yang dialihkan ke PIC lain.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50"><tr>
                    <th class="th">{{ $kolom }}</th>@if ($pic)<th class="th">Divisi</th>@endif
                    <th class="th text-right">Tugas aktif</th><th class="th text-right">Selesai</th><th class="th text-right">Rata-rata lama</th><th class="th">Tepat waktu</th><th class="th text-right">Pengalihan</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($baris as $b)
                    <tr>
                        <td class="td font-semibold text-slate-900">{{ $b->nama }}</td>@if ($pic)<td class="td">{{ $b->divisi ?? '–' }}</td>@endif
                        <td class="td text-right">{{ (int) $b->aktif }}</td>
                        <td class="td text-right">{{ (int) $b->selesai }}</td>
                        <td class="td text-right whitespace-nowrap">{{ $b->rata_hk === null ? '–' : $angka($b->rata_hk).' HK' }}</td>
                        <td class="td"><x-persen :tepat="$b->jml_tepat" :dinilai="$b->jml_dinilai" /></td>
                        <td class="td text-right">{{ (int) $b->pengalihan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $pic ? 7 : 6 }}"><x-kosong judul="Belum ada data pada periode ini" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endforeach
@endsection
