<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Tags\Concerns;

use Keepsuit\Liquid\Condition\Condition;
use Keepsuit\Liquid\Parse\TagParseContext;
use Keepsuit\Liquid\Parse\TokenStream;
use Keepsuit\Liquid\Parse\TokenType;

/**
 * Keepsuit's if/unless tags parse operands with {@see TokenStream::expression()},
 * which stops before `|` and leaves trailing `| filter` tokens (invalid).
 * TRMNL templates use Shopify-style `{% if a == b | plus: 0 %}`; use {@see TokenStream::variable()} instead.
 */
trait ParsesConditionalOperandsWithFilters
{
    protected function parseComparison(TagParseContext $bodySection): Condition
    {
        if ($this->isParenthesizedCondition($bodySection->params)) {
            return $this->parseParenthesizedCondition($bodySection);
        }

        $a = $bodySection->params->variable();

        if ($operator = $bodySection->params->consumeOrFalse(TokenType::Comparison)) {
            $b = $bodySection->params->variable();

            return new Condition($a, $operator->data, $b);
        }

        return new Condition($a);
    }

    /**
     * Shopify-style grouped conditions: `{% if a and (b == nil or c < d) %}`.
     * Ranges `(start..end)` and grouped filters `(x | plus: 1)` stay variables.
     */
    private function isParenthesizedCondition(TokenStream $params): bool
    {
        if (! $params->look(TokenType::OpenRound)) {
            return false;
        }

        return ! $params->look(TokenType::DotDot, 2)
            && ! $params->look(TokenType::Pipe, 2);
    }

    private function parseParenthesizedCondition(TagParseContext $bodySection): Condition
    {
        $bodySection->params->consume(TokenType::OpenRound);
        $condition = $this->parseBinaryComparison($bodySection);
        $bodySection->params->consume(TokenType::CloseRound);

        return $condition;
    }
}
