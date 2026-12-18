<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Rules;

use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Ratio;

/**
 * Typed access to the loosely typed values of a rule, failing loudly on malformed data.
 */
final class RuleValues
{
    public static function ratio(Rule $rule, string $key): Ratio
    {
        $value = $rule->values()[$key] ?? null;
        if (!is_array($value) || count($value) !== 2 || !is_int($value[0] ?? null) || !is_int($value[1] ?? null)) {
            throw new InvalidInput(sprintf('Rule "%s" value "%s" must be [numerator, denominator]', $rule->item(), $key));
        }

        return Ratio::of($value[0], $value[1]);
    }

    public static function int(Rule $rule, string $key): int
    {
        $value = $rule->values()[$key] ?? null;
        if (!is_int($value)) {
            throw new InvalidInput(sprintf('Rule "%s" value "%s" must be an integer', $rule->item(), $key));
        }

        return $value;
    }

    /**
     * @return non-empty-list<int>
     */
    public static function intList(Rule $rule, string $key): array
    {
        $value = $rule->values()[$key] ?? null;
        if (!is_array($value) || $value === [] || !array_is_list($value)) {
            throw new InvalidInput(sprintf('Rule "%s" value "%s" must be a non-empty list', $rule->item(), $key));
        }
        $list = [];
        foreach ($value as $item) {
            if (!is_int($item)) {
                throw new InvalidInput(sprintf('Rule "%s" value "%s" must contain integers only', $rule->item(), $key));
            }
            $list[] = $item;
        }

        return $list;
    }

    /**
     * @return non-empty-list<array{int, int|null}> pairs of an insured amount and the highest salary it covers
     */
    public static function gradeCeilings(Rule $rule, string $key): array
    {
        $value = $rule->values()[$key] ?? null;
        if (!is_array($value) || $value === [] || !array_is_list($value)) {
            throw new InvalidInput(sprintf('Rule "%s" value "%s" must be a non-empty list', $rule->item(), $key));
        }
        $list = [];
        foreach ($value as $pair) {
            $amount = is_array($pair) ? ($pair[0] ?? null) : null;
            $ceiling = is_array($pair) ? ($pair[1] ?? null) : null;
            if (!is_int($amount) || ($ceiling !== null && !is_int($ceiling))) {
                throw new InvalidInput(sprintf('Rule "%s" value "%s" must hold [amount, ceiling] pairs', $rule->item(), $key));
            }
            $list[] = [$amount, $ceiling];
        }

        return $list;
    }

    /**
     * Finds the lowest grade whose ceiling covers the salary; salaries above every ceiling take the top grade.
     *
     * @param non-empty-list<array{int, int|null}> $grades
     */
    public static function gradeFor(array $grades, int $salary): int
    {
        foreach ($grades as [$amount, $ceiling]) {
            if ($ceiling === null || $salary <= $ceiling) {
                return $amount;
            }
        }

        return $grades[array_key_last($grades)][0];
    }
}
