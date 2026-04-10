<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Liquid\Parse\TrmnlExpressionParser;
use Bnussbau\TrmnlLiquid\Liquid\Parse\TrmnlTokenStream;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Parse\Token;
use Keepsuit\Liquid\Parse\TokenType;

it('parses a dotted integer lookup', function (): void {
    $lookup = parseExpression([
        new Token(TokenType::Identifier, 'obj', 1),
        new Token(TokenType::Dot, '.', 1),
        new Token(TokenType::Number, '12', 1),
    ]);

    expect($lookup->lookups)->toBe([12]);
});

it('joins a number and identifier after a dot', function (): void {
    $lookup = parseExpression([
        new Token(TokenType::Identifier, 'obj', 1),
        new Token(TokenType::Dot, '.', 1),
        new Token(TokenType::Number, '1', 1),
        new Token(TokenType::Identifier, 'h', 1),
    ]);

    expect($lookup->lookups)->toBe(['1h']);
});

it('rejects a dotted lookup that is not a name or number', function (): void {
    expect(fn (): mixed => parseExpression([
        new Token(TokenType::Identifier, 'obj', 1),
        new Token(TokenType::Dot, '.', 1),
        new Token(TokenType::OpenRound, '(', 1),
    ]))->toThrow(SyntaxException::class);
});

it('returns null when the expression is empty', function (): void {
    expect(parseExpression([]))->toBeNull();
});

function parseExpression(array $tokens): mixed
{
    return new TrmnlExpressionParser(new TrmnlTokenStream($tokens))->parseExpression();
}
