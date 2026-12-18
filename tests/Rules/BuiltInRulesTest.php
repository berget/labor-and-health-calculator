<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function gradeTables(): array
    {
        return [
            'pension 115' => ['labor_pension', '2026-06-15', 62],
            'pension 116' => ['labor_pension', '2027-06-15', 62],
            'accident 115' => ['occupational_accident', '2026-06-15', 21],
            'accident 116' => ['occupational_accident', '2027-06-15', 20],
            'health 115' => ['health_insurance', '2026-06-15', 58],
        ];
    }

    #[DataProvider('gradeTables')]
    public function testGradeTablesAreAscendingAndOnlyTheLastGradeIsOpenEnded(string $item, string $date, int $count): void
    {
        $rule = FileRuleRepository::builtIn()->resolve($item, new DateTimeImmutable($date));
        $grades = RuleValues::gradeCeilings($rule, 'grades');

        $this->assertCount($count, $grades);
        for ($i = 0; $i < $count - 1; $i++) {
            $this->assertNotNull($grades[$i][1], 'only the last grade may be open-ended');
            $this->assertGreaterThan($grades[$i][0], $grades[$i + 1][0]);
            $this->assertGreaterThan($grades[$i][1], $grades[$i + 1][1] ?? PHP_INT_MAX);
        }
        $this->assertNull($grades[$count - 1][1]);
    }

    #[DataProvider('gradeTables')]
    public function testEveryShippedRuleCitesSourcesWithAHash(string $item, string $date): void
    {
        $rule = FileRuleRepository::builtIn()->resolve($item, new DateTimeImmutable($date));

        $this->assertNotEmpty($rule->sources());
        foreach ($rule->sources() as $source) {
            $this->assertStringStartsWith('https://', $source->url);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $source->sha256);
        }
    }
}
