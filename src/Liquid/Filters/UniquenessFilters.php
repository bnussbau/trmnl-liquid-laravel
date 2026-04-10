<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Keepsuit\Liquid\Filters\FiltersProvider;

class UniquenessFilters extends FiltersProvider
{
    public function append_random(mixed $value): string
    {
        return sprintf('%s%s', $value, bin2hex(random_bytes(2)));
    }
}
