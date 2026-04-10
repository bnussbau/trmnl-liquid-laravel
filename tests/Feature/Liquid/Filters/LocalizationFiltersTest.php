<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Carbon\Carbon;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('l_word', function (): void {
    it('answers Spanish translation', function (): void {
        $template = '{{ "today" | l_word: "es-ES" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('hoy');
    });

    it('matches translation keys case-insensitively', function (): void {
        $template = '{{ "TODAY" | l_word: "es-ES" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('hoy');
    });

    it('answers Korean translation', function (): void {
        $template = '{{ "tomorrow" | l_word: "ko" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('내일');
    });

    it('treats a missing locale as english', function (): void {
        $template = '{{ "today" | l_word: missing }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('today');
    });

    it('answers an empty string for an empty word', function (): void {
        $content = $this->environment->parseString('{{ "" | l_word }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('');
    });

    it('returns the word when it has no translation', function (): void {
        $content = $this->environment->parseString('{{ "zzzz_not_a_key" | l_word: "fr" }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('zzzz_not_a_key');
    });
});

describe('l_date', function (): void {
    it('answers now as date/time', function (): void {
        $template = '{{ "now" | l_date: "%Y-%m-%d" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toMatch('/\d{4}-\d{2}-\d{2}/');
    });

    it('answers today as date/time', function (): void {
        $template = '{{ "today" | l_date: "%Y-%m-%d" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toMatch('/\d{4}-\d{2}-\d{2}/');
    });

    it('answers UNIX timestamp as date/time', function (): void {
        $template = '{{ 1770134949 | l_date: "%Y %b" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('2026 Feb');
    });

    it('answers short year and month', function (): void {
        $template = '{{ "2025-01-11" | l_date: "%y %b" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('25 Jan');
    });

    it('answers time using locale key', function (): void {
        $template = '{{ "2025-01-11T10:15" | l_date: "shorter" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('10:15 AM');
    });

    it('drops a liquid error when the filter result is assigned', function (): void {
        $template = <<<'LIQUID'
{% assign time = "dolore" | l_date: "%H:%M" %}
{% assign midnight = "1980-01-01" | l_date: "%H:%M" %}
{% if time != midnight %}[{{ time }}]{% endif %}
LIQUID;
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect(trim($content))->toBe('[]');
    });

    it('inlines a liquid error when the value has no time information', function (): void {
        $template = '{{ "aspernatur" | l_date: "%a, %b %-e" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('Liquid error: no time information in "aspernatur"');
    });

    it('answers short year and month with Korean translation', function (): void {
        $template = '{{ "2025-01-11" | l_date: "%y %b", "ko" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('25 1월');
    });

    it('names the weekday and month in the given locale like ruby', function (string $locale, string $format, string $expected): void {
        $template = '{{ "2026-12-03" | l_date: "'.$format.'", "'.$locale.'" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe($expected);
    })->with([
        'french' => ['fr', '%A %d %B', 'jeudi 03 décembre'],
        'austrian german' => ['de-AT', '%A, %-d. %B', 'Donnerstag, 3. Dezember'],
        'brazilian portuguese' => ['pt-BR', '%A %B', 'quinta-feira dezembro'],
    ]);

    it('parses a numeric string timestamp', function (): void {
        $content = $this->environment->parseString('{{ "1609459200" | l_date: "%Y" }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe(Carbon::createFromTimestamp(1609459200)->translatedFormat('Y'));
    });

    it('uses an ISO format when the format is not a preset', function (): void {
        $content = $this->environment->parseString('{{ "2020-01-02" | l_date: "YYYY" }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('2020');
    });
});
