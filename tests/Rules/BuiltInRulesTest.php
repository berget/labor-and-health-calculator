<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Rules;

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
}
