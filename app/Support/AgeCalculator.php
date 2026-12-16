<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Satu-satunya mekanisme perhitungan umur di backend.
 * Memakai selisih kalender Carbon (bukan pembagian 365 hari atau 30 hari).
 */
final class AgeCalculator
{
    /**
     * @return array{years: int, months: int, days: int}|null
     */
    public static function between(CarbonInterface|string|null $birthDate, CarbonInterface|string|null $at): ?array
    {
        $birth = self::date($birthDate);
        $reference = self::date($at);

        if ($birth === null || $reference === null || $birth->gt($reference)) {
            return null;
        }

        $diff = $birth->diff($reference);

        return ['years' => (int) $diff->y, 'months' => (int) $diff->m, 'days' => (int) $diff->d];
    }

    /**
     * Umur saat ini, dihitung dari tanggal lahir sampai hari ini.
     *
     * @return array{years: int, months: int, days: int}|null
     */
    public static function current(CarbonInterface|string|null $birthDate): ?array
    {
        return self::between($birthDate, CarbonImmutable::today());
    }

    /**
     * @param  array{years: int, months: int, days: int}|null  $age
     */
    public static function label(?array $age): ?string
    {
        if ($age === null) {
            return null;
        }

        return sprintf('%d tahun, %d bulan, %d hari', $age['years'], $age['months'], $age['days']);
    }

    private static function date(CarbonInterface|string|null $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof CarbonInterface
            ? CarbonImmutable::instance($value)->startOfDay()
            : CarbonImmutable::parse($value)->startOfDay();
    }
}
