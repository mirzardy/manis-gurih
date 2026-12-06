<?php

namespace App\Support;

class Wa
{
    /** Ubah 08xx / +628xx / 628xx / 8xx menjadi 628xx. */
    public static function nomor(?string $mentah): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $mentah);
        if ($n === '') {
            return null;
        }
        if (str_starts_with($n, '62')) {
            return $n;
        }
        if (str_starts_with($n, '0')) {
            return '62' . substr($n, 1);
        }
        if (str_starts_with($n, '8')) {
            return '62' . $n;
        }
        return $n;
    }

    public static function link(string $nomor, string $pesan): string
    {
        return 'https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan);
    }
}
