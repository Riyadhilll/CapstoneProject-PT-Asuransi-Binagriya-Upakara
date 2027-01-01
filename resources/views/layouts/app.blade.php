<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul ?? 'Layanan Konsumen' }} · Binagriya</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
@php
    $u = auth()->user();
    $peran = $u->peran->value;
    $labelPeran = $u->peran->label().(in_array($peran, ['pic', 'admin']) && $u->divisi ? ' · '.$u->divisi->nama : '');

    $inisial = collect(explode(' ', $u->nama))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->join('');
    $grup = array_filter([
        'Utama' => array_filter([
            ['dashboard', 'Dashboard', $peran !== 'pic', ['dashboard', 'dashboard.*']],
            ['layanan.create', 'Catat Pertanyaan atau Pengaduan', $peran === 'petugas', ['layanan.create']],
            ['tugas', 'Tugas Saya', $peran === 'pic', ['tugas']],
            ['layanan.index', 'Daftar Layanan', true, ['layanan.index', 'layanan.show']],
            ['notifikasi.index', 'Notifikasi', in_array($peran, ['petugas', 'pic']), ['notifikasi.*']],
        ], fn ($m) => $m[2]),
        'Pengaturan' => $peran === 'admin' ? [['akun.index', 'Kelola Akun', true, ['akun.*']], ['referensi.index', 'Data Referensi', true, ['referensi.*']], ['etl', 'Log ETL', true, ['etl']]] : [],
    ]);
@endphp
<aside class="bg-navy print:hidden lg:fixed lg:inset-y-0 lg:left-0 lg:w-60">
    <div class="flex items-center gap-4 px-4 py-3 lg:block lg:px-6 lg:pt-3 lg:pb-0">
        <a href="{{ route('beranda') }}" class="block shrink-0 lg:border-b lg:border-navy-2 lg:pb-3">
            <span class="inline-flex rounded-xl bg-white px-3.5 py-2 shadow-sm">
                <img src="{{ asset('img/logo-binagriya.png') }}" alt="Binagriya General Insurance" class="h-9 w-auto lg:h-11">
            </span>
        </a>
        <nav class="flex min-w-0 gap-1 overflow-x-auto lg:mt-5 lg:block lg:space-y-6 lg:overflow-visible" aria-label="Menu utama">
            @foreach ($grup as $namaGrup => $menu)
                <div class="flex gap-1 lg:block lg:space-y-1">
                    <p class="hidden px-0 pb-2 text-[10px] tracking-wider text-navy-muted uppercase lg:block">{{ $namaGrup }}</p>
                    @foreach ($menu as [$rute, $label, , $aktifDi])
                        @php $aktif = request()->routeIs(...$aktifDi); @endphp
                        <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif @class([
                            'relative block rounded-lg px-4 py-2.5 text-[13px] whitespace-nowrap lg:-mx-3 lg:px-6 lg:whitespace-normal lg:leading-snug',
                            'bg-navy-2 font-semibold text-white' => $aktif,
                            'text-navy-ink hover:bg-navy-2/60' => ! $aktif,
                        ])>
                            @if ($aktif)<span class="absolute top-2 bottom-2 left-0 hidden w-[3px] rounded-r bg-gold lg:block"></span>@endif
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </div>
</aside>

