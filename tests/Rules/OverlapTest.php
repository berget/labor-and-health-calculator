<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Rules\InMemoryRuleRepository;
use LaborAndHealthCalculator\Rules\Rule;
use PHPUnit\Framework\TestCase;

class OverlapTest extends TestCase
{
    private function rule(string $item, string $from, ?string $to): Rule
    {
        return new Rule($item, new DateTimeImmutable($from), $to === null ? null : new DateTimeImmutable($to), [], []);
    }

    public function testOverlappingPeriodsAreRejected(): void
    {
        $this->expectException(InvalidInput::class);
        new InMemoryRuleRepository([
            $this->rule('item', '2026-01-01', '2027-01-01'),
            $this->rule('item', '2027-01-01', null),
        ]);
    }

    public function testOpenEndedPeriodFollowedByAnotherOverlaps(): void
    {
        $this->expectException(InvalidInput::class);
        new InMemoryRuleRepository([
            $this->rule('item', '2026-01-01', null),
            $this->rule('item', '2027-01-01', null),
        ]);
    }

    public function testSameStartDateOverlaps(): void
    {
        $this->expectException(InvalidInput::class);
        new InMemoryRuleRepository([
            $this->rule('item', '2026-01-01', '2026-12-31'),
            $this->rule('item', '2026-01-01', '2026-06-30'),
        ]);
    }

    public function testAdjacentPeriodsAreAccepted(): void
    {
        $repository = new InMemoryRuleRepository([
            $this->rule('item', '2027-01-01', null),
            $this->rule('item', '2026-01-01', '2026-12-31'),
        ]);

        $this->assertInstanceOf(InMemoryRuleRepository::class, $repository);
    }

    public function testSamePeriodForDifferentItemsIsFine(): void
    {
        $repository = new InMemoryRuleRepository([
            $this->rule('a', '2026-01-01', null),
            $this->rule('b', '2026-01-01', null),
        ]);

        $this->assertInstanceOf(InMemoryRuleRepository::class, $repository);
    }

    public function testEndBeforeStartIsRejected(): void
    {
        $this->expectException(InvalidInput::class);
        $this->rule('item', '2026-12-31', '2026-01-01');
    }
}
