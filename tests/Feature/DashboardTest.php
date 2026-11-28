<?php

namespace Tests\Feature;

use App\Models\Konsumen;
use App\Models\Layanan;
use App\Models\Pengguna;
use App\Models\Perpanjangan;
use App\Support\Audit;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function akun(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    private function layanan(string $diterima, array $ubah = []): Layanan
    {
        Auth::setUser($this->akun('petugas1'));
        $pic = $this->akun('pic.klm1');

        return Audit::run(function () use ($diterima, $pic, $ubah) {
            $l = Layanan::create([
                'konsumen_id' => Konsumen::create(['nama' => 'Dummy', 'email' => 'd@contoh.id', 'telepon' => '0800'])->id,
                'kanal_id' => 1, 'kategori_id' => 1, 'jenis' => 'pengaduan', 'bentuk' => 'lisan', 'uraian' => 'uji',
                'diterima_pada' => $diterima, 'divisi_tujuan_id' => $pic->divisi_id, 'pic_id' => $pic->id,
                'dicatat_oleh' => auth()->id(), ...$ubah,
            ]);
            Audit::etl($l->id);

            return $l->refresh();
        });
    }

    private function selesaikan(Layanan $l, string $pada, string $username = 'pic.klm1'): void
    {
        Auth::setUser($this->akun($username));
        Audit::run(function () use ($l, $pada) {
            $l->forceFill(['status_kode' => 'SELESAI', 'hasil' => 'x', 'metode_penyampaian' => 'email', 'selesai_pada' => $pada])->save();
            Audit::etl($l->id);
        });
    }

    private function senin($t): string
    {
        return $t->copy()->startOfWeek(CarbonInterface::MONDAY)->toDateString();
    }

    /** A langsung hari ini; B lewat tenggat (+2 HK); C tepat; D (klm2) terlambat; E belum jatuh tempo. */
    private function skenario(): array
    {
        $awal = now()->subDays(40);
        $klm2 = $this->akun('pic.klm2');

        $a = $this->layanan(now()->format('Y-m-d H:i:s'), [
            'selesai_saat_diterima' => true, 'hasil' => 'x', 'metode_penyampaian' => 'telepon', 'pic_id' => null, 'divisi_tujuan_id' => null,
        ]);
        $b = $this->layanan($awal->format('Y-m-d H:i:s'));
        Auth::setUser($this->akun('pic.klm1'));
        Audit::run(function () use ($b) {
            Perpanjangan::create(['layanan_id' => $b->id, 'tambahan_hk' => 2, 'alasan' => 'menunggu survei', 'oleh' => auth()->id()]);
            Audit::etl($b->id);
        });
        $c = $this->layanan($awal->format('Y-m-d H:i:s'));
        $this->selesaikan($c, $awal->copy()->addDays(2)->format('Y-m-d H:i:s'));
        $d = $this->layanan($awal->format('Y-m-d H:i:s'), ['pic_id' => $klm2->id, 'divisi_tujuan_id' => $klm2->divisi_id]);
        $this->selesaikan($d, now()->subDays(2)->format('Y-m-d H:i:s'), 'pic.klm2');
        $e = $this->layanan(now()->format('Y-m-d H:i:s'));

        return compact('a', 'b', 'c', 'd', 'e');
    }

    public function test_ketepatan_mengikuti_aturan_sow(): void
    {
        ['a' => $a, 'b' => $b, 'c' => $c, 'd' => $d, 'e' => $e] = $this->skenario();
        $nilai = DB::table('mart_v_layanan')->pluck('tepat_dinilai', 'layanan_id')->map(fn ($v) => $v === null ? null : (int) $v);

        $this->assertSame([null, 0, 1, 0, null], [$nilai[$a->id], $nilai[$b->id], $nilai[$c->id], $nilai[$d->id], $nilai[$e->id]]);
        $this->assertNull(DB::table('mart_fact_layanan')->where('layanan_id', $a->id)->value('tepat_waktu'));

        $r = $this->actingAs($this->akun('pimpinan'))->get('/dashboard/tenggat?dari='.now()->subDays(60)->toDateString())->assertOk();
        $ringkas = $r->viewData('ringkas');
        $this->assertSame(['33.3', 1, 3], [(string) $ringkas->pct_tepat, (int) $ringkas->jml_tepat, (int) $ringkas->jml_dinilai]);

        $this->assertNull($a->refresh()->tepatWaktu());
        $this->get("/layanan/{$a->id}")->assertSee('Selesai saat diterima')->assertDontSee('Selesai tepat waktu');
    }

    public function test_fakta_penugasan_satu_baris_per_penugasan(): void
    {
        $l = $this->layanan(now()->format('Y-m-d H:i:s'));
        $lama = $this->akun('pic.klm1');
        $baru = $this->akun('pic.klm2');
        Auth::setUser($lama);
        Audit::run(function () use ($l, $baru) {
            $l->update(['pic_id' => $baru->id, 'divisi_tujuan_id' => $baru->divisi_id]);
            Audit::etl($l->id);
        }, 'Beban kerja');

        $baris = DB::table('mart_fact_penugasan')->where('layanan_id', $l->id)->orderBy('penugasan_id')->get();
        $this->assertSame([[null, $lama->id], [$lama->id, $baru->id]], $baris->map(fn ($r) => [$r->pic_lama === null ? null : (int) $r->pic_lama, (int) $r->pic_baru])->all());
        $this->assertSame(1, (int) DB::table('mart_fact_layanan')->where('layanan_id', $l->id)->value('jumlah_pengalihan'));
    }

    public function test_empat_halaman_dan_filter_terbawa(): void
    {
        $this->actingAs($this->akun('pimpinan'));
        foreach (['/dashboard', '/dashboard/kinerja', '/dashboard/status', '/dashboard/tenggat'] as $url) {
            $this->get($url.'?dari=2020-01-01&sampai=2020-01-31')->assertOk();
        }
        $this->get('/dashboard?divisi=1&kanal=2')->assertSee(route('dashboard.tenggat', ['divisi' => 1, 'kanal' => 2]));
        $this->get('/dashboard?dari=2026-02-01&sampai=2026-01-01')->assertSessionHasErrors('sampai');
    }

    public function test_volume_tren_mingguan_dan_kategori(): void
    {
        $this->skenario();
        $r = $this->actingAs($this->akun('pimpinan'))->get('/dashboard')->assertOk();
        $tren = $r->viewData('trenMasuk');

        $this->assertCount(13, $tren);
        $this->assertSame(3, $tren[$this->senin(now()->subDays(40))]);
        $this->assertSame(2, $tren[$this->senin(now())]);
        $this->assertSame(5, array_sum($tren));
        $this->assertSame(5, (int) $r->viewData('perKategori')->firstWhere('nama', 'Klaim')->n);

        $this->get('/dashboard?dari='.now()->subYear()->toDateString())->assertOk();
    }

    public function test_kinerja_per_pic_dan_divisi(): void
    {
        ['e' => $e] = $this->skenario();
        $klm1 = $this->akun('pic.klm1');
        $klm2 = $this->akun('pic.klm2');
        Auth::setUser($klm1);
        Audit::run(function () use ($e, $klm2) {
            $e->update(['pic_id' => $klm2->id, 'divisi_tujuan_id' => $klm2->divisi_id]);
            Audit::etl($e->id);
        }, 'Beban kerja');

        $r = $this->actingAs($this->akun('pimpinan'))->get('/dashboard/kinerja?dari='.now()->subDays(60)->toDateString())->assertOk();
        $pic = $r->viewData('perPic')->keyBy('nama');
        $baris = fn ($p) => [(int) $p->aktif, (int) $p->selesai, (int) $p->jml_tepat, (int) $p->jml_dinilai, (int) $p->pengalihan];

        $this->assertSame([1, 1, 1, 2, 1], $baris($pic['PIC Klaim Satu']));
        $this->assertSame([1, 1, 0, 1, 0], $baris($pic['PIC Klaim Dua']));
        $this->assertSame('Divisi Klaim', $pic['PIC Klaim Satu']->divisi);
        $this->assertNotNull($pic['PIC Klaim Satu']->rata_hk);
        $klaim = $r->viewData('perDivisi')->firstWhere('nama', 'Divisi Klaim');
        $this->assertSame([4, 1], [(int) $klaim->aktif + (int) $klaim->selesai, (int) $klaim->pengalihan]);
        $r->assertSee('50% (1 dari 2)');
    }

    public function test_pelacakan_status(): void
    {
        $this->skenario();
        $dari = now()->subDays(60)->toDateString();
        $r = $this->actingAs($this->akun('pimpinan'))->get("/dashboard/status?dari={$dari}")->assertOk();

        $this->assertSame(['0–5 HK' => 1, '6–10 HK' => 0, '11–20 HK' => 0, '> 20 HK' => 1], $r->viewData('durasi'));
        $this->assertGreaterThan(0, $r->viewData('tahap')['MENUNGGU']);
        $selesai = $r->viewData('trenSelesai');
        $this->assertSame(1, $selesai[$this->senin(now()->subDays(38))]);
        $this->assertSame(3, array_sum($selesai));
        $r->assertSee('tanggal selesai');

        $lain = $this->get("/dashboard/status?dari={$dari}&divisi=".$this->akun('pic.pms1')->divisi_id);
        $this->assertSame(0, array_sum($lain->viewData('durasi')));
        $this->assertSame([], $lain->viewData('tahap'));
    }

    public function test_kepatuhan_tenggat(): void
    {
        ['b' => $b] = $this->skenario();
        $dari = now()->subDays(60)->toDateString();
        $r = $this->actingAs($this->akun('pimpinan'))->get("/dashboard/tenggat?dari={$dari}")->assertOk();
        $tren = $r->viewData('trenTepat');

        $this->assertSame(['tepat' => 1, 'dinilai' => 3], $tren[$this->senin(now()->subDays(40))]);
        $this->assertSame(['tepat' => 0, 'dinilai' => 0], $tren[$this->senin(now())]);
        $r->assertSee('33% (1 dari 3)');
        $this->assertSame(['PIC Klaim Satu', 'PIC Klaim Dua'], $r->viewData('tepatPer')['pic']->sortByDesc('pct_tepat')->pluck('nama')->values()->all());
        $this->assertSame([1, 2], [$r->viewData('perpanjangan')->jumlah, (int) $r->viewData('perpanjangan')->total_hk]);
        $r->assertSee('menunggu survei')->assertSee($b->nomor);
        $this->assertSame([$b->nomor], $r->viewData('tenggat')->pluck('nomor')->all());

        $lain = $this->get("/dashboard/tenggat?dari={$dari}&divisi=".$this->akun('pic.pms1')->divisi_id);
        $this->assertSame(0, $lain->viewData('perpanjangan')->jumlah);
        $lain->assertDontSee('0% (0 dari 0)');
    }

    public function test_filter_divisi_kinerja_dengan_pengalihan_lintas_divisi(): void
    {
        $pms = $this->akun('pic.pms1');
        $klm = $this->akun('pic.klm1');
        $l = $this->layanan(now()->format('Y-m-d H:i:s'), ['pic_id' => $pms->id, 'divisi_tujuan_id' => $pms->divisi_id]);
        Auth::setUser($pms);
        Audit::run(function () use ($l, $klm) {
            $l->update(['pic_id' => $klm->id, 'divisi_tujuan_id' => $klm->divisi_id]);
            Audit::etl($l->id);
        }, 'Salah divisi');
        $this->actingAs($this->akun('pimpinan'));

        $klaim = $this->get('/dashboard/kinerja?divisi='.$klm->divisi_id)->assertOk();
        $this->assertSame(['Divisi Klaim'], $klaim->viewData('perDivisi')->pluck('nama')->all());
        $this->assertSame(['PIC Klaim Satu'], $klaim->viewData('perPic')->pluck('nama')->all());

        $pemasaran = $this->get('/dashboard/kinerja?divisi='.$pms->divisi_id)->assertOk();
        $this->assertSame([['Divisi Pemasaran', 1]], $pemasaran->viewData('perDivisi')->map(fn ($r) => [$r->nama, (int) $r->pengalihan])->all());
        $this->assertSame([['PIC Pemasaran', 1]], $pemasaran->viewData('perPic')->map(fn ($r) => [$r->nama, (int) $r->pengalihan])->all());
    }

    public function test_periode_di_luar_kalender_ditolak(): void
    {
        $this->actingAs($this->akun('pimpinan'));
        $this->get('/dashboard?dari=0202-01-01')->assertSessionHasErrors('dari');
        $this->get('/dashboard/tenggat?sampai=2099-01-01')->assertSessionHasErrors('sampai');
    }
}
