<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

final class LiquidTime
{
    public static function parse(mixed $value): CarbonInterface
    {
        if ($value === 'now' || $value === 'today') {
            return Carbon::now();
        }

        if (is_int($value)) {
            return Carbon::createFromTimestamp($value);
        }

        if (is_string($value) && $value !== '' && ctype_digit($value)) {
            return Carbon::createFromTimestamp((int) $value);
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            throw UnparseableTimeException::forValue($value);
        }
    }
}
