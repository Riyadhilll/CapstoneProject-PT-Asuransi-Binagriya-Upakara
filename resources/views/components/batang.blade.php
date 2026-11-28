@props(['nilai' => 0, 'maks' => 1, 'warna' => 'bg-primer'])
<div class="h-2 w-full rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $warna }}" style="width: {{ round(100 * (float) $nilai / max(1, (float) $maks)) }}%"></div></div>
