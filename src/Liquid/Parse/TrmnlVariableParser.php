<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Parse;

use Bnussbau\TrmnlLiquid\Liquid\Nodes\TrmnlVariable;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Nodes\Variable;
use Keepsuit\Liquid\Parse\Token;
use Keepsuit\Liquid\Parse\TokenType;
use Keepsuit\Liquid\Parse\VariableParser;

class TrmnlVariableParser extends VariableParser
{
    public function parseVariable(): Variable
    {
        $currentToken = $this->tokenStream->current();

        if (! $currentToken instanceof Token) {
            throw SyntaxException::unexpectedEndOfTemplate();
        }

        $expression = $this->tokenStream->expression();

        $filters = [];
        while ($this->consumeFilterSeparator()) {
            if ($this->isFilterListTerminator()) {
                break;
            }

            $filterName = $this->tokenStream->consume(TokenType::Identifier)->data;
            $filterArgs = $this->consumeFilterArguments();
            $filters[] = $this->parseFilterExpressions($filterName, $filterArgs);
        }

        return new TrmnlVariable(
            name: $expression,
            filters: $filters,
        )->setLineNumber($currentToken->lineNumber);
    }

    private function consumeFilterSeparator(): bool
    {
        if ($this->tokenStream->consumeOrFalse(TokenType::Pipe)) {
            return true;
        }

        if ($this->tokenStream->look(TokenType::Colon) && $this->tokenStream->look(TokenType::Identifier, 1)) {
            $this->tokenStream->consume(TokenType::Colon);

            return true;
        }

        return false;
    }

    /**
     * @return list<mixed>
     */
    private function consumeFilterArguments(): array
    {
        if ($this->tokenStream->consumeOrFalse(TokenType::Colon) || $this->looksLikeFilterArgument()) {
            return $this->parseFilterArgs();
        }

        if ($this->tokenStream->consumeOrFalse(TokenType::Comma)) {
            return $this->parseFilterArgs();
        }

        return [];
    }

    /**
     * Ruby lax mode keeps only the first token of each filter argument, so
     * `default: Esthio Schoolmenu` reads as `default: Esthio`.
     *
     * @return list<mixed>
     */
    protected function parseFilterArgs(): array
    {
        $filterArgs = [$this->tokenStream->argument()];
        $this->skipStrayArgumentTokens();

        while ($this->tokenStream->consumeOrFalse(TokenType::Comma)) {
            if ($this->tokenStream->isEnd() || $this->tokenStream->look(TokenType::VariableEnd)) {
                throw SyntaxException::unexpectedEndOfTemplate();
            }

            $filterArgs[] = $this->tokenStream->argument();
            $this->skipStrayArgumentTokens();
        }

        return $filterArgs;
    }

    /**
     * Drops bare words left after an argument, only when they run up to a `,`, `|` or `}}`,
     * so tag syntax such as `and`, `contains` or `reversed` is never swallowed.
     */
    private function skipStrayArgumentTokens(): void
    {
        $count = 0;

        while ($this->tokenStream->look(TokenType::Identifier, $count)
            || $this->tokenStream->look(TokenType::Number, $count)
            || $this->tokenStream->look(TokenType::String, $count)) {
            $count++;
        }

        if ($count === 0) {
            return;
        }

        if (! $this->tokenStream->look(TokenType::Comma, $count)
            && ! $this->tokenStream->look(TokenType::Pipe, $count)
            && ! $this->tokenStream->look(TokenType::VariableEnd, $count)) {
            return;
        }

        $this->tokenStream->jump($count);
    }

    private function isFilterListTerminator(): bool
    {
        return $this->tokenStream->isEnd()
            || $this->tokenStream->look(TokenType::VariableEnd)
            || $this->tokenStream->look(TokenType::BlockEnd)
            || ! $this->tokenStream->look(TokenType::Identifier);
    }

    private function looksLikeFilterArgument(): bool
    {
        return $this->tokenStream->look(TokenType::Number)
            || $this->tokenStream->look(TokenType::String)
            || $this->tokenStream->look(TokenType::Identifier)
            || $this->tokenStream->look(TokenType::OpenRound)
            || $this->tokenStream->look(TokenType::OpenSquare);
    }
}
