<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;

/**
 * Loads rule versions from `<directory>/<item>/<effective date>.php`; each file returns an array.
 */
final class FileRuleRepository implements RuleRepository
{
    private function __construct(private readonly InMemoryRuleRepository $rules)
    {
    }

    public static function builtIn(): self
    {
        return self::fromDirectory(dirname(__DIR__, 2) . '/resources/rules');
    }

    public static function fromDirectory(string $directory): self
    {
        if (!is_dir($directory)) {
            throw new InvalidInput(sprintf('Rule directory not found: %s', $directory));
        }

        $rules = [];
        $files = glob($directory . '/*/*.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            $rules[] = self::load($file);
        }

        return new self(new InMemoryRuleRepository($rules));
    }

    public function resolve(string $item, DateTimeImmutable $date): Rule
    {
        return $this->rules->resolve($item, $date);
    }

    private static function load(string $file): Rule
    {
        $data = require $file;
        if (!is_array($data)) {
            throw new InvalidInput(sprintf('Rule file must return an array: %s', $file));
        }

        $item = $data['item'] ?? null;
        $sources = $data['sources'] ?? null;
        $values = $data['values'] ?? null;
        if (!is_string($item) || !is_array($sources) || !is_array($values)) {
            throw new InvalidInput(sprintf('Rule file is missing item, sources or values: %s', $file));
        }
        if (basename(dirname($file)) !== $item) {
            throw new InvalidInput(sprintf('Rule file is in the wrong folder for item "%s": %s', $item, $file));
        }

        $list = [];
        foreach ($sources as $source) {
            if (!is_array($source) || !is_string($source['title'] ?? null) || !is_string($source['url'] ?? null) || !is_string($source['sha256'] ?? null)) {
                throw new InvalidInput(sprintf('Rule source needs title, url and sha256: %s', $file));
            }
            $list[] = new RuleSource($source['title'], $source['url'], $source['sha256']);
        }

        /** @var array<string, mixed> $values */
        return new Rule(
            $item,
            self::date($data['effective_from'] ?? null, $file),
            ($data['effective_to'] ?? null) === null ? null : self::date($data['effective_to'], $file),
            $list,
            $values
        );
    }

    private static function date(mixed $value, string $file): DateTimeImmutable
    {
        $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidInput(sprintf('Invalid date in rule file: %s', $file));
        }

        return $date;
    }
}
