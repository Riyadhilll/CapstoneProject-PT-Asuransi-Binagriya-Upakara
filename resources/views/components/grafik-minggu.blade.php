{{-- Grafik kolom mingguan dari CSS. seri: [['label' => .., 'warna' => 'bg-..', 'nilai' => [senin => angka], 'teks' => [senin => string]|null]] --}}
@props(['minggu' => [], 'seri' => [], 'maks' => null, 'judul' => 'Grafik mingguan'])
@php
    $maks = $maks ?? max(1, ...array_map(fn ($s) => max([0, ...array_values($s['nilai'])]), $seri));
    $berteks = collect($seri)->contains(fn ($s) => ! empty($s['teks']));
@endphp
<div>
    @if (count($seri) > 1)
        <ul class="mb-3 flex flex-wrap gap-4 text-[11px] text-slate-600">
            @foreach ($seri as $s)<li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm {{ $s['warna'] }}" aria-hidden="true"></span>{{ $s['label'] }}</li>@endforeach
        </ul>
    @endif
    <div class="overflow-x-auto pb-1" aria-hidden="true">
        <div class="flex min-w-max items-end gap-2">
            @foreach ($minggu as $m)
                <div @class(['flex shrink-0 flex-col items-center', 'w-16' => $berteks, 'w-9' => ! $berteks])>
                    <div class="flex h-32 w-full items-end justify-center gap-0.5 border-b border-slate-200">
                        @foreach ($seri as $s)
                            <div class="w-full max-w-4 rounded-t {{ $s['warna'] }}" style="height: {{ round(100 * (float) ($s['nilai'][$m] ?? 0) / $maks) }}%"></div>
                        @endforeach
                    </div>
                    @if ($berteks)
                        @foreach ($seri as $s)<span class="mt-1 text-center text-[10px] leading-tight text-slate-700">{{ $s['teks'][$m] ?? '' }}</span>@endforeach
                    @endif
                    <span class="mt-1 text-[10px] text-slate-500">{{ date('d-m', strtotime($m)) }}</span>
                </div>
            @endforeach
        </div>
    </div>
    <table class="sr-only">
        <caption>{{ $judul }}</caption>
        <thead><tr><th scope="col">Minggu mulai</th>@foreach ($seri as $s)<th scope="col">{{ $s['label'] }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($minggu as $m)
                <tr><th scope="row">{{ date('d-m-Y', strtotime($m)) }}</th>@foreach ($seri as $s)<td>{{ $s['teks'][$m] ?? ($s['nilai'][$m] ?? 0) }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</div>
