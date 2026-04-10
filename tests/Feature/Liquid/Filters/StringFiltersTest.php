<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('pluralize', function (): void {
    it('answers plural when count is zero', function (): void {
        $template = '{{ "book" | pluralize: 0 }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('0 books');
    });

    it('answers singular when count is one', function (): void {
        $template = '{{ "book" | pluralize: 1 }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('1 book');
    });

    it('answers plural when count is more than one', function (): void {
        $template = '{{ "book" | pluralize: 2 }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('2 books');
    });

    it('answers plural for complex word', function (): void {
        $template = '{{ "octopus" | pluralize: 3 }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('3 octopi');
    });

    it('answers singular for complex word', function (): void {
        $template = '{{ "person" | pluralize: 4 }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('4 people');
    });

    it('answers plural for alternate pluralization', function (): void {
        $template = '{{ "person" | pluralize: 4, plural: "humans" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('4 humans');
    });

    it('answers plural forms for negative counts', function (): void {
        expect(trim($this->environment->parseString('{{ "book" | pluralize: -1 }}')->render(new RenderContext(
            environment: $this->environment
        ))))->toBe('-1 books');

        expect(trim($this->environment->parseString('{{ "person" | pluralize: -5 }}')->render(new RenderContext(
            environment: $this->environment
        ))))->toBe('-5 people');
    });
});
