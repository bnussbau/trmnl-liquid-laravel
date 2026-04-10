<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Liquid\Support\RubyNumber;

it('formats non-finite numbers the way ruby prints them', function (): void {
    expect(RubyNumber::format(INF))->toBe('Infinity')
        ->and(RubyNumber::format(-INF))->toBe('-Infinity')
        ->and(RubyNumber::format(NAN))->toBe('NaN');
});
