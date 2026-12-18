<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\TestCase;

class FileRuleRepositoryTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures/rules';

    public function testLoadsVersionsAndSourcesFromRuleFiles(): void
    {
        $repository = FileRuleRepository::fromDirectory(self::FIXTURES);

        $before = $repository->resolve('sample_item', new DateTimeImmutable('2026-12-31'));
        $after = $repository->resolve('sample_item', new DateTimeImmutable('2027-01-01'));

        $this->assertSame(1000, $before->values()['rate_bp']);
        $this->assertSame(1100, $after->values()['rate_bp']);
        $this->assertSame('2027-01-01', $after->effectiveFrom()->format('Y-m-d'));
        $this->assertSame('Fixture source B', $after->sources()[0]->title);
        $this->assertSame('bbbb', $after->sources()[0]->sha256);
    }

    public function testOverlappingFilesAreRejected(): void
    {
        $this->expectException(InvalidInput::class);
        FileRuleRepository::fromDirectory(__DIR__ . '/../Fixtures/rules-overlap');
    }

    public function testMissingDirectoryIsRejected(): void
    {
        $this->expectException(InvalidInput::class);
        FileRuleRepository::fromDirectory(self::FIXTURES . '/does-not-exist');
    }

    public function testBuiltInRepositoryWorksWithoutConfiguration(): void
    {
        $repository = FileRuleRepository::builtIn();

        $this->expectException(NoRuleForDate::class);
        $repository->resolve('no_such_item', new DateTimeImmutable('2027-01-01'));
    }
}
