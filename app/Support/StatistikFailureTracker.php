<?php

namespace App\Support;

/**
 * Menghitung kegagalan dan jumlah request API statistik dalam satu siklus permintaan.
 * Dipakai untuk: tidak menyimpan respons parsial ke cache halaman, memberi tanda
 * "data sebagian" ke tampilan, dan mengatur laju pemanasan cache.
 */
final class StatistikFailureTracker
{
    private static int $gagal = 0;

    private static int $request = 0;

    public static function reset(): void
    {
        self::$gagal = 0;
        self::$request = 0;
    }

    public static function catatGagal(): void
    {
        self::$gagal++;
    }

    public static function catatRequest(int $jumlah = 1): void
    {
        self::$request += $jumlah;
    }

    public static function adaGagal(): bool
    {
        return self::$gagal > 0;
    }

    public static function jumlahGagal(): int
    {
        return self::$gagal;
    }

    public static function jumlahRequest(): int
    {
        return self::$request;
    }
}
