<?php

namespace App\Http\Controllers;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Dashboard SOW B.8: empat halaman, semuanya membaca data mart.
class DashboardController extends Controller
{
    // Indikator B.8 per kelompok; tepat_dinilai mengikuti aturan 3-4, rata-rata lama mengikuti aturan 1.
    private const METRIK = "count(*) as jumlah,
        sum(f.status_kode <> 'SELESAI') as aktif,
        sum(f.status_kode = 'SELESAI') as selesai,
        round(avg(case when f.status_kode = 'SELESAI' and not f.selesai_saat_diterima then f.lama_hk end), 1) as rata_hk,
        sum(f.tepat_dinilai) as jml_tepat,
        count(f.tepat_dinilai) as jml_dinilai,
        round(100 * avg(f.tepat_dinilai), 1) as pct_tepat";

    public function volume(Request $request): View
    {
        $f = $this->saring($request);

        return $this->tampil('volume', $f, [
            'ringkas' => $this->fakta($f)->selectRaw('count(*) as masuk, round(100 * avg(f.selesai_saat_diterima), 1) as pct_langsung')->first(),
            'perKanal' => $this->fakta($f)->join('mart_dim_kanal as k', 'k.kanal_id', '=', 'f.kanal_id')
                ->groupBy('k.kanal_id', 'k.nama')->selectRaw('k.nama, count(*) as n')->orderByDesc('n')->get(),
            'perJenis' => $this->fakta($f)->groupBy('f.jenis')->selectRaw('f.jenis, count(*) as n')->orderByDesc('n')->pluck('n', 'jenis'),
            'perKategori' => $this->fakta($f)->join('mart_dim_kategori as k', 'k.kategori_id', '=', 'f.kategori_id')
                ->groupBy('k.kategori_id', 'k.nama')->selectRaw('k.nama, count(*) as n')->orderByDesc('n')->get(),
            'minggu' => $this->mingguan($f),
            'trenMasuk' => $this->perMinggu($f, $this->fakta($f), 'minggu_diterima'),
        ]);
    }

    public function kinerja(Request $request): View
    {
        $f = $this->saring($request);

        return $this->tampil('kinerja', $f, [
            'ringkas' => $this->fakta($f)->selectRaw('round(avg(case when not f.selesai_saat_diterima then f.lama_hk end), 1) as rata_hk')->first(),
            'perDivisi' => $this->rekapKinerja($f, DB::table('mart_dim_divisi as x'), 'divisi_id', 'divisi_id', 'divisi_lama'),
            'perPic' => $this->rekapKinerja($f, DB::table('mart_dim_pic as x')->leftJoin('mart_dim_divisi as d', 'd.divisi_id', '=', 'x.divisi_id'), 'pic_id', 'pic_id', 'pic_lama', ['d.nama as divisi']),
        ]);
    }

