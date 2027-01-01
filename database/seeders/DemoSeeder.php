<?php

namespace Database\Seeders;

use App\Models\Kanal;
use App\Models\Kategori;
use App\Models\Konsumen;
use App\Models\Layanan;
use App\Models\Pengguna;
use App\Models\Perpanjangan;
use App\Support\Audit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(7);
        $riwayatAwal = (int) DB::table('riwayat_layanan')->max('id');
        $petugas = Pengguna::where('username', 'petugas1')->firstOrFail();
        $pics = Pengguna::where('peran', 'pic')->where('aktif', true)->get();
        $kategori = Kategori::all();
        // Kanal Surveyor sudah dihapus dari referensi; basis data lama mungkin masih menyimpannya.
        $kanal = Kanal::where('aktif', true)->where('kode', '!=', 'SVY')->pluck('id');
        $no = 0;

        $catat = function (string $nama, array $isi) use ($petugas, $kanal, &$no) {
            $no++;
            Auth::setUser($petugas);

            return Audit::run(fn () => Layanan::create([
                'konsumen_id' => Konsumen::create(['nama' => $nama, 'email' => "dummy{$no}@contoh.id", 'telepon' => '+62812'.str_pad((string) $no, 8, '0', STR_PAD_LEFT)])->id,
                'kanal_id' => $kanal->random(),
                'uraian' => 'Data dummy demo',
                'dicatat_oleh' => $petugas->id,
                ...$isi,
            ])->refresh());
        };

        for ($i = 1; $i <= 60; $i++) {
            $diterima = now()->subDays(mt_rand(0, 70))->setTime(mt_rand(8, 15), mt_rand(0, 59));
            $diterima = $diterima->min(now());
            $kat = $kategori->random();
            $pic = $pics->where('divisi_id', $kat->divisi_usulan_id)->random();
            $langsung = mt_rand(1, 100) <= 25;
            $bentuk = mt_rand(1, 100) <= 70 ? 'lisan' : 'tertulis';

            $layanan = $catat("Konsumen Dummy {$i}", [
                'kategori_id' => $kat->id,
                'jenis' => mt_rand(0, 1) ? 'pertanyaan' : 'pengaduan',
                'bentuk' => $bentuk,
                'diterima_pada' => $diterima,
                'tgl_dokumen_lengkap' => $bentuk === 'tertulis' ? $diterima->copy()->addDays(mt_rand(0, 2))->min(now())->toDateString() : null,
                'selesai_saat_diterima' => $langsung,
                'hasil' => $langsung ? 'Dijawab langsung' : null,
                'metode_penyampaian' => $langsung ? 'telepon' : null,
                'divisi_tujuan_id' => $langsung ? null : $pic->divisi_id,
                'pic_id' => $langsung ? null : $pic->id,
            ]);

            $umur = $diterima->diffInDays(now());
            if ($langsung || $umur < 3) {
                continue;
            }

            Auth::setUser($pic);
            Audit::run(fn () => $layanan->update(['status_kode' => 'PROSES']), 'Mulai ditangani');
            if ($umur >= 8 && mt_rand(1, 100) <= 75) {
                Audit::run(fn () => $layanan->forceFill([
                    'status_kode' => 'SELESAI',
                    'hasil' => 'Selesai ditangani',
                    'metode_penyampaian' => 'email',
                    'selesai_pada' => $diterima->copy()->addDays(mt_rand(2, 14))->min(now()),
                ])->save());
            }
        }

        // Skenario tetap: kasus yang perlu terlihat saat demo pasti ada, apa pun hasil acakan di atas.
        $skenario = function (string $judul, string $username, $diterima, array $ubah = []) use ($catat, $kategori) {
            $pic = Pengguna::where('username', $username)->firstOrFail();
            $layanan = $catat("Konsumen Skenario {$judul}", [
                'kategori_id' => $kategori->firstWhere('divisi_usulan_id', $pic->divisi_id)->id,
                'jenis' => 'pengaduan',
                'bentuk' => 'lisan',
                'uraian' => "Skenario demo: {$judul}",
                'diterima_pada' => $diterima,
                'divisi_tujuan_id' => $pic->divisi_id,
                'pic_id' => $pic->id,
                ...$ubah,
            ]);
            Auth::setUser($pic);
            Audit::run(fn () => $layanan->update(['status_kode' => 'PROSES']), 'Mulai ditangani');

            return $layanan;
        };

        // Mundur hari demi hari sampai tenggat lisan (5 hari kerja) tinggal 0–2 hari kerja; sama dengan aturan mart_v_tenggat_aktif.
        $dekat = today();
        do {
            $dekat->subDay();
        } while (DB::selectOne('SELECT hitung_hari_kerja(CURDATE(), tambah_hari_kerja(?, 5)) AS sisa', [$dekat->toDateString()])->sisa > 2);
        $skenario('Mendekati Tenggat', 'pic.klm1', $dekat->setTime(9, 0));

        $skenario('Melewati Tenggat', 'pic.pms1', today()->subDays(21)->setTime(9, 0));

        // Hanya layanan tertulis yang boleh diperpanjang.
        $diperpanjang = $skenario('Perpanjangan Tenggat', 'pic.klm2', today()->subDays(3)->setTime(10, 0), ['bentuk' => 'tertulis', 'tgl_dokumen_lengkap' => today()->subDays(3)->toDateString()]);
        Audit::run(fn () => Perpanjangan::create([
            'layanan_id' => $diperpanjang->id,
            'tambahan_hk' => 3,
            'alasan' => 'Menunggu dokumen pendukung dari bengkel rekanan',
            'oleh' => Auth::id(),
        ]));

        $dialihkan = $skenario('Pengalihan PIC', 'pic.klm1', today()->subDays(2)->setTime(11, 0));
        $picBaru = Pengguna::where('username', 'pic.klm2')->firstOrFail();
        Audit::run(fn () => $dialihkan->update(['divisi_tujuan_id' => $picBaru->divisi_id, 'pic_id' => $picBaru->id]), 'PIC sebelumnya sedang cuti');

        Auth::forgetUser();
        Audit::jalankanEtl();

        // Riwayat buatan seeder bukan kejadian baru: tandai sudah dibaca agar lonceng tidak penuh data dummy.
        DB::table('notifikasi_dibaca')->insertOrIgnoreUsing(
            ['pengguna_id', 'riwayat_layanan_id', 'dibaca_pada'],
            DB::table('pengguna')->crossJoin('riwayat_layanan')
                ->where('riwayat_layanan.id', '>', $riwayatAwal)
                ->select('pengguna.id', 'riwayat_layanan.id as riwayat_id', DB::raw('NOW()')),
        );
    }
}
