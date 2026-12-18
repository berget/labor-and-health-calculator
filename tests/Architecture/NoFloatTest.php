<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * Money arithmetic must never touch floating point. The scan only covers
 * the directories listed below; legacy classes are cleaned up in later tasks.
 */
class NoFloatTest extends TestCase
{
    private const SCANNED = ['Money', 'Exception', 'Rules', 'Result', 'Insurance', 'Overtime', 'Leave', 'Severance'];

    public function testScannerFindsAtLeastOneFile(): void
    {
        $this->assertNotEmpty($this->files());
    }

    public function testNoFloatTokensInScannedDirectories(): void
    {
        $this->assertSame([], $this->violationsIn($this->files()));
    }

    public function testScannerDetectsFloatLiteralCastAndDivision(): void
    {
        $code = '<?php $a = 1.5; $b = (float) $c; $d = $e / 2; $f = round($g);';

        $found = $this->violationsInCode($code, 'sample');

        $this->assertCount(4, $found);
    }

    public function testScannerIgnoresEnumCasesAndMethodsWithTheSameNames(): void
    {
        $code = '<?php $a = Rounding::Floor; $b = $x->round(1); enum R { case Floor; }';

        $this->assertSame([], $this->violationsInCode($code, 'sample'));
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $files = [];
        foreach (self::SCANNED as $dir) {
            foreach (glob(dirname(__DIR__, 2) . '/src/' . $dir . '/*.php') ?: [] as $file) {
                $files[] = $file;
            }
        }

        return $files;
    }

    /**
     * @param list<string> $files
     * @return list<string>
     */
    private function violationsIn(array $files): array
    {
        $violations = [];
        foreach ($files as $file) {
            $violations = array_merge(
                $violations,
                $this->violationsInCode((string) file_get_contents($file), basename($file))
            );
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    private function violationsInCode(string $code, string $name): array
    {
        $banned = ['round', 'ceil', 'floor', 'fdiv', 'floatval', 'number_format'];
        $violations = [];
        $tokens = array_values(array_filter(
            token_get_all($code),
            static fn ($token): bool => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
        ));
        foreach ($tokens as $index => $token) {
            if (!is_array($token)) {
                if ($token === '/') {
                    $violations[] = $name . ': division operator';
                }
                continue;
            }
            [$id, $text] = $token;
            if ($id === T_DNUMBER) {
                $violations[] = $name . ': float literal ' . $text;
            } elseif ($id === T_DOUBLE_CAST) {
                $violations[] = $name . ': float cast';
            } elseif ($id === T_STRING && in_array(strtolower($text), $banned, true)) {
                // Only function calls count; enum cases and methods share the names.
                $previous = $tokens[$index - 1] ?? null;
                $isMember = is_array($previous) && in_array($previous[0], [T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_FUNCTION, T_CONST, T_CASE], true);
                if (($tokens[$index + 1] ?? null) === '(' && !$isMember) {
                    $violations[] = $name . ': call to ' . $text;
                }
            }
        }

        return $violations;
    }
}
