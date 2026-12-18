<?php

namespace Tests\Feature;

use App\Models\Konsumen;
use App\Models\Layanan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidasiInputTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function akun(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    private function kirim(array $ubah)
    {
        $pic = $this->akun('pic.klm1');

        return $this->actingAs($this->akun('petugas1'))->from('/layanan/baru')->post('/layanan', [
            'nama' => 'Nasabah Uji', 'email' => 'nasabah@contoh.id', 'telepon' => '081234567890',
            'kanal_id' => 1, 'kategori_id' => 1, 'jenis' => 'pengaduan', 'bentuk' => 'lisan',
            'uraian' => 'Klaim belum dibayar', 'diterima_pada' => now()->subHour()->format('Y-m-d\TH:i'),
            'divisi_tujuan_id' => $pic->divisi_id, 'pic_id' => $pic->id, ...$ubah,
        ]);
    }

    public function test_telepon_berisi_huruf_ditolak_dan_isian_lain_tetap(): void
    {
        // Ikuti redirect dalam satu langkah: assertSessionHasErrors sebelum request berikutnya mengganggu error bag di sesi JSON.
        $this->followingRedirects();
        $this->kirim(['telepon' => '0812abc4567'])
            ->assertSee('Catat Pertanyaan atau Pengaduan')
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('pattern="\+?[0-9]{8,15}"', false)
            ->assertSeeInOrder(['id="telepon"', 'aria-invalid="true"', 'id="galat-telepon"', 'text-red-600', 'Nomor telepon hanya boleh berisi angka'], false)
            ->assertSee('value="Nasabah Uji"', false)
            ->assertSee('Klaim belum dibayar');
    }

    public function test_telepon_terlalu_pendek_ditolak(): void
    {
        $this->kirim(['telepon' => '0812345'])->assertSessionHasErrors('telepon');
        $this->kirim(['telepon' => '+1234567890123456'])->assertSessionHasErrors('telepon');
    }

    public function test_telepon_awalan_62_dan_email_domain_apa_pun_diterima(): void
    {
        $this->kirim(['telepon' => '+6281234567890', 'email' => 'budi.santoso@gmail.com'])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('+6281234567890', Konsumen::latest('id')->value('telepon'));
    }

    public function test_email_tanpa_at_dan_uraian_kosong_tampil_di_bawah_kolom(): void
    {
        $this->followingRedirects();
        $this->kirim(['email' => 'nasabah.contoh.id', 'uraian' => ''])
            ->assertSeeInOrder(['id="email"', 'id="galat-email"', 'Email harus alamat email yang valid.'], false)
            ->assertSeeInOrder(['id="uraian"', 'id="galat-uraian"', 'Uraian wajib diisi.'], false)
            ->assertSee('value="nasabah.contoh.id"', false);
    }

    public function test_login_punya_tombol_tampilkan_sandi_dan_sandi_awalnya_tersembunyi(): void
    {
        $this->get('/login')
            ->assertSeeInOrder(['id="password"', 'type="password"', '<button type="button" id="lihat-sandi"', 'aria-label="Tampilkan kata sandi"'], false);
    }

    public function test_error_perpanjangan_tampil_di_bawah_kolom_dan_isian_tetap(): void
    {
        $this->kirim([])->assertSessionHasNoErrors();
        $layanan = Layanan::latest('id')->firstOrFail();

        $this->followingRedirects()->actingAs($this->akun('pic.klm1'))->from("/layanan/{$layanan->id}")
            ->post("/layanan/{$layanan->id}/perpanjang", ['tambahan_hk' => 3, 'alasan' => ''])
            ->assertSeeInOrder(['id="tambahan_hk"', 'value="3"', 'id="alasan-p"', 'id="galat-alasan-p"', 'Alasan wajib diisi.'], false)
            ->assertDontSee('id="galat-alasan-a"', false);
    }
}
