<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Parse;

use Bnussbau\TrmnlLiquid\Liquid\Nodes\TrmnlVariableLookup;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Nodes\BracketKey;
use Keepsuit\Liquid\Nodes\Literal;
use Keepsuit\Liquid\Nodes\RangeLookup;
use Keepsuit\Liquid\Nodes\VariableLookup;
use Keepsuit\Liquid\Parse\ExpressionParser;
use Keepsuit\Liquid\Parse\Token;
use Keepsuit\Liquid\Parse\TokenType;

class TrmnlExpressionParser extends ExpressionParser
{
    public function parseExpression(): mixed
    {
        $token = $this->tokenStream->current();

        if (! $token instanceof Token) {
            return null;
        }

        if ($token->type === TokenType::OpenSquare) {
            return $this->parseDynamicVariable();
        }

        return parent::parseExpression();
    }

    protected function parseVariable(): VariableLookup
    {
        $name = $this->tokenStream->consume(TokenType::Identifier)->data;

        return new TrmnlVariableLookup($name, $this->parseVariableLookups($name));
    }

    protected function parseVariableLookups(string $variableName = ''): array
    {
        $lookups = [];

        while (true) {
            if ($this->tokenStream->consumeOrFalse(TokenType::Dot)) {
                $lookups[] = $this->parseDottedLookup();

                continue;
            }

            if ($this->tokenStream->consumeOrFalse(TokenType::OpenSquare)) {
                $expression = $this->tokenStream->expression();
                $lookups[] = match (true) {
                    is_string($expression) && in_array($expression, VariableLookup::FILTER_METHODS, true) => new BracketKey($expression),
                    is_string($expression), is_int($expression), $expression instanceof VariableLookup => $expression,
                    default => throw new SyntaxException(sprintf(
                        'Invalid variable lookup: %s[%s]',
                        $variableName,
                        match (true) {
                            $expression instanceof Literal => $expression->value,
                            $expression instanceof RangeLookup => $expression->toString(),
                            is_bool($expression) => $expression ? 'true' : 'false',
                            $expression === null => 'nil',
                            default => (string) $expression,
                        },
                    )),
                };
                $this->tokenStream->consume(TokenType::CloseSquare);

                if ($this->looksLikeMissingDotProperty()) {
                    $lookups[] = $this->tokenStream->consume(TokenType::Identifier)->data;
                }

                continue;
            }

            break;
        }

        return $lookups;
    }

    private function parseDynamicVariable(): TrmnlVariableLookup
    {
        $this->tokenStream->consume(TokenType::OpenSquare);
        $name = $this->tokenStream->expression();
        $this->tokenStream->consume(TokenType::CloseSquare);

        return new TrmnlVariableLookup('', $this->parseVariableLookups(''), $name);
    }

    private function parseDottedLookup(): string|int|float
    {
        if ($this->tokenStream->look(TokenType::Number)) {
            $number = $this->tokenStream->consume(TokenType::Number)->data;

            if ($this->tokenStream->look(TokenType::Identifier)) {
                return $number.$this->tokenStream->consume(TokenType::Identifier)->data;
            }

            return str_contains($number, '.') ? (float) $number : (int) $number;
        }

        if ($this->tokenStream->look(TokenType::Identifier)) {
            return $this->tokenStream->consume(TokenType::Identifier)->data;
        }

        throw SyntaxException::unexpectedTokenType(
            TokenType::Identifier,
            $this->tokenStream->consume()->type,
        );
    }

    private function looksLikeMissingDotProperty(): bool
    {
        if (! $this->tokenStream->look(TokenType::Identifier)) {
            return false;
        }

        $data = $this->tokenStream->current()?->data;

        return ! in_array($data, ['and', 'or', 'contains', 'in'], true);
    }
}
