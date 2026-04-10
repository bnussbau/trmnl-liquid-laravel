<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Bnussbau\TrmnlLiquid\Liquid\Support\CurrencyLocaleFormats;
use Illuminate\Support\Str;
use Keepsuit\Liquid\Filters\FiltersProvider;

class NumberFilters extends FiltersProvider
{
    public function number_with_delimiter(mixed $number, string $delimiter = ',', string $separator = '.'): string
    {
        return $this->rubyStyleNumberWithDelimiter($number, $delimiter, $separator);
    }

    /**
     * Match trmnl-liquid: a known locale selects that locale's currency unit and
     * `%u`/`%n` format. Anything else is the unit. Delimiter and separator always
     * come from the arguments, so they override the locale defaults.
     */
    public function number_to_currency(
        mixed $number,
        string $unitOrLocale = '$',
        string $delimiter = ',',
        string $separator = '.',
        int $precision = 2,
    ): string {
        $value = trim(is_string($number) ? $number : (string) $number);
        $negative = str_starts_with($value, '-');

        if ($negative) {
            $value = substr($value, 1);
        }

        $locale = CurrencyLocaleFormats::FORMATS[$unitOrLocale] ?? null;

        if ($locale !== null) {
            $unit = $locale['unit'];
            $format = $locale['format'];
            $negativeFormat = $locale['negative_format'];
        } else {
            $unit = $unitOrLocale;
            $format = '%u%n';
            $negativeFormat = '-%u%n';
        }

        $formatted = $this->formatCurrencyAmount($value, $delimiter, $separator, $precision);

        return strtr($negative ? $negativeFormat : $format, [
            '%n' => $formatted,
            '%u' => $unit,
        ]);
    }

    private function formatCurrencyAmount(string $number, string $delimiter, string $separator, int $precision): string
    {
        if (! preg_match('/\A\d+(\.\d+)?\z/', $number)) {
            return $number;
        }

        $result = $this->rubyStyleNumberWithDelimiter($number, $delimiter, $separator);

        if ($precision <= 0) {
            return explode($separator, $result, 2)[0];
        }

        $parts = explode($separator, $result, 2);
        $cents = Str::padRight(Str::substr($parts[1] ?? '', 0, $precision), $precision, '0');

        return $parts[0].$separator.$cents;
    }

    private function rubyStyleNumberWithDelimiter(mixed $number, string $delimiter, string $separator): string
    {
        $value = is_string($number) ? $number : (string) $number;

        if (! preg_match('/\A-?\d+(\.\d+)?\z/', $value)) {
            return $value;
        }

        [$integer, $fractional] = array_pad(explode('.', $value, 2), 2, null);

        $negative = Str::startsWith($integer, '-');
        if ($negative) {
            $integer = Str::substr($integer, 1);
        }

        $chunks = str_split(strrev($integer), 3);
        $integerWithDelimiters = strrev(implode($delimiter, $chunks));
        if ($negative) {
            $integerWithDelimiters = '-'.$integerWithDelimiters;
        }

        if ($fractional !== null && $fractional !== '') {
            return $integerWithDelimiters.$separator.$fractional;
        }

        return $integerWithDelimiters;
    }
}
