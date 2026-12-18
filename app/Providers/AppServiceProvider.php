<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\Layanan;
use App\Models\Pengguna;
use App\Models\RiwayatLayanan;
use App\Models\Status;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Gate::define('lihat-layanan', fn (Pengguna $u, Layanan $l) => $u->peran !== Peran::Pic || (int) $l->pic_id === (int) $u->id);

        Gate::define('tangani-layanan', fn (Pengguna $u, Layanan $l) => $u->peran === Peran::Pic
            && (int) $l->pic_id === (int) $u->id
            && $l->status_kode !== 'SELESAI');

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            // Pimpinan dan Admin memantau lewat dashboard: tanpa lonceng, jadi tidak perlu query notifikasi.
            if (! in_array($user?->peran, [Peran::Petugas, Peran::Pic], true)) {
                return;
            }

            $dasar = fn () => RiwayatLayanan::query()->untukPengguna($user);

            $view->with([
                'notifikasiTerbaru' => $dasar()
                    ->with([
                        'layanan.konsumen',
                        'pengguna',
                        'dibacaOleh' => fn ($q) => $q->where('pengguna_id', $user->id),
                    ])
                    ->orderByDesc('pada')
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get(),
                'jumlahNotifikasiBelumDibaca' => $dasar()->belumDibaca($user)->count(),
                'notifNamaPengguna' => Pengguna::pluck('nama', 'id')->all(),
                'notifNamaDivisi' => Divisi::pluck('nama', 'id')->all(),
                'notifNamaStatus' => Status::pluck('nama', 'kode')->all(),
            ]);
        });
    }
}