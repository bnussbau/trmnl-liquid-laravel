<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Bnussbau\TrmnlLiquid\Liquid\Support\RubyStrftimeConverter;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Keepsuit\Liquid\Filters\FiltersProvider;

/**
 * Shopify-compatible coercions for Keepsuit standard filters that TypeError on
 * null/string inputs (common in TRMNL recipes when polling data is missing).
 */
final class CoercingStandardFilters extends FiltersProvider
{
    public function abs(mixed $input): int|float
    {
        return abs($this->toNumber($input));
    }

    public function append(mixed $input, mixed $append = ''): string
    {
        return $this->toLiquidString($input).$this->toLiquidString($append);
    }

    public function atLeast(mixed $input, mixed $minValue): int|float
    {
        $minimum = $this->toNumber($minValue);
        $result = $this->toNumber($input);

        return $minimum > $result ? $minimum : $result;
    }

    public function atMost(mixed $input, mixed $maxValue): int|float
    {
        $maximum = $this->toNumber($maxValue);
        $result = $this->toNumber($input);

        return $maximum < $result ? $maximum : $result;
    }

    public function dividedBy(mixed $input, mixed $operand): int|float
    {
        $left = $this->toNumber($input);
        $right = $this->toNumber($operand);

        if ($right == 0) {
            return 0;
        }

        $result = $left / $right;

        return is_int($left) && is_int($right) ? (int) $result : $result;
    }

    public function minus(mixed $input, mixed $operand): int|float
    {
        return $this->toNumber($input) - $this->toNumber($operand);
    }

    public function modulo(mixed $input, mixed $operand): int|float
    {
        $left = $this->toNumber($input);
        $right = $this->toNumber($operand);

        if ($right == 0) {
            return 0;
        }

        if (is_int($left) && is_int($right)) {
            return $left % $right;
        }

        return fmod((float) $left, (float) $right);
    }

    public function plus(mixed $input, mixed $operand): int|float
    {
        return $this->toNumber($input) + $this->toNumber($operand);
    }

    public function prepend(mixed $input, mixed $prepend = ''): string
    {
        return $this->toLiquidString($prepend).$this->toLiquidString($input);
    }

    public function ceil(mixed $input): int
    {
        return (int) ceil($this->toNumber($input));
    }

    public function floor(mixed $input): int
    {
        return (int) floor($this->toNumber($input));
    }

    public function round(mixed $input, mixed $precision = 0): int|float
    {
        $digits = (int) $this->toNumber($precision);
        $result = round($this->toNumber($input), $digits);

        return $digits === 0 ? (int) $result : $result;
    }

    public function replace(mixed $input, mixed $search = '', mixed $replace = ''): string
    {
        return str_replace(
            $this->toLiquidString($search),
            $this->toLiquidString($replace),
            $this->toLiquidString($input),
        );
    }

    public function replaceFirst(mixed $input, mixed $search = '', mixed $replace = ''): string
    {
        return Str::replaceFirst(
            $this->toLiquidString($search),
            $this->toLiquidString($replace),
            $this->toLiquidString($input),
        );
    }

    public function replaceLast(mixed $input, mixed $search = '', mixed $replace = ''): string
    {
        return Str::replaceLast(
            $this->toLiquidString($search),
            $this->toLiquidString($replace),
            $this->toLiquidString($input),
        );
    }

    public function date(mixed $input, mixed $format = null): mixed
    {
        if ($input === null || $input === '') {
            return $input;
        }

        if ($format === null || $format === '') {
            return $input;
        }

        if (is_numeric($input)) {
            $input = date('Y-m-d H:i:s', (int) $input);
        }

        if (is_string($input) && in_array(strtolower($input), ['now', 'today'], true)) {
            $input = Carbon::now();
        }

        if (is_string($input)) {
            try {
                $input = new \DateTime($input);
            } catch (\Throwable) {
                return $input;
            }
        }

        if (! $input instanceof \DateTimeInterface) {
            return $input;
        }

        return $input->format(RubyStrftimeConverter::phpFormat($input, (string) $format));
    }

