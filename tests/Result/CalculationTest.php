<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Result;

use DateTimeImmutable;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Result\Calculation;
use LaborAndHealthCalculator\Result\Line;
use LaborAndHealthCalculator\Rules\Rule;
use LaborAndHealthCalculator\Rules\RuleSource;
use PHPUnit\Framework\TestCase;

class CalculationTest extends TestCase
{
    public function testCarriesLinesTotalAndRuleReferences(): void
    {
        $source = new RuleSource('勞工保險投保薪資分級表', 'https://example.invalid/x', 'abcd');
        $rule = new Rule('labor_insurance', new DateTimeImmutable('2027-01-01'), null, [$source], []);

        $result = new Calculation(
            [new Line('普通事故', Money::of(742)), new Line('就業保險', Money::of(62))],
            [$rule->reference()]
        );

        $this->assertCount(2, $result->lines);
        $this->assertSame(804, $result->total()->amount());
        $this->assertSame('labor_insurance', $result->rules[0]->item);
        $this->assertSame('2027-01-01', $result->rules[0]->effectiveFrom);
        $this->assertSame('勞工保險投保薪資分級表', $result->rules[0]->sources[0]->title);
        $this->assertSame('abcd', $result->rules[0]->sources[0]->sha256);
    }

    public function testEmptyCalculationTotalsZero(): void
    {
        $this->assertSame(0, (new Calculation([], []))->total()->amount());
    }
}
