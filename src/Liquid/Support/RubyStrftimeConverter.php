<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Support;

/**
 * Converts Ruby/Shopify-style strftime format strings to PHP {@see \DateTimeInterface::format()} tokens,
 * matching the mapping used by Keepsuit Liquid's standard {@code date} filter.
 */
final class RubyStrftimeConverter
{
    /**
     * Placeholder replaced with {@code jS} (ordinal day) after Ruby directive conversion.
     */
    private const string ORDINAL_SENTINEL = '__TRMNL_ORDINAL_DAY__';

    /**
     * Ruby `%j` is the day of the year, 001-366. PHP `z` is 0-365, so the padded
     * day is substituted before the rest of the format is converted.
     *
     * Ruby `%N` is nanoseconds, which recipes use as a random seed (`"now" | date: "%N" | modulo: n`).
     * PHP keeps microseconds only, so a live time gets its last three digits from the monotonic clock;
     * a parsed time without fractional seconds stays all zeros as in Ruby.
     */
    public static function phpFormat(\DateTimeInterface $time, string $rubyStrftime): string
    {
        $dayOfYear = str_pad((string) ((int) $time->format('z') + 1), 3, '0', STR_PAD_LEFT);

        $nanoseconds = (int) $time->format('u') * 1000;
        if ($nanoseconds > 0) {
            $nanoseconds += hrtime(true) % 1000;
        }

        return self::toPhpFormat(str_replace(
            ['%j', '%N'],
            [$dayOfYear, str_pad((string) $nanoseconds, 9, '0', STR_PAD_LEFT)],
            $rubyStrftime,
        ));
    }

    /**
     * Convert a Ruby strftime string to PHP date format. Optionally maps {@code <<ordinal_day>>} to ordinal day.
     */
    public static function toPhpFormat(string $rubyStrftime): string
    {
        $format = str_replace('<<ordinal_day>>', self::ORDINAL_SENTINEL, $rubyStrftime);

        // Ruby's no-pad flag, before the padded directives. %-I must be rewritten
        // before format(), or PHP reads the bare I as a daylight-saving flag.
        $format = str_replace(
            ['%-d', '%-e', '%-m', '%-H', '%-k', '%-I', '%-l'],
            ['j', 'j', 'n', 'G', 'G', 'g', 'g'],
            $format,
        );

        $format = str_replace(
            ['at', '%a', '%A', '%d', '%e', '%u', '%w', '%V', '%W', '%b', '%h', '%B', '%m', '%y', '%Y', '%D', '%F', '%x', '%n', '%t', '%H', '%k', '%I', '%l', '%M', '%p', '%P', '%r', '%R', '%S', '%L', '%T', '%X', '%z', '%Z', '%c', '%s', '%%'],
            ['\a\t', 'D', 'l', 'd', 'j', 'N', 'w', 'W', 'W', 'M', 'M', 'F', 'm', 'y', 'Y', 'm/d/y', 'Y-m-d', 'm/d/y', "\n", "\t", 'H', 'G', 'h', 'g', 'i', 'A', 'a', 'h:i:s A', 'H:i', 's', 'v', 'H:i:s', 'H:i:s', 'O', 'T', 'D M j H:i:s Y', 'U', '%'],
            $format
        );

        return str_replace(self::ORDINAL_SENTINEL, 'jS', $format);
    }
}
