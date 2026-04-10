<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Liquid\Parse\TrmnlMarkupNormalizer;

it('keeps an unclosed liquid region as written', function (): void {
    expect(TrmnlMarkupNormalizer::normalize('{% assign x = 1'))->toBe('{% assign x = 1');
});

it('keeps an escaped quote inside a liquid string', function (): void {
    expect(TrmnlMarkupNormalizer::normalize('{% assign x = "a\\"b" %}'))->toBe('{% assign x = "a\\"b" %}');
});

it('unwraps an output nested in tag markup', function (): void {
    expect(TrmnlMarkupNormalizer::normalize('{% assign x = {{a.b}} %}'))->toBe('{% assign x = a.b %}');
});

it('reads a spaced output nested in tag markup as nil', function (): void {
    expect(TrmnlMarkupNormalizer::normalize('{% assign x = {{ a.b }} | plus: 1 %}'))->toBe('{% assign x = nil | plus: 1 %}');
});

it('keeps braces inside a quoted string in tag markup', function (): void {
    expect(TrmnlMarkupNormalizer::normalize('{% assign x = "{{a}}" %}'))->toBe('{% assign x = "{{a}}" %}');
});
