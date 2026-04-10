<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Support;

final class RubyNumber
{
    /**
     * Ruby prints whole floats with a trailing `.0` (`30.0.to_s`), and uses a
     * longer decimal than PHP's `(string)` cast (`66.66666666666667`).
     */
    public static function format(float $value): string
    {
        if (! is_finite($value)) {
            return match (true) {
                is_nan($value) => 'NaN',
                $value > 0 => 'Infinity',
                default => '-Infinity',
            };
        }

        $encoded = json_encode($value, JSON_PRESERVE_ZERO_FRACTION);

        return is_string($encoded) ? $encoded : (string) $value;
    }
}
