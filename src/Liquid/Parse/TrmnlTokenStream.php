<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Parse;

use Closure;
use Keepsuit\Liquid\Nodes\Variable;
use Keepsuit\Liquid\Parse\TokenStream;
use Keepsuit\Liquid\Parse\TokenType;

class TrmnlTokenStream extends TokenStream
{
    public function expression(): mixed
    {
        return new TrmnlExpressionParser($this)->parseExpression();
    }

    public function variable(): Variable
    {
        return new TrmnlVariableParser($this)->parseVariable();
    }

    /**
     * @param  TokenType|Closure(mixed): bool  $check
     */
    public function sliceUntil(Closure|TokenType $check): TokenStream
    {
        $sliced = parent::sliceUntil($check);

        return new self($sliced->toArray(), $this->source ?? null);
    }
}
