<?php

namespace App\Support;

final class Persen
{
    /** "60% (3 dari 5)"; "–" bila belum ada layanan yang dinilai (SOW B.8 aturan 3–4). */
    public static function teks(int|string|null $tepat, int|string|null $dinilai): string
    {
        return (int) $dinilai > 0 ? round(100 * (int) $tepat / (int) $dinilai).'% ('.(int) $tepat.' dari '.(int) $dinilai.')' : '–';
    }
}
