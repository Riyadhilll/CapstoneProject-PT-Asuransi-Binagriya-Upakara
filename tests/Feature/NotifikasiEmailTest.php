<?php

namespace Tests\Feature;

use App\Mail\PembaruanLayanan;
use App\Models\Layanan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class NotifikasiEmailTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const EMAIL = 'nasabah.uji@gmail.com';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function akun(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    private function catat(array $ubah = []): Layanan
    {
        $pic = $this->akun('pic.klm1');
        $this->actingAs($this->akun('petugas1'))->post('/layanan', [
            'nama' => 'Budi Santoso', 'email' => self::EMAIL, 'telepon' => '081234567890',
            'kanal_id' => 1, 'kategori_id' => 1, 'jenis' => 'pengaduan', 'bentuk' => 'lisan',
            'uraian' => 'Klaim kendaraan belum dibayar', 'diterima_pada' => now()->subHour()->format('Y-m-d\TH:i'),
            'divisi_tujuan_id' => $pic->divisi_id, 'pic_id' => $pic->id, ...$ubah,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Layanan::latest('id')->firstOrFail();
    }

    /** Email untuk satu peristiwa: tepat satu, ke alamat nasabah, dan tanpa data internal. */
    private function surat(string $peristiwa): PembaruanLayanan
    {
        $terkirim = Mail::sent(PembaruanLayanan::class, fn (PembaruanLayanan $m) => $m->peristiwa === $peristiwa);
        $this->assertCount(1, $terkirim, "email {$peristiwa}");
        $surat = $terkirim->first();
        $this->assertTrue($surat->hasTo(self::EMAIL));

        $isi = $surat->render();
        foreach (['PIC Klaim Satu', 'PIC Klaim Dua', 'Divisi Klaim', 'Catatan internal rahasia', 'Petugas Satu', 'Klaim kendaraan belum dibayar'] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $isi, "email {$peristiwa} memuat data internal");
        }
        $this->assertStringContainsString('Budi Santoso', $isi);
        $this->assertStringContainsString('dikirim secara otomatis', $isi);

        return $surat;
    }

    public function test_layanan_diteruskan_mengirim_konfirmasi_penerimaan(): void
    {
        $layanan = $this->catat();

        $surat = $this->surat('diterima');
        $surat->assertHasSubject("[{$layanan->nomor}] Pengaduan Anda telah kami terima");
        $surat->assertSeeInHtml($layanan->nomor);
        $surat->assertSeeInHtml($layanan->diterima_pada->format('d-m-Y'));
        $surat->assertSeeInHtml($layanan->tenggat->format('d-m-Y'));
        $surat->assertSeeInHtml('Menunggu Penanganan');
    }

    public function test_layanan_selesai_saat_diterima_mengirim_konfirmasi_jawaban(): void
    {
        $layanan = $this->catat([
            'jenis' => 'pertanyaan', 'selesai_saat_diterima' => '1', 'hasil' => 'Polis aktif sampai Desember 2027',
            'metode_penyampaian' => 'telepon', 'divisi_tujuan_id' => null, 'pic_id' => null,
        ]);

        $surat = $this->surat('dijawab');
        $surat->assertHasSubject("[{$layanan->nomor}] Pertanyaan Anda telah dijawab");
        $surat->assertSeeInHtml('Polis aktif sampai Desember 2027');
        Mail::assertSentCount(1);
    }

    public function test_diproses_diperpanjang_dan_selesai_mengirim_email_tanpa_data_internal(): void
    {
        $layanan = $this->catat(['bentuk' => 'tertulis', 'tgl_dokumen_lengkap' => today()->toDateString()]);
        $this->actingAs($this->akun('pic.klm1'));

        $this->post("/layanan/{$layanan->id}/status", ['status_kode' => 'PROSES', 'catatan' => 'Catatan internal rahasia'])->assertSessionHasNoErrors();
        $this->surat('diproses')->assertHasSubject("[{$layanan->nomor}] Pengaduan Anda sedang diproses");

        $tenggatLama = $layanan->refresh()->tenggat;
        $this->post("/layanan/{$layanan->id}/perpanjang", ['tambahan_hk' => 3, 'alasan' => 'Menunggu hasil survei bengkel'])->assertSessionHasNoErrors();
        $surat = $this->surat('diperpanjang');
        $surat->assertHasSubject("[{$layanan->nomor}] Tenggat penyelesaian pengaduan Anda diperpanjang");
        $surat->assertSeeInHtml('Menunggu hasil survei bengkel');
        $surat->assertSeeInHtml($tenggatLama->format('d-m-Y'));
        $surat->assertSeeInHtml($layanan->refresh()->tenggat->format('d-m-Y'));

        $this->post("/layanan/{$layanan->id}/status", ['status_kode' => 'SELESAI', 'hasil' => 'Klaim dibayar penuh', 'metode_penyampaian' => 'email'])->assertSessionHasNoErrors();
        $surat = $this->surat('selesai');
        $surat->assertHasSubject("[{$layanan->nomor}] Pengaduan Anda telah selesai ditangani");
        $surat->assertSeeInHtml('Klaim dibayar penuh');

        Mail::assertSentCount(4);
    }

    public function test_pengalihan_pic_tidak_mengirim_email(): void
    {
        $layanan = $this->catat();
        $picBaru = $this->akun('pic.klm2');

        $this->actingAs($this->akun('pic.klm1'))->post("/layanan/{$layanan->id}/alihkan", [
            'divisi_tujuan_id' => $picBaru->divisi_id, 'pic_id' => $picBaru->id, 'alasan' => 'Cuti',
        ])->assertSessionHasNoErrors();

        $this->assertSame($picBaru->id, $layanan->refresh()->pic_id);
        Mail::assertSentCount(1);
    }

    public function test_email_nasabah_tidak_valid_dilewati_tanpa_error(): void
    {
        $layanan = $this->catat();
        $layanan->konsumen->update(['email' => 'bukan-alamat-email']);

        $this->actingAs($this->akun('pic.klm1'))->post("/layanan/{$layanan->id}/status", ['status_kode' => 'PROSES', 'catatan' => 'mulai'])->assertSessionHasNoErrors();

        $this->assertSame('PROSES', $layanan->refresh()->status_kode);
        Mail::assertSentCount(1);
    }

    public function test_gagal_kirim_dicatat_di_log_dan_status_tetap_tersimpan(): void
    {
        $layanan = $this->catat();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP tidak tersedia'));
        Log::spy();

        $this->actingAs($this->akun('pic.klm1'))->post("/layanan/{$layanan->id}/status", ['status_kode' => 'PROSES', 'catatan' => 'mulai'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('PROSES', $layanan->refresh()->status_kode);
        Log::shouldHaveReceived('error')->withArgs(fn ($pesan, $konteks = []) => str_contains($pesan, 'Email pemberitahuan') && ($konteks['nomor'] ?? null) === $layanan->nomor)->once();
    }
}
