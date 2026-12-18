<?php

namespace App\Mail;

use App\Models\Layanan;
use App\Models\Perpanjangan;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Pemberitahuan tahap layanan kepada nasabah. Sengaja tanpa nama PIC, divisi, atau catatan internal. */
class PembaruanLayanan extends Mailable
{
    private const SUBJEK = [
        'diterima' => ':jenis Anda telah kami terima',
        'dijawab' => ':jenis Anda telah dijawab',
        'diproses' => ':jenis Anda sedang diproses',
        'diperpanjang' => 'Tenggat penyelesaian :jenis Anda diperpanjang',
        'selesai' => ':jenis Anda telah selesai ditangani',
    ];

    public function __construct(
        public Layanan $layanan,
        public string $peristiwa,
        public Carbon $pada,
        public ?Perpanjangan $perpanjangan = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "[{$this->layanan->nomor}] ".Str::ucfirst(str_replace(':jenis', $this->layanan->jenis, self::SUBJEK[$this->peristiwa])));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.pembaruan-layanan');
    }
}
