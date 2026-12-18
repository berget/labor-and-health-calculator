<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Exception;

use InvalidArgumentException;

/**
 * Raised when a value cannot be represented or a calculation cannot be done safely.
 */
final class InvalidInput extends InvalidArgumentException
{
}
