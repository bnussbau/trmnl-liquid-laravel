<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Facades\TrmnlLiquid as TrmnlLiquidFacade;
use Bnussbau\TrmnlLiquid\TrmnlLiquid;

it('resolves the package facade', function (): void {
    expect(TrmnlLiquidFacade::getFacadeRoot())->toBeInstanceOf(TrmnlLiquid::class);
});
