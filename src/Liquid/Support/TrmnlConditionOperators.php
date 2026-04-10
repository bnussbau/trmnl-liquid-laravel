<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Support;

use Keepsuit\Liquid\Condition\Condition;

/**
 * Shopify throws when comparing mixed types with {@see <}, {@see >}, {@see <=}, or {@see >=}.
 * TRMNL recipes commonly compare numeric strings (or faker stubs) with integers.
 */
final class TrmnlConditionOperators
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        foreach (['>', '>=', '<', '<='] as $operator) {
            Condition::registerOperator($operator, fn (mixed $left, mixed $right): bool => self::compare($left, $right, $operator));
        }

        self::$registered = true;
    }

    private static function compare(mixed $left, mixed $right, string $operator): bool
    {
        if ($left === null || $right === null) {
            return false;
        }

        if (is_numeric($left) && is_numeric($right)) {
            $left += 0;
            $right += 0;
        } elseif (gettype($left) !== gettype($right)) {
            $left = (string) $left;
            $right = (string) $right;
        }

        return match ($operator) {
            '>' => $left > $right,
            '>=' => $left >= $right,
            '<' => $left < $right,
            '<=' => $left <= $right,
            default => false,
        };
    }
}
