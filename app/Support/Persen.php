<?php

namespace App\Support;

final class Persen
{
    /** Persen bulat; null bila pembagi 0 (belum ada yang dinilai, SOW B.8 aturan 3–4). */
    public static function angka(int|string|null $tepat, int|string|null $dinilai): ?int
    {
        return (int) $dinilai > 0 ? (int) round(100 * (int) $tepat / (int) $dinilai) : null;
    }

    /** "60% (3 dari 5)"; "–" bila belum ada layanan yang dinilai. */
    public static function teks(int|string|null $tepat, int|string|null $dinilai): string
    {
        $p = self::angka($tepat, $dinilai);

        return $p === null ? '–' : $p.'% ('.(int) $tepat.' dari '.(int) $dinilai.')';
    }
}