<div class="lg:pl-60 print:pl-0">
    <header class="flex flex-wrap print:hidden items-center gap-x-6 gap-y-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-7">
        <p class="text-xs text-slate-500">@yield('remah', $judul ?? '')</p>
        <div class="ml-auto flex items-center gap-3">
            @isset($notifikasiTerbaru)
            <div class="relative" data-notif-wrap>
                <button type="button" id="tombol-notif" aria-expanded="false" aria-controls="panel-notif" aria-label="Notifikasi" class="relative grid size-9 place-items-center rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    @if (($jumlahNotifikasiBelumDibaca ?? 0) > 0)
                        <span class="absolute -top-1 -right-1 inline-flex min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-[18px] text-white">{{ $jumlahNotifikasiBelumDibaca > 99 ? '99+' : $jumlahNotifikasiBelumDibaca }}</span>
                    @endif
                </button>
                <div id="panel-notif" hidden class="absolute right-0 z-30 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg sm:w-96">
                    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                        <div>
                            <p class="text-xs font-semibold text-slate-900">Notifikasi</p>
                            <p class="text-[11px] text-slate-500">{{ $jumlahNotifikasiBelumDibaca ?? 0 }} belum dibaca</p>
                        </div>
                        @if (($jumlahNotifikasiBelumDibaca ?? 0) > 0)
                            <form method="post" action="{{ route('notifikasi.baca-semua') }}">@csrf<button class="text-[11px] font-semibold text-primer hover:underline">Tandai semua dibaca</button></form>
                        @endif
                    </div>
                    <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($notifikasiTerbaru ?? [] as $n)
                            @php $sudah = $n->dibacaOleh->isNotEmpty(); @endphp
                            <a href="{{ route('notifikasi.baca', $n) }}" @class(['block px-4 py-3 text-xs transition hover:bg-slate-50', 'bg-primer-muda/30' => ! $sudah])>
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-semibold text-slate-900">{{ $n->layanan?->konsumen?->nama ?? 'Nasabah' }} <span class="font-normal text-slate-500">· {{ $n->layanan?->nomor }}</span></p>
                                    @unless ($sudah)<span class="mt-1 size-2 shrink-0 rounded-full bg-primer" aria-label="Belum dibaca"></span>@endunless
                                </div>
                                <p class="mt-0.5 text-slate-700">{{ $n->kalimatNotifikasi($u, $notifNamaStatus ?? [], $notifNamaPengguna ?? [], $notifNamaDivisi ?? []) }}</p>
                                <p class="mt-1 text-[11px] text-slate-500">{{ $n->pengguna?->nama ?? 'Sistem' }} · {{ $n->pada->format('d-m-Y H:i') }}</p>
                            </a>
                        @empty
                            <p class="px-4 py-6 text-center text-xs text-slate-500">Belum ada notifikasi.</p>
                        @endforelse
                    </div>
                    <a href="{{ route('notifikasi.index') }}" class="block border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-center text-xs font-semibold text-primer hover:bg-slate-100">Lihat semua notifikasi</a>
                </div>
            </div>
            @endisset
            <span class="grid size-9 place-items-center rounded-full bg-primer-muda text-xs font-bold text-primer" aria-hidden="true">{{ $inisial }}</span>
            <div class="leading-tight">
                <p class="text-xs font-semibold text-slate-900">{{ $u->nama }}</p>
                <p class="text-[11px] text-slate-500">{{ $labelPeran }}</p>
            </div>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="rounded-md px-2 py-1 text-xs text-slate-500 hover:bg-slate-100 hover:text-slate-800">Keluar</button></form>
        </div>
    </header>

    <main class="px-4 py-6 sm:px-7">
        @if (session('pesan'))
            <div class="mb-4 rounded-[10px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('pesan') }}</div>
        @endif
        @php $semuaGalat = collect($errors->getBags())->flatMap(fn ($bag) => $bag->all()); @endphp
        @if ($semuaGalat->isNotEmpty())
            <div class="mb-4 rounded-[10px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-semibold">Data belum bisa disimpan</p>
                <ul class="mt-1 list-disc pl-5">@foreach ($semuaGalat as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('isi')
    </main>
</div>
<x-konfirmasi />
<script>
    document.querySelectorAll('select[data-pic]').forEach((divisi) => {
        const pic = document.getElementById(divisi.dataset.pic);
        const sinkron = () => {
            for (const o of pic.options) if (o.value) o.hidden = o.dataset.divisi !== divisi.value;
            if (pic.selectedOptions[0]?.hidden) pic.value = '';
            pic.dispatchEvent(new Event('change'));
        };
        divisi.addEventListener('change', sinkron);
        sinkron();
    });
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented || e.target.method !== 'post' || !e.submitter) return;
        e.submitter.disabled = true;
        e.submitter.dataset.terkirim = '1';
    });
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) document.querySelectorAll('[data-terkirim]').forEach((b) => { b.disabled = false; delete b.dataset.terkirim; });
    });
    // Semua <dialog>: tombol Batal dan klik di luar kotak menutup tanpa mengirim; Esc sudah bawaan browser.
    document.addEventListener('click', (e) => {
        if (e.detail > 1) return; // klik kedua dari klik ganda pada tombol pembuka jatuh di dialog yang baru terbuka
        const dialog = e.target.closest('dialog');
        if (dialog && !dialog.querySelector('[data-tutup]').disabled && (e.target === dialog || e.target.closest('[data-tutup]'))) dialog.close();
    });
    const tombolNotif = document.getElementById('tombol-notif');
    const panelNotif = document.getElementById('panel-notif');
    if (tombolNotif && panelNotif) {
        tombolNotif.addEventListener('click', (e) => {
            e.stopPropagation();
            const buka = panelNotif.hidden;
            panelNotif.hidden = !buka;
            tombolNotif.setAttribute('aria-expanded', String(buka));
        });
        document.addEventListener('click', (e) => {
            if (!panelNotif.hidden && !e.target.closest('[data-notif-wrap]')) {
                panelNotif.hidden = true;
                tombolNotif.setAttribute('aria-expanded', 'false');
            }
        });
    }
</script>
@stack('script')
</body>
</html>