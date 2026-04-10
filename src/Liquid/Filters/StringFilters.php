<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Illuminate\Support\Pluralizer;
use Keepsuit\Liquid\Filters\FiltersProvider;

class StringFilters extends FiltersProvider
{
    public function pluralize(mixed $singular, mixed $count, mixed $plural = null): string
    {
        $singularStr = (string) $singular;
        $n = (int) $count;

        if ($plural !== null && $plural !== '') {
            $pluralStr = (string) $plural;
        } else {
            $pluralStr = match ($singularStr) {
                'octopus' => 'octopi',
                default => Pluralizer::plural($singularStr),
            };
        }

        if ($n === 1) {
            return sprintf('%d %s', $n, $singularStr);
        }

        return sprintf('%d %s', $n, $pluralStr);
    }
}