    public function sort(mixed $input, mixed $property = null): array
    {
        $input = match (true) {
            is_array($input) && ! array_is_list($input) => [$input],
            is_array($input) => $input,
            is_iterable($input) => iterator_to_array($input),
            $input === null || $input === false => [],
            default => [$input],
        };

        $keys = [];
        foreach ($input as $index => $item) {
            $keys[$index] = $property === null || $property === ''
                ? $item
                : $this->propertyValue($item, (string) $property);
        }

        uasort($keys, fn (mixed $left, mixed $right): int => match (true) {
            $left === $right => 0,
            $left === null => 1,
            $right === null => -1,
            is_string($left) && is_string($right) => strcmp($left, $right),
            is_numeric($left) && is_numeric($right) => $left <=> $right,
            default => strcmp((string) $left, (string) $right),
        });

        $sorted = [];
        foreach (array_keys($keys) as $key) {
            $sorted[] = $input[$key];
        }

        return $sorted;
    }

    public function times(mixed $input, mixed $operand): int|float
    {
        return $this->toNumber($input) * $this->toNumber($operand);
    }

    public function first(mixed $input): mixed
    {
        if (is_array($input) && $input !== [] && ! array_is_list($input)) {
            return null;
        }

        $list = $this->toList($input);

        return $list[0] ?? null;
    }

    public function last(mixed $input): mixed
    {
        $list = $this->toList($input);

        if ($list === []) {
            return null;
        }

        return $list[array_key_last($list)];
    }

    public function join(mixed $input, mixed $glue = ' '): string
    {
        return implode(
            $this->toLiquidString($glue),
            array_map($this->toLiquidString(...), $this->toList($input)),
        );
    }

    public function map(mixed $input, mixed $property): mixed
    {
        $prop = (string) $property;

        if ($input === null || $input === false) {
            return [];
        }

        if (is_array($input) && ! array_is_list($input)) {
            return [$input[$prop] ?? null];
        }

        return array_map(
            fn (mixed $item): mixed => $this->propertyValue($item, $prop),
            $this->toList($input),
        );
    }

    public function where(mixed $input, mixed $property, mixed $targetValue = null): array
    {
        $prop = (string) $property;

        return array_values(array_filter(
            $this->toList($input),
            fn (mixed $item): bool => $this->propertyMatches($item, $prop, $targetValue),
        ));
    }

    private function toNumber(mixed $value): int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return 0;
            }

            if (preg_match('/\A-?\d+\.\d+\z/', $trimmed) === 1) {
                return (float) $trimmed;
            }

            if (is_numeric($trimmed)) {
                return str_contains($trimmed, '.') ? (float) $trimmed : (int) $trimmed;
            }

            return (int) $trimmed;
        }

        return 0;
    }

    private function toLiquidString(mixed $value): string
    {
        if ($value === null || $value === false) {
            return '';
        }

        if (is_array($value)) {
            return implode('', array_map(
                fn (mixed $item): string => is_scalar($item) || $item === null ? (string) $item : '',
                $value,
            ));
        }

        if (is_object($value) && ! $value instanceof \Stringable) {
            return '';
        }

        return (string) $value;
    }

    /**
     * @return list<mixed>
     */
    private function toList(mixed $input): array
    {
        if ($input === null || $input === false) {
            return [];
        }

        if (is_string($input)) {
            return $input === '' ? [] : str_split($input);
        }

        if ($input instanceof \Traversable) {
            return iterator_to_array($input, preserve_keys: false);
        }

        if (is_array($input)) {
            return array_is_list($input) ? $input : array_values($input);
        }

        return [];
    }

    private function propertyValue(mixed $item, string $property): mixed
    {
        if (is_array($item)) {
            return $item[$property] ?? null;
        }

        if (is_object($item)) {
            return $item->{$property} ?? null;
        }

        return null;
    }

    private function propertyMatches(mixed $item, string $property, mixed $targetValue): bool
    {
        $value = $this->propertyValue($item, $property);

        if ($targetValue === null) {
            return ! in_array($value, [false, null, '', []], true);
        }

        return $value === $targetValue;
    }
}
