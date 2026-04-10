<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Bnussbau\TrmnlLiquid\TrmnlLiquid
 */
class TrmnlLiquid extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Bnussbau\TrmnlLiquid\TrmnlLiquid::class;
    }
}
