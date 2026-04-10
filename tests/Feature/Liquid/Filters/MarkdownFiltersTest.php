<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('markdown_to_html', function (): void {
    it('answers HTML', function (): void {
        $template = <<<'LIQUID'
{% assign markdown = "This is a *test* and [here's a link](https://test.io)." %}
{{ markdown | markdown_to_html }}
LIQUID;

        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect(trim($content))->toBe(
            '<p>This is a <em>test</em> and <a href="https://test.io">here\'s a link</a>.</p>'
        );
    });

    it('answers empty string when given no content', function (): void {
        $template = '{{ empty_var | markdown_to_html }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect(trim($content))->toBe('');
    });

    it('strips html when chained with strip_html', function (): void {
        $template = <<<'LIQUID'
{% assign markdown = "This is *crazy* and [here's a link](https://somewhere.com)." %}
{{ markdown | markdown_to_html | strip_html }}
LIQUID;

        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect(trim($content))->toBe("This is crazy and here's a link.");
    });
});
