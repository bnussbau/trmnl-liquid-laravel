<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('append_random', function (): void {
    it('appends random hex', function (): void {
        $template = '{% assign chart_id = "chart-" | append_random %}{{ chart_id }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toStartWith('chart-')
            ->and(strlen($content))->toBe(10);
    });
});
