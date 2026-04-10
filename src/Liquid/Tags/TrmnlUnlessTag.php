<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Tags;

use Bnussbau\TrmnlLiquid\Liquid\Tags\Concerns\ParsesConditionalOperandsWithFilters;
use Keepsuit\Liquid\Tags\UnlessTag;

/**
 * Unless tag that allows filter chains on operands (same as {@see TrmnlIfTag}).
 */
class TrmnlUnlessTag extends UnlessTag
{
    use ParsesConditionalOperandsWithFilters;
}
