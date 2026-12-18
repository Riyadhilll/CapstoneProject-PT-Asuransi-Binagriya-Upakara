<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('riwayat_layanan', timestamps: false)]
class RiwayatLayanan extends Model
{
    protected function casts(): array
    {
        return ['pada' => 'datetime'];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'oleh');
    }

    public function dibacaOleh(): HasMany
    {
        return $this->hasMany(NotifikasiDibaca::class, 'riwayat_layanan_id');
    }

    /**
     * Notifikasi = riwayat dari orang lain yang relevan bagi pengguna:
     * petugas untuk layanan yang ia catat (status, perpanjangan, pengalihan),
     * PIC untuk penugasan kepadanya (menurut pic_baru di riwayat, bukan PIC layanan saat ini).
     * Pimpinan dan Admin memantau lewat dashboard, jadi tidak menerima notifikasi.
     */
    public function scopeUntukPengguna(Builder $query, Pengguna $pengguna): Builder
    {
        $query->where(fn (Builder $q) => $q->whereNull('oleh')->orWhere('oleh', '!=', $pengguna->id));

        return match ($pengguna->peran) {
            Peran::Petugas => $query->whereIn('jenis', ['status', 'perpanjangan', 'penugasan'])
                ->whereHas('layanan', fn (Builder $l) => $l->where('dicatat_oleh', $pengguna->id)),
            Peran::Pic => $query->whereIn('jenis', ['dibuat', 'penugasan'])->where('pic_baru', $pengguna->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function scopeBelumDibaca(Builder $query, Pengguna $pengguna): Builder
    {
        return $query->whereDoesntHave(
            'dibacaOleh',
            fn (Builder $q) => $q->where('pengguna_id', $pengguna->id)
        );
    }

    /** Kalimat di lonceng dan halaman Notifikasi. Riwayat di detail dan ringkasan tetap memakai ringkasan(). */
    public function kalimatNotifikasi(Pengguna $penerima, array $namaStatus = [], array $namaPengguna = [], array $namaDivisi = []): string
    {
        return match (true) {
            $penerima->peran === Peran::Pic && $this->jenis === 'dibuat' => 'Layanan baru ditugaskan kepada Anda',
            $penerima->peran === Peran::Pic && $this->jenis === 'penugasan' => 'Layanan dialihkan kepada Anda',
            default => $this->ringkasan($namaStatus, $namaPengguna, $namaDivisi),
        };
    }

    public function ringkasan(array $namaStatus = [], array $namaPengguna = [], array $namaDivisi = []): string
    {
        return match ($this->jenis) {
            'dibuat' => 'Layanan baru dicatat',
            'status' => sprintf(
                'Status diubah: %s → %s',
                $namaStatus[$this->status_lama] ?? $this->status_lama,
                $namaStatus[$this->status_baru] ?? $this->status_baru,
            ),
            'penugasan' => sprintf(
                'PIC dialihkan: %s → %s (%s)',
                $namaPengguna[$this->pic_lama] ?? '–',
                $namaPengguna[$this->pic_baru] ?? '–',
                $namaDivisi[$this->divisi_baru] ?? '–',
            ),
            default => 'Tenggat penyelesaian diperpanjang',
        };
    }
}