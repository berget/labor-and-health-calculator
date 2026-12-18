<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * Calculations take their date from the caller. Reading the clock would make results depend on when they run.
 */
class NoSystemTimeTest extends TestCase
{
    private const SCANNED = ['Money', 'Exception', 'Rules', 'Result', 'Insurance', 'Overtime', 'Leave', 'Severance'];

    public function testScannedDirectoriesNeverReadTheClock(): void
    {
        $violations = [];
        foreach (self::SCANNED as $dir) {
            foreach (glob(dirname(__DIR__, 2) . '/src/' . $dir . '/*.php') ?: [] as $file) {
                $violations = array_merge($violations, $this->violationsInCode((string) file_get_contents($file), basename($file)));
            }
        }

        $this->assertSame([], $violations);
    }

    public function testScannerDetectsClockReads(): void
    {
        $code = '<?php $a = time(); $b = date("Y"); $c = new DateTimeImmutable(); $d = new DateTimeImmutable("now"); $e = strtotime("x");';

        $this->assertCount(5, $this->violationsInCode($code, 'sample'));
    }

    public function testScannerAllowsExplicitDates(): void
    {
        $code = '<?php $a = new DateTimeImmutable("2027-01-01"); $b = $x->format("Y-m-d"); $c = DateTimeImmutable::createFromFormat("!Y-m-d", $s);';

        $this->assertSame([], $this->violationsInCode($code, 'sample'));
    }

    /**
     * @return list<string>
     */
    private function violationsInCode(string $code, string $name): array
    {
        $banned = ['time', 'date', 'strtotime', 'microtime', 'mktime', 'hrtime', 'gmdate', 'idate'];
        $tokens = array_values(array_filter(
            token_get_all($code),
            static fn ($token): bool => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
        ));
        $violations = [];
        foreach ($tokens as $index => $token) {
            if (!is_array($token)) {
                continue;
            }
            [$id, $text] = $token;
            $previous = $tokens[$index - 1] ?? null;
            $next = $tokens[$index + 1] ?? null;
            $isMember = is_array($previous) && in_array($previous[0], [T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_FUNCTION], true);
            if ($id === T_STRING && in_array(strtolower($text), $banned, true) && $next === '(' && !$isMember) {
                $violations[] = $name . ': call to ' . $text;
            }
            if ($id === T_NEW && is_array($next) && in_array(ltrim($next[1], '\\'), ['DateTime', 'DateTimeImmutable'], true)) {
                $arg = $tokens[$index + 3] ?? null;
                if ($arg === ')' || (is_array($arg) && trim($arg[1], '\'"') === 'now')) {
                    $violations[] = $name . ': new ' . $next[1] . ' reading the clock';
                }
            }
        }

        return $violations;
    }
}
