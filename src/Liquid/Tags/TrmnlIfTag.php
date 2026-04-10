<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Tags;

use Bnussbau\TrmnlLiquid\Liquid\Tags\Concerns\ParsesConditionalOperandsWithFilters;
use Keepsuit\Liquid\Tags\IfTag;

/**
 * If tag that allows filter chains on operands (e.g. `{% if x == y | plus: 0 %}`).
 */
class TrmnlIfTag extends IfTag
{
    use ParsesConditionalOperandsWithFilters;
}
