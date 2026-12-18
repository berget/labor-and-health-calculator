<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Severance\ServicePeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ServicePeriodTest extends TestCase
{
    /**
     * @return array<string, array{string, string, int, int, int}>
     */
    public static function periods(): array
    {
        return [
            // start, end (exclusive), years, months, days
            'same day is nothing' => ['2026-12-18', '2026-12-18', 0, 0, 0],
            'one day' => ['2026-12-18', '2026-12-19', 0, 0, 1],
            'exactly one year' => ['2025-01-01', '2026-01-01', 1, 0, 0],
            'years months and days' => ['2020-03-01', '2026-12-19', 6, 9, 18],
            'months and days only' => ['2026-10-15', '2026-12-19', 0, 2, 4],
            'days across a month end' => ['2026-01-15', '2026-03-01', 0, 1, 14],
            'one day short of a year' => ['2025-12-18', '2026-12-17', 0, 11, 29],
            'leap year' => ['2023-03-01', '2024-03-01', 1, 0, 0],
            'old and new system split' => ['2000-01-10', '2005-07-01', 5, 5, 21],
        ];
    }

    #[DataProvider('periods')]
    public function testBetween(string $start, string $end, int $years, int $months, int $days): void
    {
        $period = ServicePeriod::between(new DateTimeImmutable($start), new DateTimeImmutable($end));

        $this->assertSame($years, $period->years);
        $this->assertSame($months, $period->months);
        $this->assertSame($days, $period->days);
        $this->assertSame($years * 12 + $months, $period->wholeMonths());
    }

    public function testEndBeforeStartThrows(): void
    {
        $this->expectException(InvalidInput::class);
        ServicePeriod::between(new DateTimeImmutable('2026-12-19'), new DateTimeImmutable('2026-12-18'));
    }
}
