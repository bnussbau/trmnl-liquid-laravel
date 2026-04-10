<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('number_with_delimiter', function (): void {
    it('answers comma delimiter', function (): void {
        $template = '{{ 1234 | number_with_delimiter }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('1,234');
    });

    it('answers period delimiter', function (): void {
        $template = '{{ 1234 | number_with_delimiter: "." }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('1.234');
    });

    it('answers space and comma', function (): void {
        $template = '{{ 1234.57 | number_with_delimiter: " ", "," }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('1 234,57');
    });

    it('answers space as thousands separator for one million', function (): void {
        $template = '{{ 1000000 | number_with_delimiter: " " }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('1 000 000');
    });

    it('leaves a non-numeric string unchanged', function (): void {
        $content = $this->environment->parseString('{{ "n/a" | number_with_delimiter }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('n/a');
    });

    it('formats a negative number', function (): void {
        $content = $this->environment->parseString('{{ -1234.5 | number_with_delimiter }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('-1,234.5');
    });
});

describe('number_to_currency', function (): void {
    it('answers USD', function (): void {
        $template = '{{ 10420 | number_to_currency }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('$10,420.00');
    });

    it('answers pounds', function (): void {
        $template = '{{ 152350.69 | number_to_currency: "£" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('£152,350.69');
    });

    it('answers pounds with period and comma', function (): void {
        $template = '{{ 1234.57 | number_to_currency: "£", ".", "," }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('£1.234,57');
    });

    it('answers Krones', function (): void {
        $template = '{{ 567 | number_to_currency: "sv" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('567.00 kr');
    });

    it('answers Swedish locale with explicit thousands and decimal separators', function (): void {
        $template = '{{ 1234.57 | number_to_currency: "sv", ".", "," }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('1.234,57 kr');
    });

    it('answers en-GB locale with pound symbol', function (): void {
        $template = '{{ 1234.57 | number_to_currency: "en-GB" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('£1,234.57');
    });

    it('answers custom format', function (): void {
        $template = '{{ 123 | number_to_currency: "tbd" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('tbd123.00');
    });

    it('drops the cents when precision is zero', function (): void {
        $content = $this->environment->parseString('{{ 1234.5 | number_to_currency: "$", ",", ".", 0 }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('$1,234');
    });
});
