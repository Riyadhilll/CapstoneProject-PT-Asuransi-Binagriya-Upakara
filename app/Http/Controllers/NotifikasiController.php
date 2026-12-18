<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\NotifikasiDibaca;
use App\Models\Pengguna;
use App\Models\RiwayatLayanan;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->validate(['filter' => 'nullable|in:semua,belum'])['filter'] ?? 'semua';

        $dasar = fn () => RiwayatLayanan::query()->untukPengguna($user);

        $notifikasi = $dasar()
            ->with([
                'layanan.konsumen',
                'pengguna',
                'dibacaOleh' => fn ($q) => $q->where('pengguna_id', $user->id),
            ])
            ->when($filter === 'belum', fn ($q) => $q->belumDibaca($user))
            ->orderByDesc('pada')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('notifikasi.index', [
            'filter' => $filter,
            'notifikasi' => $notifikasi,
            'belumDibaca' => $dasar()->belumDibaca($user)->count(),
            'namaPengguna' => Pengguna::pluck('nama', 'id')->all(),
            'namaDivisi' => Divisi::pluck('nama', 'id')->all(),
            'namaStatus' => Status::pluck('nama', 'kode')->all(),
        ]);
    }

    public function baca(Request $request, RiwayatLayanan $riwayat)
    {
        $user = $request->user();
        abort_unless(RiwayatLayanan::query()->untukPengguna($user)->whereKey($riwayat->id)->exists(), 403);

        NotifikasiDibaca::firstOrCreate(
            ['pengguna_id' => $user->id, 'riwayat_layanan_id' => $riwayat->id],
            ['dibaca_pada' => now()],
        );

        // PIC lama tetap menyimpan notifikasi penugasannya, tetapi detail layanan sudah bukan haknya.
        if (Gate::denies('lihat-layanan', $riwayat->layanan)) {
            return redirect()->route('notifikasi.index')->with('pesan', "Layanan {$riwayat->layanan->nomor} sudah dialihkan ke PIC lain.");
        }

        return redirect()->route('layanan.show', $riwayat->layanan_id);
    }

    public function bacaSemua(Request $request)
    {
        $user = $request->user();
        $sekarang = now();

        $ids = RiwayatLayanan::query()
            ->untukPengguna($user)
            ->belumDibaca($user)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            NotifikasiDibaca::insertOrIgnore(
                $ids->map(fn (int $id) => [
                    'pengguna_id' => $user->id,
                    'riwayat_layanan_id' => $id,
                    'dibaca_pada' => $sekarang,
                ])->all()
            );
        }

        return back()->with('pesan', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
