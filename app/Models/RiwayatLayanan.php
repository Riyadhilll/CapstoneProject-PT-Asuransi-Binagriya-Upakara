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

    public function scopeUntukPengguna(Builder $query, Pengguna $pengguna): Builder
    {
        return $query->when(
            $pengguna->peran === Peran::Pic,
            fn (Builder $q) => $q->whereHas('layanan', fn (Builder $l) => $l->where('pic_id', $pengguna->id))
        );
    }

    public function scopeBelumDibaca(Builder $query, Pengguna $pengguna): Builder
    {
        return $query->whereDoesntHave(
            'dibacaOleh',
            fn (Builder $q) => $q->where('pengguna_id', $pengguna->id)
        );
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