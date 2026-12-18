<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\TestCase;

/**
 * Guards the shipped rule data: loading fails when any item has overlapping periods.
 */
class BuiltInRulesTest extends TestCase
{
    public function testShippedRulesLoadWithoutOverlap(): void
    {
        $repository = FileRuleRepository::builtIn();

        $this->assertInstanceOf(FileRuleRepository::class, $repository);
    }

    public function testLaborInsuranceGradeLaddersAreSortedAndConsistent(): void
    {
        $repository = FileRuleRepository::builtIn();

        foreach (['2026-06-15', '2027-06-15'] as $date) {
            $values = $repository->resolve('labor_insurance', new DateTimeImmutable($date))->values();
            $all = $this->integers($values['all_grades'] ?? null);
            $standard = $this->integers($values['standard_grades'] ?? null);

            for ($i = 1; $i < count($all); $i++) {
                $this->assertGreaterThan($all[$i - 1], $all[$i], 'all_grades must be strictly ascending');
            }
            for ($i = 1; $i < count($standard); $i++) {
                $this->assertGreaterThan($standard[$i - 1], $standard[$i], 'standard_grades must be strictly ascending');
            }
            foreach ($standard as $grade) {
                $this->assertContains($grade, $all, 'standard_grades must be a subset of all_grades');
            }
            $this->assertSame(45800, $all[count($all) - 1]);
        }
    }

    /**
     * @return list<int>
     */
    private function integers(mixed $value): array
    {
        $this->assertIsArray($value);
        $this->assertNotEmpty($value);
        $list = [];
        foreach ($value as $item) {
            $this->assertIsInt($item);
            $list[] = $item;
        }

        return $list;
    }
}
