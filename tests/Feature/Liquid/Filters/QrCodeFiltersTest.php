<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('qr_code', function (): void {
    it('returns empty SVG payload when the input is empty', function (): void {
        $template = '{{ missing | qr_code }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('');
    });

    it('answers SVG with defaults', function (): void {
        $template = '{{ "Test" | qr_code }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        $element = new DOMDocument;
        $element->loadXML($content);

        $root = $element->documentElement;
        expect($root->tagName)->toBe('svg');
        expect($root->getAttribute('xmlns'))->toBe('http://www.w3.org/2000/svg')
            ->and($root->getAttribute('xmlns:xlink'))->toBe('http://www.w3.org/1999/xlink')
            ->and($root->getAttribute('xmlns:ev'))->toBe('http://www.w3.org/2001/xml-events')
            ->and($root->getAttribute('version'))->toBe('1.1')
            ->and($root->getAttribute('shape-rendering'))->toBe('crispEdges')
            ->and($root->getAttribute('class'))->toBe('qr-code')
            ->and($root->getAttribute('viewBox'))->toBe('0 0 231 231');
    });

    it('answers SVG for size and 7% level', function (): void {
        $template = '{{ "Test" | qr_code: 11, "l" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        $element = new DOMDocument;
        $element->loadXML($content);

        $root = $element->documentElement;
        $attrs = [];
        foreach ($root->attributes as $a) {
            $attrs[$a->name] = $a->value;
        }

        expect($attrs['viewBox'])->toBe('0 0 231 231');
    });

    it('answers SVG for the M error correction level', function (): void {
        $content = $this->environment->parseString('{{ "hi" | qr_code: 2, "m" }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toContain('<svg');
    });

    it('answers SVG for the Q error correction level', function (): void {
        $content = $this->environment->parseString('{{ "hi" | qr_code: 2, "q" }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toContain('<svg');
    });

    it('answers SVG for size and invalid level', function (): void {
        $template = '{{ "Test" | qr_code: 11, "BOGUS" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        $element = new DOMDocument;
        $element->loadXML($content);

        $root = $element->documentElement;
        $attrs = [];
        foreach ($root->attributes as $a) {
            $attrs[$a->name] = $a->value;
        }

        expect($attrs['viewBox'])->toBe('0 0 231 231');
    });

    it('answers SVG with width and height when view box is fixed', function (): void {
        $template = '{{ "Test" | qr_code: 11, "", "fixed" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        $element = new DOMDocument;
        $element->loadXML($content);

        $root = $element->documentElement;
        expect($root->getAttribute('xmlns'))->toBe('http://www.w3.org/2000/svg')
            ->and($root->getAttribute('xmlns:xlink'))->toBe('http://www.w3.org/1999/xlink')
            ->and($root->getAttribute('xmlns:ev'))->toBe('http://www.w3.org/2001/xml-events')
            ->and($root->getAttribute('version'))->toBe('1.1')
            ->and($root->getAttribute('shape-rendering'))->toBe('crispEdges')
            ->and($root->getAttribute('class'))->toBe('qr-code')
            ->and($root->getAttribute('height'))->toBe('231')
            ->and($root->getAttribute('width'))->toBe('231')
            ->and($root->getAttribute('viewBox'))->toBe('');
    });
});
