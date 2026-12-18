<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Binagriya</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-white text-slate-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-[760fr_680fr]">
    <section class="flex flex-col bg-navy px-6 py-10 text-white sm:px-16 lg:py-14">
        <div class="inline-flex self-start rounded-xl bg-white px-4 py-2.5 shadow-sm">
            <img src="{{ asset('img/logo-binagriya.png') }}" alt="Binagriya General Insurance" class="h-14 w-auto lg:h-[70px]">
        </div>
        <div class="my-10 max-w-xl lg:my-auto">
            <span class="block h-[3px] w-14 bg-gold" aria-hidden="true"></span>
            <h1 class="mt-6 font-serif text-3xl leading-tight font-bold lg:text-[34px]">Sistem Informasi Layanan Konsumen</h1>
            <p class="mt-5 text-sm leading-relaxed text-navy-ink">Satu tempat untuk mencatat pertanyaan dan pengaduan konsumen, meneruskannya kepada PIC, dan memantau tenggat penyelesaian sesuai POJK 22/2023.</p>
        </div>
        <p class="border-t border-navy-2 pt-6 text-xs leading-relaxed text-[#BFD4FF]">Khusus karyawan Kantor Pusat PT Asuransi Binagriya Upakara.<br>Belum punya akun? Hubungi Admin Divisi TI.</p>
    </section>

    <section class="flex flex-col px-6 py-10 sm:px-16">
        <div class="my-auto w-full max-w-[400px] self-center">
            <h2 class="judul text-[26px]">Masuk</h2>
            <p class="mt-1 text-xs text-slate-500">Gunakan akun internal yang diberikan oleh Admin</p>
            @if ($errors->any())
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ route('login') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="username" class="label">Username atau email kantor</label>
                    <input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" class="input h-11">
                </div>
                <div>
                    <label for="password" class="label">Kata sandi</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="input h-11 pr-11">
                        <button type="button" id="lihat-sandi" aria-controls="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-500 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-primer">
                            <svg data-ikon="buka" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg data-ikon="tutup" class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-2.4 3.3M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m3 3 18 18"/></svg>
                        </button>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="ingat" value="1" class="rounded border-slate-300"> Ingat saya di perangkat ini</label>
                <button class="btn-primer h-[46px] w-full">Masuk ke aplikasi</button>
            </form>
            <p class="mt-5 text-xs text-slate-500">Lupa kata sandi? Minta Admin Divisi TI mengatur ulang akun Anda.</p>
        </div>
        <p class="mt-10 text-[11px] text-slate-500 lg:mx-auto lg:w-[400px]">© 2026 PT Asuransi Binagriya Upakara · Prototipe Capstone Design Project</p>
    </section>
</div>
<script>
    const sandi = document.getElementById('password'), lihat = document.getElementById('lihat-sandi');
    lihat.addEventListener('click', () => {
        const tampil = sandi.type === 'password';
        sandi.type = tampil ? 'text' : 'password';
        const label = tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
        lihat.setAttribute('aria-label', label);
        lihat.title = label;
        lihat.querySelector('[data-ikon="buka"]').classList.toggle('hidden', tampil);
        lihat.querySelector('[data-ikon="tutup"]').classList.toggle('hidden', !tampil);
    });
</script>
</body>
</html>