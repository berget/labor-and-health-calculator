<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs the PHP examples in README.md so the documentation cannot drift from the code.
 */
class ReadmeExampleTest extends TestCase
{
    public function testEveryReadmeExampleRunsAndPrintsWhatTheReadmeSays(): void
    {
        $readme = (string) file_get_contents(dirname(__DIR__) . '/README.md');
        preg_match_all('/```php\n(.*?)```/s', $readme, $blocks);

        $this->assertNotEmpty($blocks[1], 'README has no php examples');
        $ran = 0;
        foreach ($blocks[1] as $code) {
            if (!str_contains($code, '// expect:')) {
                continue;
            }
            $this->assertSame(
                $this->expectedLines($code),
                $this->execute($code),
                'README example output changed:' . "\n" . $code
            );
            $ran++;
        }
        $this->assertGreaterThanOrEqual(3, $ran);
    }

    /**
     * @return list<string>
     */
    private function expectedLines(string $code): array
    {
        preg_match_all('/^\/\/ expect: (.*)$/m', $code, $matches);

        return $matches[1];
    }

    /**
     * @return list<string>
     */
    private function execute(string $code): array
    {
        $file = tempnam(sys_get_temp_dir(), 'readme');
        $this->assertNotFalse($file);
        file_put_contents($file, "<?php\nrequire " . var_export(dirname(__DIR__) . '/vendor/autoload.php', true) . ";\n" . preg_replace('/^<\?php\s*/', '', $code));
        try {
            $output = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file) . ' 2>&1');
        } finally {
            unlink($file);
        }

        if ($output === null || $output === false) {
            return [];
        }

        return array_values(array_filter(explode("\n", trim($output)), static fn (string $line): bool => $line !== ''));
    }
}
