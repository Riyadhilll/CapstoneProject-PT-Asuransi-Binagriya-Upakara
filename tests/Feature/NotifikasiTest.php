<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\Pengguna;
use App\Models\RiwayatLayanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function akun(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    private function catatUntuk(Pengguna $pic, string $namaKonsumen = 'Nasabah Uji', string $petugas = 'petugas1'): Layanan
    {
        $this->actingAs($this->akun($petugas))->post('/layanan', [
            'nama' => $namaKonsumen, 'email' => 'nasabah@contoh.id', 'telepon' => '081234567890',
            'kanal_id' => 1, 'kategori_id' => 1, 'jenis' => 'pengaduan', 'bentuk' => 'tertulis', 'tgl_dokumen_lengkap' => today()->toDateString(),
            'uraian' => 'Uji notifikasi riwayat', 'diterima_pada' => now()->subHour()->format('Y-m-d\TH:i'),
            'divisi_tujuan_id' => $pic->divisi_id, 'pic_id' => $pic->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Layanan::latest('id')->firstOrFail();
    }

    /** Jenis riwayat yang menjadi notifikasi bagi pengguna, urut dari yang lama. */
    private function jenisNotifikasi(Pengguna $u): array
    {
        return RiwayatLayanan::query()->untukPengguna($u)->orderBy('id')->pluck('jenis')->all();
    }

    private function tangani(Layanan $layanan): void
    {
        $picBaru = $this->akun('pic.klm2');
        $this->actingAs($this->akun('pic.klm1'));
        $this->post("/layanan/{$layanan->id}/status", ['status_kode' => 'PROSES', 'catatan' => 'Sedang ditindaklanjuti'])->assertSessionHasNoErrors();
        $this->post("/layanan/{$layanan->id}/perpanjang", ['tambahan_hk' => 2, 'alasan' => 'Menunggu survei'])->assertSessionHasNoErrors();
        $this->post("/layanan/{$layanan->id}/alihkan", ['divisi_tujuan_id' => $picBaru->divisi_id, 'pic_id' => $picBaru->id, 'alasan' => 'Cuti'])->assertSessionHasNoErrors();
    }

    public function test_petugas_menerima_status_perpanjangan_dan_pengalihan_untuk_layanan_yang_ia_catat(): void
    {
        $layanan = $this->catatUntuk($this->akun('pic.klm1'), 'Budi Santoso');
        $this->tangani($layanan);

        $petugas = $this->akun('petugas1');
        $this->assertSame(['status', 'perpanjangan', 'penugasan'], $this->jenisNotifikasi($petugas));

        $this->actingAs($petugas)->get('/notifikasi')->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Status diubah: Menunggu Penanganan → Dalam Proses')
            ->assertSee('Tenggat penyelesaian diperpanjang')
            ->assertSee('PIC dialihkan: PIC Klaim Satu → PIC Klaim Dua')
            ->assertSee('Belum Dibaca (3)');
    }

    public function test_petugas_tidak_menerima_notifikasi_layanan_yang_dicatat_petugas_lain(): void
    {
        $this->akun('petugas1')->replicate()->fill(['nama' => 'Petugas Dua', 'username' => 'petugas2', 'email' => 'petugas2@contoh.id'])->save();
        $layanan = $this->catatUntuk($this->akun('pic.klm1'), 'Siti Rahma', 'petugas2');
        $this->tangani($layanan);

        $this->assertSame([], $this->jenisNotifikasi($this->akun('petugas1')));
        $this->assertSame(['status', 'perpanjangan', 'penugasan'], $this->jenisNotifikasi($this->akun('petugas2')));
        $this->actingAs($this->akun('petugas1'))->get('/notifikasi')->assertOk()->assertDontSee('Siti Rahma');
    }

    public function test_pic_menerima_penugasan_baru_dan_pengalihan_kepadanya_berdasarkan_pic_baru(): void
    {
        $pic1 = $this->akun('pic.klm1');
        $pic2 = $this->akun('pic.klm2');
        $layanan = $this->catatUntuk($pic1, 'Andi Wijaya');
        $this->tangani($layanan);

        // PIC lama tetap menyimpan notifikasi penugasannya walau layanan sudah dialihkan.
        $this->assertSame(['dibuat'], $this->jenisNotifikasi($pic1));
        // PIC baru hanya menerima pengalihan kepadanya, bukan riwayat sebelum ia ditugaskan.
        $this->assertSame(['penugasan'], $this->jenisNotifikasi($pic2));
        $this->assertSame([], $this->jenisNotifikasi($this->akun('pic.pms1')));

        $this->actingAs($pic1)->get('/notifikasi')->assertOk()->assertSee('Andi Wijaya')
            ->assertSee('Layanan baru ditugaskan kepada Anda')->assertDontSee('Layanan baru dicatat');
        $this->actingAs($pic2)->get('/notifikasi')->assertOk()
            ->assertSee('Layanan dialihkan kepada Anda')->assertDontSee('PIC dialihkan:')->assertDontSee('Layanan baru');
    }

    public function test_kalimat_notifikasi_pic_hanya_di_lonceng_dan_halaman_notifikasi(): void
    {
        $layanan = $this->catatUntuk($this->akun('pic.klm1'), 'Andi Wijaya');
        $this->tangani($layanan);
        $pic2 = $this->akun('pic.klm2');

        // Panel lonceng (di halaman Tugas Saya) memakai kalimat untuk PIC.
        $this->actingAs($pic2)->get('/tugas')->assertOk()->assertSeeInOrder(['id="panel-notif"', 'Layanan dialihkan kepada Anda', 'Lihat semua notifikasi'], false);

        // Riwayat di halaman detail dan ringkasan tetap memakai teks lama.
        $teksLama = [
            "/layanan/{$layanan->id}" => ['Layanan dicatat melalui kanal', 'PIC dialihkan: PIC Klaim Satu &rarr; PIC Klaim Dua'],
            "/layanan/{$layanan->id}/ringkasan" => ['Layanan baru dicatat', 'PIC dialihkan: PIC Klaim Satu → PIC Klaim Dua'],
        ];
        foreach ($teksLama as $url => [$dibuat, $dialihkan]) {
            $isi = $this->get($url)->assertOk()->assertSee($dibuat, false)->assertSee($dialihkan, false)->getContent();
            $this->assertStringNotContainsString('kepada Anda', substr($isi, strpos($isi, '</header>')), $url);
        }

        // Petugas tetap melihat kalimat riwayat seperti biasa.
        $this->actingAs($this->akun('petugas1'))->get('/notifikasi')->assertOk()
            ->assertSee('PIC dialihkan: PIC Klaim Satu → PIC Klaim Dua')->assertDontSee('kepada Anda');
    }

    public function test_tindakan_sendiri_tidak_menjadi_notifikasi(): void
    {
        $layanan = $this->catatUntuk($this->akun('pic.klm1'));
        $this->tangani($layanan);

        foreach (['petugas1', 'pic.klm1', 'pic.klm2'] as $username) {
            $u = $this->akun($username);
            $this->assertFalse(RiwayatLayanan::query()->untukPengguna($u)->where('oleh', $u->id)->exists(), $username);
        }
        // pic.klm1 sendiri yang mengubah status, memperpanjang, dan mengalihkan: tidak satu pun jadi notifikasinya.
        $this->assertNotContains('status', $this->jenisNotifikasi($this->akun('pic.klm1')));
    }

    public function test_pimpinan_dan_admin_tidak_punya_lonceng_menu_maupun_rute_notifikasi(): void
    {
        $layanan = $this->catatUntuk($this->akun('pic.klm1'));
        $riwayat = $layanan->riwayat()->firstOrFail();

        foreach (['pimpinan' => '/dashboard', 'admin' => '/pengaturan/akun'] as $username => $beranda) {
            $u = $this->akun($username);
            $this->assertSame([], $this->jenisNotifikasi($u));
            $this->actingAs($u)->get($beranda)->assertOk()
                ->assertDontSee('id="tombol-notif"', false)
                ->assertDontSee('href="'.route('notifikasi.index').'"', false);
            $this->get('/notifikasi')->assertForbidden();
            $this->get("/notifikasi/{$riwayat->id}/baca")->assertForbidden();
            $this->post('/notifikasi/baca-semua')->assertForbidden();
        }
    }

    public function test_judul_notifikasi_dan_label_peran_petugas(): void
    {
        $this->actingAs($this->akun('petugas1'))->get('/notifikasi')->assertOk()
            ->assertSee('<title>Notifikasi · Binagriya</title>', false)
            ->assertSee('id="tombol-notif"', false)
            ->assertSee('Petugas Pemasaran')
            ->assertDontSee('Notifikasi Nasabah')
            ->assertDontSee('Petugas Pelayanan');
    }

    public function test_tandai_satu_dan_semua_notifikasi_dibaca(): void
    {
        $layanan = $this->catatUntuk($this->akun('pic.klm1'), 'Andi Wijaya');
        $this->tangani($layanan);
        $petugas = $this->akun('petugas1');
        $riwayat = RiwayatLayanan::query()->untukPengguna($petugas)->orderBy('id')->firstOrFail();

        $this->actingAs($petugas)->get("/notifikasi/{$riwayat->id}/baca")->assertRedirect("/layanan/{$layanan->id}");
        $this->assertDatabaseHas('notifikasi_dibaca', ['pengguna_id' => $petugas->id, 'riwayat_layanan_id' => $riwayat->id]);
        $this->get('/notifikasi?filter=belum')->assertOk()->assertSee('Belum Dibaca (2)');

        $this->post('/notifikasi/baca-semua')->assertRedirect();
        $this->get('/notifikasi?filter=belum')->assertOk()->assertSee('Belum Dibaca (0)');
    }

    public function test_notifikasi_milik_orang_lain_tidak_bisa_dibuka_dan_pic_lama_diarahkan_kembali(): void
    {
        $layanan = $this->catatUntuk($this->akun('pic.klm1'));
        $dibuat = $layanan->riwayat()->where('jenis', 'dibuat')->firstOrFail();

        $this->actingAs($this->akun('pic.pms1'))->get("/notifikasi/{$dibuat->id}/baca")->assertForbidden();

        $this->tangani($layanan);
        // Layanan sudah dialihkan: PIC lama boleh menandai notifikasinya dibaca, tetapi tidak dibawa ke detail yang tak lagi bisa ia buka.
        $this->actingAs($this->akun('pic.klm1'))->get("/notifikasi/{$dibuat->id}/baca")
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('pesan', "Layanan {$layanan->nomor} sudah dialihkan ke PIC lain.");
    }
}
