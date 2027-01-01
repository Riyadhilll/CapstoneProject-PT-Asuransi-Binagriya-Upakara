@php
    $hariIni = today();
    $iso = fn ($t) => $t->toDateString();
    // NoOverflow: 31 Desember mundur satu bulan menjadi 30 November, bukan 1 Desember.
    $cepat = [
        'Hari Ini' => [$hariIni, $hariIni],
        'Kemarin' => [today()->subDay(), today()->subDay()],
        '1 Bulan Terakhir' => [today()->subMonthNoOverflow(), $hariIni],
        '3 Bulan Terakhir' => [today()->subMonthsNoOverflow(3), $hariIni],
        '6 Bulan Terakhir' => [today()->subMonthsNoOverflow(6), $hariIni],
        '1 Tahun Terakhir' => [today()->subYearNoOverflow(), $hariIni],
    ];
    $disaring = request()->filled('dari') || request()->filled('sampai');
    $dari = $disaring ? request('dari') : $iso($cepat['1 Bulan Terakhir'][0]);
    $sampai = request('sampai') ?: $iso($hariIni);
@endphp
<dialog id="dialog-ekspor" role="dialog" aria-modal="true" aria-labelledby="judul-ekspor" class="dialog max-w-lg">
    <form method="get" action="{{ route('layanan.ekspor') }}" class="p-5">
        @foreach (['q', 'status', 'kategori', 'kanal', 'jenis', 'divisi'] as $k)
            @if (request()->filled($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif
        @endforeach
        <h2 id="judul-ekspor" class="judul text-[17px]">Ekspor Daftar Layanan</h2>
        <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3" role="group" aria-label="Pilihan cepat rentang tanggal">
            @foreach ($cepat as $nama => [$a, $b])
                <button type="button" data-dari="{{ $iso($a) }}" data-sampai="{{ $iso($b) }}" aria-pressed="false" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-primer/40 focus-visible:outline-none aria-pressed:border-primer aria-pressed:bg-primer-muda/60 aria-pressed:font-semibold aria-pressed:text-primer">{{ $nama }}</button>
            @endforeach
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <div><label for="ekspor-dari" class="label">Dari</label><input id="ekspor-dari" type="date" name="dari" value="{{ $dari }}" max="{{ $iso($hariIni) }}" required class="input"></div>
            <div><label for="ekspor-sampai" class="label">Sampai</label><input id="ekspor-sampai" type="date" name="sampai" value="{{ $sampai }}" max="{{ $iso($hariIni) }}" required class="input"></div>
        </div>
        <p class="mt-3 text-[11px] text-slate-500">Rentang berdasarkan tanggal diterima. Filter lain yang sedang aktif tetap diterapkan.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-tutup class="btn-garis">Batal</button>
            <button class="btn-primer">Unduh Excel</button>
        </div>
    </form>
</dialog>
@push('script')
<script>
    (() => {
        const dialog = document.getElementById('dialog-ekspor'), form = dialog.querySelector('form'), { dari, sampai } = form.elements;
        const cepat = dialog.querySelectorAll('[data-dari]');
        const periksa = () => {
            cepat.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.dari === dari.value && b.dataset.sampai === sampai.value)));
            dari.setCustomValidity(dari.value && sampai.value && dari.value > sampai.value ? 'Tanggal awal tidak boleh setelah tanggal akhir.' : '');
        };
        cepat.forEach((b) => b.addEventListener('click', () => { dari.value = b.dataset.dari; sampai.value = b.dataset.sampai; periksa(); }));
        form.addEventListener('input', periksa);
        form.addEventListener('submit', () => dialog.close());
        document.getElementById('buka-ekspor').addEventListener('click', () => { form.reset(); periksa(); dialog.showModal(); });
    })();
</script>
@endpush
