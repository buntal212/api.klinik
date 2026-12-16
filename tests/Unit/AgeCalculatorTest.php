<?php

use App\Support\AgeCalculator;

test('calculates calendar age in years, months and days', function () {
    expect(AgeCalculator::between('2000-01-31', '2026-06-15'))->toBe(['years' => 26, 'months' => 4, 'days' => 15])
        ->and(AgeCalculator::between('2024-02-29', '2025-02-28'))->toBe(['years' => 0, 'months' => 11, 'days' => 30])
        // Carbon memakai aritmetika bulan: 29 Feb 2024 + 1 tahun = 1 Mar 2025.
        ->and(AgeCalculator::between('2024-02-29', '2025-03-01'))->toBe(['years' => 1, 'months' => 0, 'days' => 0]);
});

test('returns null for an empty or future reference date', function () {
    expect(AgeCalculator::between(null, '2026-06-15'))->toBeNull()
        ->and(AgeCalculator::between('', '2026-06-15'))->toBeNull()
        ->and(AgeCalculator::between('2026-06-16', '2026-06-15'))->toBeNull();
});

test('formats an age label', function () {
    expect(AgeCalculator::label(['years' => 26, 'months' => 4, 'days' => 15]))
        ->toBe('26 tahun, 4 bulan, 15 hari')
        ->and(AgeCalculator::label(null))->toBeNull();
});
