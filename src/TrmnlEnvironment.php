<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid;

use Bnussbau\TrmnlLiquid\Liquid\Parse\TrmnlParseContext;
use Bnussbau\TrmnlLiquid\Liquid\Support\TrmnlConditionOperators;
use Keepsuit\Liquid\Environment;
use Keepsuit\Liquid\Parse\ParseContext;

class TrmnlEnvironment extends Environment
{
    public function newParseContext(): ParseContext
    {
        TrmnlConditionOperators::register(); 

        return new TrmnlParseContext(environment: $this);
    }
}
