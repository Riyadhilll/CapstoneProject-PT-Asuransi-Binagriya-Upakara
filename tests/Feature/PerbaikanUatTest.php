<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Layanan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PerbaikanUatTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const PESAN_PIC = 'PIC tidak sesuai dengan divisi tujuan.';

    private function akun(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    private function kirim(array $ubah = [])
    {
        $pic = $this->akun('pic.klm1');

        return $this->actingAs($this->akun('petugas1'))->from('/layanan/baru')->post('/layanan', [
            'nama' => 'Nasabah Uji', 'email' => 'nasabah@contoh.id', 'telepon' => '081234567890',
            'kanal_id' => 1, 'kategori_id' => 1, 'jenis' => 'pengaduan', 'bentuk' => 'lisan',
            'uraian' => 'Klaim belum dibayar', 'diterima_pada' => now()->subHour()->format('Y-m-d\TH:i'),
            'divisi_tujuan_id' => $pic->divisi_id, 'pic_id' => $pic->id, ...$ubah,
        ]);
    }

    private function catat(array $ubah = []): Layanan
    {
        $this->kirim($ubah)->assertRedirect()->assertSessionHasNoErrors();

        return Layanan::latest('id')->firstOrFail();
    }

    public function test_perpanjangan_layanan_lisan_ditolak(): void
    {
        $lisan = $this->catat();
        $tertulis = $this->catat(['bentuk' => 'tertulis', 'tgl_dokumen_lengkap' => today()->toDateString()]);

        $this->actingAs($this->akun('pic.klm1'));
        $this->get("/layanan/{$lisan->id}")->assertOk()->assertDontSee('Catat Perpanjangan');
        $this->get("/layanan/{$tertulis->id}")->assertOk()->assertSee('Catat Perpanjangan')->assertSee('max="10"', false);

        $this->post("/layanan/{$lisan->id}/perpanjang", ['tambahan_hk' => 2, 'alasan' => 'x'])
            ->assertSessionHasErrors(['db' => 'Perpanjangan hanya berlaku untuk layanan tertulis.']);
        $this->assertSame(0, $lisan->perpanjangan()->count());
    }

    public function test_divisi_nonaktif_ditolak_saat_mencatat_dan_mengalihkan(): void
    {
        $layanan = $this->catat();
        $klm2 = $this->akun('pic.klm2');
        Divisi::where('id', $klm2->divisi_id)->update(['aktif' => false]);

        $this->kirim()->assertSessionHasErrors('divisi_tujuan_id');
        $this->assertSame(1, Layanan::count());

        $this->actingAs($this->akun('pic.klm1'))->post("/layanan/{$layanan->id}/alihkan", [
            'divisi_tujuan_id' => $klm2->divisi_id, 'pic_id' => $klm2->id, 'alasan' => 'x',
        ])->assertSessionHasErrors('divisi_tujuan_id');
        $this->assertNotSame($klm2->id, $layanan->refresh()->pic_id);
    }

    public function test_metode_email_ditolak_jika_nasabah_tanpa_email(): void
    {
        $galat = ['metode_penyampaian' => 'Nasabah tidak memiliki email. Pilih metode penyampaian lain.'];
        $langsung = ['email' => '', 'selesai_saat_diterima' => '1', 'hasil' => 'x', 'metode_penyampaian' => 'email'];
        $this->kirim($langsung)->assertSessionHasErrors($galat);
        $this->assertSame(0, Layanan::count());
        $this->catat(['metode_penyampaian' => 'telepon'] + $langsung);

        $layanan = $this->catat(['email' => '']);
        $denganEmail = $this->catat();
        $this->actingAs($this->akun('pic.klm1'));
        $this->get("/layanan/{$layanan->id}")->assertSee('value="telepon"', false)->assertDontSee('value="email"', false);
        $this->get("/layanan/{$denganEmail->id}")->assertSee('value="email"', false);

        $this->post("/layanan/{$layanan->id}/status", ['status_kode' => 'SELESAI', 'hasil' => 'x', 'metode_penyampaian' => 'email'])
            ->assertSessionHasErrors($galat);
        $this->assertSame('MENUNGGU', $layanan->refresh()->status_kode);
    }

    public function test_pilihan_yang_dikirim_sebagai_array_ditolak_tanpa_error_500(): void
    {
        $pic = $this->akun('pic.klm1');
        foreach (['kanal_id' => [1], 'kategori_id' => [1], 'divisi_tujuan_id' => [[$pic->divisi_id]], 'pic_id' => [$pic->id]] as $kolom => $nilai) {
            $this->kirim([$kolom => $nilai])->assertRedirect('/layanan/baru')->assertSessionHasErrors($kolom);
        }
        $this->assertSame(0, Layanan::count());

        $layanan = $this->catat();
        $klm2 = $this->akun('pic.klm2');
        foreach (['divisi_tujuan_id' => [$klm2->divisi_id], 'pic_id' => [$klm2->id]] as $kolom => $nilai) {
            $this->actingAs($pic)->post("/layanan/{$layanan->id}/alihkan", ['divisi_tujuan_id' => $klm2->divisi_id, 'pic_id' => $klm2->id, 'alasan' => 'x', $kolom => $nilai])
                ->assertRedirect()->assertSessionHasErrors($kolom);
        }
        $this->assertSame($pic->id, $layanan->refresh()->pic_id);
    }

    public function test_tanggal_dan_divisi_yang_dikirim_sebagai_array_ditolak_dan_formulir_tetap_terbuka(): void
    {
        $this->followingRedirects();
        $this->kirim(['diterima_pada' => ['x']])->assertOk()->assertSee('Waktu diterima wajib diisi.');
        $this->assertSame(0, Layanan::count());

        $this->actingAs($this->akun('admin'));
        $this->followingRedirects()->from('/pengaturan/akun')->post('/pengaturan/akun', [
            'nama' => 'PIC Uji', 'username' => 'pic.uji', 'email' => 'pic.uji@contoh.id', 'password' => 'password123', 'peran' => 'pic', 'divisi_id' => [1],
        ])->assertOk()->assertSee('Divisi id harus bilangan bulat.');
        $this->assertDatabaseMissing('pengguna', ['username' => 'pic.uji']);

        $this->followingRedirects()->from('/pengaturan/referensi?tab=kategori')->post('/pengaturan/referensi/kategori', ['kode' => 'UJI', 'nama' => 'Kategori Uji', 'divisi_usulan_id' => [1]])
            ->assertOk()->assertSee('harus bilangan bulat.');
        $this->assertDatabaseMissing('kategori', ['nama' => 'Kategori Uji']);
    }

    public function test_pertanyaan_tertulis_boleh_diperpanjang(): void
    {
        $layanan = $this->catat(['jenis' => 'pertanyaan', 'bentuk' => 'tertulis', 'tgl_dokumen_lengkap' => today()->toDateString()]);

        $this->actingAs($this->akun('pic.klm1'))->post("/layanan/{$layanan->id}/perpanjang", ['tambahan_hk' => 2, 'alasan' => 'x'])->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $layanan->perpanjangan()->sum('tambahan_hk'));
    }

    public function test_divisi_tujuan_hanya_yang_punya_pic_aktif(): void
    {
        $tujuan = fn ($res) => $res->assertOk()->viewData('divisiTujuanList')->pluck('kode')->sort()->values()->all();
        $layanan = $this->catat();

        $this->actingAs($this->akun('petugas1'));
        $form = $this->get('/layanan/baru')->assertDontSee('Divisi Teknologi Informasi');
        $this->assertSame(['CAB', 'KLM', 'KPM', 'PMS'], $tujuan($form));

        $this->akun('pic.cab1')->update(['aktif' => false]);
        $this->assertSame(['KLM', 'KPM', 'PMS'], $tujuan($this->get('/layanan/baru')->assertDontSee('Kantor Cabang')));
        $this->get('/layanan')->assertSee('Kantor Cabang')->assertSee('Divisi Teknologi Informasi');

        $this->actingAs($this->akun('pic.klm1'))->get("/layanan/{$layanan->id}")->assertOk()
            ->assertDontSee('Kantor Cabang')->assertSee('Kantor Pemasaran');
    }

    public function test_layanan_bisa_dikirim_ke_kantor_cabang_dan_kantor_pemasaran(): void
    {
        foreach (['pic.cab1' => 'Kantor Cabang', 'pic.kpm1' => 'Kantor Pemasaran'] as $username => $divisi) {
            $pic = $this->akun($username);
            $layanan = $this->catat(['divisi_tujuan_id' => $pic->divisi_id, 'pic_id' => $pic->id]);
            $this->assertSame([$divisi, $pic->id], [$layanan->divisiTujuan->nama, $layanan->pic_id]);
        }
    }

    public function test_pic_tidak_sesuai_ditolak_saat_mencatat(): void
    {
        $klm1 = $this->akun('pic.klm1');
        $pimpinan = $this->akun('pimpinan');
        $pimpinan->update(['divisi_id' => $klm1->divisi_id]);
        $nonaktif = $this->akun('pic.klm2');
        $nonaktif->update(['aktif' => false]);

        foreach ([$this->akun('pic.pms1'), $pimpinan, $nonaktif] as $p) {
            $this->kirim(['divisi_tujuan_id' => $klm1->divisi_id, 'pic_id' => $p->id])->assertSessionHasErrors(['pic_id' => self::PESAN_PIC]);
        }
        $this->assertSame(0, Layanan::count());
    }

    public function test_pengalihan_ke_pic_divisi_lain_ditolak(): void
    {
        $layanan = $this->catat();
        $klm1 = $this->akun('pic.klm1');

        $this->actingAs($klm1)->post("/layanan/{$layanan->id}/alihkan", [
            'divisi_tujuan_id' => $klm1->divisi_id, 'pic_id' => $this->akun('pic.pms1')->id, 'alasan' => 'Cuti',
        ])->assertSessionHasErrors(['pic_id' => self::PESAN_PIC]);
        $this->assertSame($klm1->id, $layanan->refresh()->pic_id);
    }

    public function test_layanan_tanpa_email_tersimpan_dan_tidak_dikabari(): void
    {
        Mail::fake();
        $layanan = $this->catat(['email' => '']);

        $this->assertNull($layanan->konsumen->email);
        $this->actingAs($this->akun('pic.klm1'))->post("/layanan/{$layanan->id}/status", ['status_kode' => 'PROSES', 'catatan' => 'Mulai'])->assertSessionHasNoErrors();
        Mail::assertNothingSent();

        foreach (['', '/ringkasan'] as $halaman) {
            $this->get("/layanan/{$layanan->id}{$halaman}")->assertOk()->assertSeeInOrder(['>Email</dt>', 'Tidak ada</dd>', '>Telepon</dt>'], false);
        }
        $this->actingAs($this->akun('petugas1'))->get('/layanan/baru')->assertSee('Email (opsional)')
            ->assertSee('Kosongkan jika nasabah tidak memiliki email. Tanpa email, nasabah tidak menerima notifikasi perkembangan layanan.');
    }

    public function test_email_salah_format_tetap_ditolak(): void
    {
        $this->kirim(['email' => 'bukan-email'])->assertSessionHasErrors('email');
        $this->assertSame(0, Layanan::count());
    }

    public function test_migration_email_opsional_tidak_mengubah_data_lama(): void
    {
        $lama = $this->catat()->konsumen;
        $migration = require database_path('migrations/2027_01_01_000000_email_konsumen_opsional.php');

        $migration->down();
        $this->assertSame('NO', DB::selectOne("SHOW COLUMNS FROM konsumen LIKE 'email'")->Null);
        $migration->up();
        $this->assertSame('YES', DB::selectOne("SHOW COLUMNS FROM konsumen LIKE 'email'")->Null);
        $this->assertSame('nasabah@contoh.id', $lama->refresh()->email);
    }

    /** Setiap potongan harus ada di atribut konfirmasi halaman; {kolom} diisi JavaScript dari isian formulir. */
    private function assertKonfirmasi(string $url, array $atribut): void
    {
        $res = $this->get($url)->assertOk()->assertSee('id="dialog-konfirmasi" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi"', false);
        foreach ($atribut as $nama => $nilai) {
            foreach ((array) $nilai as $v) {
                $res->assertSee('data-'.$nama.'="'.e($v).'"', false);
            }
        }
    }

    public function test_formulir_layanan_memuat_konfirmasi(): void
    {
        $layanan = $this->catat(['bentuk' => 'tertulis', 'tgl_dokumen_lengkap' => today()->toDateString()]);
        $this->assertKonfirmasi('/layanan/baru', ['konfirmasi' => 'Simpan layanan ini?', 'tombol' => 'Ya, Simpan']);

        $this->actingAs($this->akun('pic.klm1'));
        $this->assertKonfirmasi("/layanan/{$layanan->id}", [
            'konfirmasi' => ['Ubah status menjadi Dalam Proses?', 'Tandai layanan sebagai selesai?', 'Alihkan layanan ke {pic_id}?', 'Perpanjang tenggat {tambahan_hk} hari kerja?'],
            'isi' => [
                'Nasabah akan menerima email pemberitahuan jika emailnya tercatat.',
                'Status tidak dapat diubah lagi setelah selesai. Hasil penanganan akan dikirim ke email nasabah jika emailnya tercatat.',
                'Layanan akan berpindah ke {divisi_tujuan_id} dan tidak lagi tampil di Tugas Saya Anda.',
                'Perpanjangan hanya untuk layanan tertulis dan paling lama 10 hari kerja. Nasabah akan menerima email pemberitahuan jika emailnya tercatat.',
            ],
            'tombol' => ['Ya, Ubah Status', 'Ya, Selesaikan', 'Ya, Alihkan', 'Ya, Perpanjang'],
        ]);
    }

    public function test_formulir_admin_memuat_konfirmasi(): void
    {
        $this->actingAs($this->akun('admin'));
        $klm1 = $this->akun('pic.klm1');
        $nonaktifAkun = ['nonaktif-konfirmasi' => 'Nonaktifkan akun {nama}?', 'nonaktif-isi' => 'Pengguna tidak dapat login sampai akunnya diaktifkan kembali.'];

        $this->assertKonfirmasi('/pengaturan/akun', ['konfirmasi' => 'Tambah akun {nama}?', 'tombol' => 'Ya, Tambah']);
        $this->assertKonfirmasi("/pengaturan/akun?ubah={$klm1->id}", ['konfirmasi' => 'Simpan perubahan akun {nama}?', 'tombol' => 'Ya, Simpan', ...$nonaktifAkun]);

        $this->assertKonfirmasi('/pengaturan/referensi?tab=kanal', [
            'konfirmasi' => 'Tambah kanal "{nama}"?', 'isi' => 'Data ini langsung tersedia di formulir Catat Pertanyaan atau Pengaduan.', 'tombol' => 'Ya, Tambah',
        ]);
        $this->assertKonfirmasi('/pengaturan/referensi?tab=divisi', ['konfirmasi' => 'Tambah divisi "{nama}"?', 'isi' => 'Divisi muncul di formulir setelah memiliki akun PIC yang aktif.']);
        $this->assertKonfirmasi('/pengaturan/referensi?tab=kanal&ubah=1', [
            'konfirmasi' => 'Simpan perubahan kanal "{nama}"?', 'isi' => 'Data mart akan diperbarui otomatis.', 'tombol' => 'Ya, Simpan',
            'nonaktif-konfirmasi' => 'Nonaktifkan kanal "{nama}"?', 'nonaktif-isi' => 'Data ini tidak lagi muncul di formulir. Layanan lama yang memakainya tetap tersimpan.',
        ]);
        $this->assertKonfirmasi('/pengaturan/referensi?tab=status&ubah=PROSES', ['konfirmasi' => 'Simpan perubahan status "{nama}"?']);

        $this->post('/pengaturan/referensi/libur', ['tanggal' => '2027-03-10', 'nama' => 'Libur uji'])->assertSessionHasNoErrors();
        $ulang = 'Tenggat layanan yang masih berjalan akan dihitung ulang.';
        $this->assertKonfirmasi('/pengaturan/referensi?tab=libur', [
            'konfirmasi' => ['Tambah hari libur {tanggal}?', 'Hapus hari libur 10-03-2027?'], 'isi' => $ulang, 'tombol' => ['Ya, Tambah', 'Ya, Hapus'], 'bahaya' => '1',
        ]);
        $this->get('/pengaturan/referensi?tab=libur')->assertDontSee('confirm(', false);
        $this->assertKonfirmasi('/pengaturan/referensi?tab=libur&ubah=2027-03-10', ['konfirmasi' => 'Simpan perubahan hari libur "{nama}"?', 'isi' => $ulang]);

        // Yang sudah nonaktif tidak bisa "dinonaktifkan" lagi.
        $klm1->update(['aktif' => false]);
        $this->get("/pengaturan/akun?ubah={$klm1->id}")->assertOk()->assertDontSee('data-nonaktif-konfirmasi=', false);
    }
}
