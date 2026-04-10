<?php

declare(strict_types=1);

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('it uses strict types')
    ->expect('Bnussbau\\TrmnlLiquid')
    ->toUseStrictTypes();
