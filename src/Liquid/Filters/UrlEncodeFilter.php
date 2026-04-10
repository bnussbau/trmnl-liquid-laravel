<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Keepsuit\Liquid\Filters\FiltersProvider;
use Keepsuit\Liquid\Filters\StandardFilters;

/**
 * Overrides Keepsuit {@see StandardFilters::urlEncode} for array inputs:
 * JSON-encodes hashes before percent-encoding (matches legacy TRMNL app behavior).
 */
final class UrlEncodeFilter extends FiltersProvider
{
    private const int JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function urlEncode(string|int|float|array|null $input): string
    {
        $payload = is_array($input)
            ? $this->jsonForUrl($input)
            : (string) ($input ?? '');

        return urlencode($payload);
    }

    private function jsonForUrl(array $input): string
    {
        $json = json_encode($input, self::JSON_FLAGS);

        return $json === false ? '' : $json;
    }
}
