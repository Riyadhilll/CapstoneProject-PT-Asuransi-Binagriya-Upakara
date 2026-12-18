@php
    $jenis = $layanan->jenis;
    $Jenis = ucfirst($jenis);
    $tgl = fn ($d) => $d?->format('d-m-Y');
    $pembuka = match ($peristiwa) {
        'diterima' => "Terima kasih telah menghubungi PT Asuransi Binagriya Upakara. {$Jenis} Anda telah kami terima dan diteruskan kepada unit terkait untuk ditindaklanjuti. Mohon simpan nomor layanan di bawah ini sebagai nomor tiket Anda.",
        'dijawab' => "Terima kasih telah menghubungi PT Asuransi Binagriya Upakara. {$Jenis} Anda telah kami jawab pada saat diterima.",
        'diproses' => "{$Jenis} Anda saat ini sedang ditindaklanjuti oleh unit terkait.",
        'diperpanjang' => "Kami memerlukan waktu tambahan untuk menyelesaikan {$jenis} Anda, sehingga tenggat penyelesaiannya kami perpanjang.",
        'selesai' => "{$Jenis} Anda telah selesai kami tangani.",
    };
@endphp
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">PT Asuransi Binagriya Upakara</x-mail::header>
</x-slot:header>

Yth. Bapak/Ibu {{ $layanan->konsumen->nama }},

{{ $pembuka }}

<x-mail::table>
| Rincian | Keterangan |
|:--|:--|
| Nomor layanan | **{{ $layanan->nomor }}** |
| Jenis | {{ $Jenis }} |
| Tanggal diterima | {{ $layanan->diterima_pada->format('d-m-Y H:i') }} WIB |
| Status terbaru | {{ $layanan->status->nama }} |
| Tanggal perubahan | {{ $pada->format('d-m-Y H:i') }} WIB |
@if ($perpanjangan)
| Tenggat sebelumnya | {{ $tgl($perpanjangan->tenggat_lama) }} |
| Tenggat baru | {{ $tgl($perpanjangan->tenggat_baru) }} (+{{ $perpanjangan->tambahan_hk }} hari kerja) |
@elseif (! $layanan->selesai_saat_diterima)
| Tenggat penyelesaian | {{ $tgl($layanan->tenggat) ?? 'Mulai dihitung setelah dokumen lengkap diterima' }} |
@endif
</x-mail::table>

@if ($perpanjangan)
**Alasan perpanjangan:**<br>
{{ $perpanjangan->alasan }}
@elseif (in_array($peristiwa, ['dijawab', 'selesai']))
**{{ $peristiwa === 'dijawab' ? 'Jawaban' : 'Hasil penyelesaian' }}:**<br>
{{ $layanan->hasil }}
@endif

Email ini dikirim secara otomatis, mohon tidak membalas email ini. Apabila ada pertanyaan, silakan hubungi kami dengan menyebutkan nomor layanan **{{ $layanan->nomor }}**.

Hormat kami,<br>
PT Asuransi Binagriya Upakara

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} PT Asuransi Binagriya Upakara
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
