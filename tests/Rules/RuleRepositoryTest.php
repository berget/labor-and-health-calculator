<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Rules\InMemoryRuleRepository;
use LaborAndHealthCalculator\Rules\Rule;
use LaborAndHealthCalculator\Rules\RuleSource;
use PHPUnit\Framework\TestCase;

class RuleRepositoryTest extends TestCase
{
    private InMemoryRuleRepository $repository;

    protected function setUp(): void
    {
        $source = new RuleSource('Fixture', 'https://example.invalid/x', 'abcd');
        $this->repository = new InMemoryRuleRepository([
            new Rule('item', new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-12-31'), [$source], ['rate_bp' => 1000]),
            new Rule('item', new DateTimeImmutable('2027-01-01'), null, [$source], ['rate_bp' => 1100]),
            new Rule('other', new DateTimeImmutable('2026-01-01'), null, [$source], ['rate_bp' => 1]),
        ]);
    }

    public function testDatesAroundTheYearBoundaryResolveToDifferentVersions(): void
    {
        $before = $this->repository->resolve('item', new DateTimeImmutable('2026-12-31'));
        $after = $this->repository->resolve('item', new DateTimeImmutable('2027-01-01'));

        $this->assertSame(1000, $before->values()['rate_bp']);
        $this->assertSame(1100, $after->values()['rate_bp']);
    }

    public function testEffectivePeriodIncludesBothEnds(): void
    {
        $this->assertSame(1000, $this->repository->resolve('item', new DateTimeImmutable('2026-01-01'))->values()['rate_bp']);
        $this->assertSame(1100, $this->repository->resolve('item', new DateTimeImmutable('2099-12-31'))->values()['rate_bp']);
    }

    public function testTimeOfDayDoesNotMatter(): void
    {
        $rule = $this->repository->resolve('item', new DateTimeImmutable('2026-12-31 23:59:59'));

        $this->assertSame(1000, $rule->values()['rate_bp']);
    }

    public function testItemsAreIndependent(): void
    {
        $this->assertSame(1, $this->repository->resolve('other', new DateTimeImmutable('2027-06-01'))->values()['rate_bp']);
    }

    public function testDateBeforeFirstVersionThrowsNamingItemAndDate(): void
    {
        try {
            $this->repository->resolve('item', new DateTimeImmutable('2025-12-31'));
            $this->fail('NoRuleForDate was not thrown');
        } catch (NoRuleForDate $e) {
            $this->assertStringContainsString('item', $e->getMessage());
            $this->assertStringContainsString('2025-12-31', $e->getMessage());
        }
    }

    public function testUnknownItemThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->repository->resolve('missing', new DateTimeImmutable('2026-06-01'));
    }

    public function testGapBetweenVersionsThrows(): void
    {
        $source = new RuleSource('Fixture', 'https://example.invalid/x', 'abcd');
        $repository = new InMemoryRuleRepository([
            new Rule('gap', new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-06-30'), [$source], []),
            new Rule('gap', new DateTimeImmutable('2026-08-01'), null, [$source], []),
        ]);

        $this->expectException(NoRuleForDate::class);
        $repository->resolve('gap', new DateTimeImmutable('2026-07-15'));
    }

    public function testCustomRepositoryCanBeInjectedThroughTheInterface(): void
    {
        $custom = new class () implements \LaborAndHealthCalculator\Rules\RuleRepository {
            public function resolve(string $item, DateTimeImmutable $date): Rule
            {
                return new Rule($item, $date, null, [], ['custom' => 1]);
            }
        };

        $this->assertSame(1, $custom->resolve('anything', new DateTimeImmutable('2030-01-01'))->values()['custom']);
    }
}
