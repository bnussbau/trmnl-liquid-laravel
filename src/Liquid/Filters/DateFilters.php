<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Bnussbau\TrmnlLiquid\Liquid\Support\LiquidTime;
use Bnussbau\TrmnlLiquid\Liquid\Support\RubyStrftimeConverter;
use Bnussbau\TrmnlLiquid\Liquid\Support\UnparseableTimeException;
use Carbon\Carbon;
use Keepsuit\Liquid\Filters\FiltersProvider;

class DateFilters extends FiltersProvider
{
    public function days_ago(mixed $value, string $timezone = 'Etc/UTC'): string
    {
        return Carbon::now($timezone)
            ->startOfDay()
            ->subDays((int) $value)
            ->toDateString();
    }

    public function ordinalize(mixed $value, string $strftimeFormat): string
    {
        try {
            $time = LiquidTime::parse($value);
        } catch (UnparseableTimeException $unparseableTimeException) {
            return $unparseableTimeException->liquidError();
        }

        return $time->format(RubyStrftimeConverter::phpFormat($time, $strftimeFormat));
    }
}
