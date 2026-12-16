<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('notifikasi_dibaca', timestamps: false)]
#[Fillable(['pengguna_id', 'riwayat_layanan_id', 'dibaca_pada'])]
class NotifikasiDibaca extends Model
{
    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function riwayat(): BelongsTo
    {
        return $this->belongsTo(RiwayatLayanan::class, 'riwayat_layanan_id');
    }
}