    public function status(Request $request): View
    {
        $f = $this->saring($request);

        return $this->tampil('status', $f, [
            'ringkas' => $this->fakta($f)->selectRaw("
                count(*) as masuk,
                sum(f.status_kode = 'MENUNGGU') as menunggu,
                sum(f.status_kode = 'PROSES') as proses,
                sum(f.status_kode = 'SELESAI') as selesai")->first(),
            'durasi' => $this->durasiBelumSelesai($f),
            'tahap' => DB::table('mart_fact_status_tahap as s')
                ->joinSub($this->fakta($f)->select('f.layanan_id'), 'l', 'l.layanan_id', '=', 's.layanan_id')
                ->join('mart_dim_status as st', 'st.status_kode', '=', 's.status_kode')
                ->whereNotNull('s.keluar_pada')
                ->groupBy('s.status_kode', 'st.urutan')->orderBy('st.urutan')
                ->selectRaw('s.status_kode, round(avg(s.durasi_jam), 1) as jam')
                ->pluck('jam', 'status_kode')->map(fn ($v) => (float) $v)->all(),
            'namaStatus' => DB::table('mart_dim_status')->pluck('nama', 'status_kode'),
            'minggu' => $this->mingguan($f),
            'trenMasuk' => $this->perMinggu($f, $this->fakta($f), 'minggu_diterima'),
            // R3: seri selesai disaring berdasarkan tanggal selesai di dalam periode.
            'trenSelesai' => $this->perMinggu($f, $this->fakta($f, 'tgl_selesai'), 'minggu_selesai'),
        ]);
    }

    public function tenggat(Request $request): View
    {
        $f = $this->saring($request, ['q' => 'nullable|string|max:20']);
        $perpanjangan = DB::table('mart_fact_perpanjangan as p')
            ->joinSub($this->fakta($f)->select('f.layanan_id', 'f.nomor'), 'l', 'l.layanan_id', '=', 'p.layanan_id');
        $dinilai = $this->fakta($f)->groupBy('f.minggu_diterima')
            ->selectRaw('f.minggu_diterima as minggu, sum(f.tepat_dinilai) as tepat, count(f.tepat_dinilai) as dinilai')->get()
            ->mapWithKeys(fn ($r) => [$r->minggu => ['tepat' => (int) $r->tepat, 'dinilai' => (int) $r->dinilai]])->all();

        return $this->tampil('tenggat', $f, [
            'minggu' => $this->mingguan($f),
            // Keputusan pengguna: tren tepat waktu dikelompokkan per minggu diterima.
            'trenTepat' => array_replace(array_fill_keys($this->mingguan($f), ['tepat' => 0, 'dinilai' => 0]), $dinilai),
            'tepatPer' => [
                'divisi' => $this->tepatPer($f, 'mart_dim_divisi', 'divisi_id', 'divisi_id'),
                'pic' => $this->tepatPer($f, 'mart_dim_pic', 'pic_id', 'pic_id'),
                'kategori' => $this->tepatPer($f, 'mart_dim_kategori', 'kategori_id', 'kategori_id'),
            ],
            'perpanjangan' => (object) [
                'jumlah' => (clone $perpanjangan)->count(),
                'total_hk' => (int) (clone $perpanjangan)->sum('p.tambahan_hk'),
                'daftar' => $perpanjangan->orderByDesc('p.tanggal')->orderByDesc('p.perpanjangan_id')->limit(20)
                    ->get(['p.tanggal', 'l.nomor', 'p.tambahan_hk', 'p.alasan']),
            ],
            'ringkas' => $this->fakta($f)->selectRaw('
                sum(f.tepat_dinilai) as jml_tepat,
                count(f.tepat_dinilai) as jml_dinilai,
                round(100 * avg(f.tepat_dinilai), 1) as pct_tepat,
                sum(f.jumlah_perpanjangan > 0) as jml_diperpanjang')->first(),
            'tenggat' => DB::table('mart_v_tenggat_aktif as f')->tap($this->dimensi($f))
                ->leftJoin('mart_dim_pic as p', 'p.pic_id', '=', 'f.pic_id')
                ->leftJoin('mart_dim_divisi as d', 'd.divisi_id', '=', 'f.divisi_id')
                ->join('mart_dim_status as s', 's.status_kode', '=', 'f.status_kode')
                ->whereIn('f.penanda', ['mendekati', 'melewati'])
                ->when($f['q'] ?? null, fn ($q, $v) => $q->where('f.nomor', 'like', "%{$v}%"))
                ->orderBy('f.sisa_hk')
                ->get(['f.layanan_id', 'f.nomor', 'f.tgl_diterima', 'f.jenis', 'f.status_kode', 'f.sisa_hk', 'f.penanda', 'f.jumlah_perpanjangan', 'f.total_perpanjangan_hk', 's.nama as status', 'd.nama as divisi', 'p.nama as pic']),
        ]);
    }

    public function etl(Request $request)
    {
        $f = $request->validate(['tanggal' => 'nullable|date', 'mode' => 'nullable|in:inkremental,penuh']);
        $log = fn () => DB::table('mart_etl_log');

        return view('etl', [
            'log' => DB::table('mart_etl_log as e')
                ->leftJoin('layanan as l', 'l.id', '=', 'e.layanan_id')
                ->when($f['tanggal'] ?? null, fn ($q, $v) => $q->whereDate('e.mulai', $v))
                ->when($f['mode'] ?? null, fn ($q, $v) => $q->where('e.mode', $v))
                ->orderByDesc('e.id')->limit(100)
                ->get(['e.*', 'l.nomor']),
            'penuh' => $log()->where('mode', 'penuh')->where('hasil', 'berhasil')->orderByDesc('id')->first(),
            'terakhir' => $log()->where('hasil', 'berhasil')->orderByDesc('id')->first(),
            'hariIni' => $log()->whereDate('mulai', today())->selectRaw("count(*) as n, sum(mode = 'inkremental') as inkremental, sum(mode = 'penuh') as penuh")->first(),
            'gagal' => $log()->where('hasil', 'gagal')->where('mulai', '>=', now()->subDays(7))->count(),
        ]);
    }

    private function saring(Request $request, array $tambahan = []): array
    {
        $f = $request->validate([
            // Batas = rentang tabel kalender, sekaligus mencegah ratusan ribu batang mingguan dari salah ketik tahun.
            'dari' => 'nullable|date|after_or_equal:2020-01-01', 'sampai' => 'nullable|date|after_or_equal:dari|before_or_equal:2035-12-31',
            'divisi' => 'nullable|integer', 'kategori' => 'nullable|integer', 'kanal' => 'nullable|integer',
            'jenis' => 'nullable|in:pertanyaan,pengaduan', ...$tambahan,
        ]);

        return [...$f, 'dari' => $f['dari'] ?? now()->subWeeks(12)->toDateString(), 'sampai' => $f['sampai'] ?? today()->toDateString()];
    }

    private function dimensi(array $f): Closure
    {
        return fn ($q) => $q
            ->when($f['divisi'] ?? null, fn ($q, $v) => $q->where('f.divisi_id', $v))
            ->when($f['kategori'] ?? null, fn ($q, $v) => $q->where('f.kategori_id', $v))
            ->when($f['kanal'] ?? null, fn ($q, $v) => $q->where('f.kanal_id', $v))
            ->when($f['jenis'] ?? null, fn ($q, $v) => $q->where('f.jenis', $v));
    }

    private function fakta(array $f, string $kolomTanggal = 'tgl_diterima'): Builder
    {
        return DB::table('mart_v_layanan as f')->tap($this->dimensi($f))->whereBetween("f.{$kolomTanggal}", [$f['dari'], $f['sampai']]);
    }

    /**
     * Metrik kinerja per baris dimensi (divisi/PIC). Pengalihan = penugasan keluar dari
     * mart_fact_penugasan (pic_lama terisi) untuk layanan dalam periode. Baris tanpa data tidak tampil.
     */
    private function rekapKinerja(array $f, Builder $dim, string $kunciDim, string $kolomFakta, string $kolomPenugasan, array $kolom = []): Collection
    {
        $metrik = $this->fakta($f)->whereNotNull("f.{$kolomFakta}")->groupBy("f.{$kolomFakta}")
            ->selectRaw("f.{$kolomFakta} as kunci, ".self::METRIK);
        // Filter divisi untuk pengalihan memakai divisi asal (divisi_lama), bukan divisi layanan saat ini.
        $alih = DB::table('mart_fact_penugasan as g')
            ->joinSub($this->fakta([...$f, 'divisi' => null])->select('f.layanan_id'), 'l', 'l.layanan_id', '=', 'g.layanan_id')
            ->whereNotNull('g.pic_lama')->whereNotNull("g.{$kolomPenugasan}")
            ->when($f['divisi'] ?? null, fn ($q, $v) => $q->where('g.divisi_lama', $v))
            ->groupBy("g.{$kolomPenugasan}")->selectRaw("g.{$kolomPenugasan} as kunci, count(*) as n");

        return $dim->when($f['divisi'] ?? null, fn ($q, $v) => $q->where('x.divisi_id', $v))
            ->leftJoinSub($metrik, 'm', 'm.kunci', '=', "x.{$kunciDim}")
            ->leftJoinSub($alih, 'a', 'a.kunci', '=', "x.{$kunciDim}")
            ->where(fn ($q) => $q->whereNotNull('m.kunci')->orWhereNotNull('a.kunci'))
            ->orderBy('x.nama')
            ->get(['x.nama', ...$kolom, 'm.aktif', 'm.selesai', 'm.rata_hk', 'm.jml_tepat', 'm.jml_dinilai', 'm.pct_tepat', DB::raw('coalesce(a.n, 0) as pengalihan')]);
    }

    /** Persentase tepat waktu per baris dimensi; baris tanpa layanan yang dinilai tidak tampil (R4). */
    private function tepatPer(array $f, string $tabel, string $kunciDim, string $kolomFakta): Collection
    {
        return $this->fakta($f)->join("{$tabel} as x", "x.{$kunciDim}", '=', "f.{$kolomFakta}")
            ->groupBy("x.{$kunciDim}", 'x.nama')
            ->selectRaw('x.nama, sum(f.tepat_dinilai) as jml_tepat, count(f.tepat_dinilai) as jml_dinilai, round(100 * avg(f.tepat_dinilai), 1) as pct_tepat')
            ->havingRaw('count(f.tepat_dinilai) > 0')
            ->orderByDesc('pct_tepat')->orderBy('x.nama')
            ->get();
    }

    /** Layanan belum selesai per lama sejak diterima (R5: batas 5/10/20 HK = lisan/tertulis/perpanjangan POJK). */
    private function durasiBelumSelesai(array $f): array
    {
        $hk = 'hitung_hari_kerja(f.tgl_diterima, curdate())';
        $n = $this->fakta($f)->where('f.status_kode', '<>', 'SELESAI')
            ->selectRaw("case when {$hk} <= 5 then '0–5 HK' when {$hk} <= 10 then '6–10 HK' when {$hk} <= 20 then '11–20 HK' else '> 20 HK' end as kelompok, count(*) as n")
            ->groupBy('kelompok')->pluck('n', 'kelompok')->map(fn ($v) => (int) $v)->all();

        return array_replace(array_fill_keys(['0–5 HK', '6–10 HK', '11–20 HK', '> 20 HK'], 0), $n);
    }

    /** Senin (Y-m-d) dari minggu `dari` sampai minggu `sampai`. */
    private function mingguan(array $f): array
    {
        $akhir = Carbon::parse($f['sampai'])->startOfWeek(CarbonInterface::MONDAY);
        $minggu = [];
        for ($senin = Carbon::parse($f['dari'])->startOfWeek(CarbonInterface::MONDAY); $senin->lte($akhir); $senin->addWeek()) {
            $minggu[] = $senin->toDateString();
        }

        return $minggu;
    }

    /** Jumlah baris per minggu; minggu kosong tetap ada dengan nilai 0. */
    private function perMinggu(array $f, Builder $q, string $kolomMinggu): array
    {
        $n = $q->groupBy("f.{$kolomMinggu}")->selectRaw("f.{$kolomMinggu} as minggu, count(*) as n")->pluck('n', 'minggu')->map(fn ($v) => (int) $v)->all();

        return array_replace(array_fill_keys($this->mingguan($f), 0), $n);
    }

    private function tampil(string $halaman, array $f, array $data): View
    {
        return view("dashboard.{$halaman}", [
            ...$data,
            'dari' => $f['dari'],
            'sampai' => $f['sampai'],
            'diperbarui' => DB::table('mart_etl_log')->where('hasil', 'berhasil')->max('selesai'),
            'divisiList' => DB::table('mart_dim_divisi')->orderBy('nama')->get(['divisi_id as id', 'nama']),
            'kategoriList' => DB::table('mart_dim_kategori')->orderBy('nama')->get(['kategori_id as id', 'nama']),
            'kanalList' => DB::table('mart_dim_kanal')->orderBy('nama')->get(['kanal_id as id', 'nama']),
        ]);
    }
}
