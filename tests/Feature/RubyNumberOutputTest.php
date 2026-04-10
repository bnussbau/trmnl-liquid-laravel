<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

it('prints a whole float with a trailing zero', function (): void {
    $content = $this->environment->parseString('{{ 30.0 }}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('30.0');
});

it('prints an integer without a decimal', function (): void {
    $content = $this->environment->parseString('{{ 30 }}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('30');
});

it('prints a fractional float', function (): void {
    $content = $this->environment->parseString('{{ 2.35 }}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('2.35');
});

it('prints a repeating float with ruby precision', function (): void {
    $content = $this->environment->parseString('{{ value }}')->render(new RenderContext(
        data: ['value' => 200 / 3],
        environment: $this->environment
    ));

    expect($content)->toBe('66.66666666666667');
});
