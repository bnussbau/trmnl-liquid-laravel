<?php

declare(strict_types=1);

/**
 * Ordinalize suffix matrix ported from php_impl/tests/Filters/DateTest.php (fixed calendar dates).
 */

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Carbon\Carbon;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('days_ago', function (): void {
    it('renders default format', function (): void {
        $template = '{{ 3 | days_ago }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe(Carbon::now('Etc/UTC')->subDays(3)->toDateString());
    });

    it('renders with custom time zone', function (): void {
        $template = '{{ 10 | days_ago: "Europe/London" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe(Carbon::now('Europe/London')->subDays(10)->toDateString());
    });

    it('renders custom format', function (): void {
        $template = '{{ 5 | days_ago | date: "%b %d, %Y" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect(trim($content))->toBe(
            Carbon::now('Etc/UTC')->subDays(5)->format('M d, Y')
        );
    });
});

describe('ordinalize', function (): void {
    it('answers now as date/time', function (): void {
        $template = '{{ "now" | ordinalize: "%B <<ordinal_day>>" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toMatch('/[a-zA-Z]+ \d+[a-z]{2}/');
    });

    it('answers today as date/time', function (): void {
        $template = '{{ "today" | ordinalize: "%B <<ordinal_day>>" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toMatch('/[a-zA-Z]+ \d+[a-z]{2}/');
    });

    it('answers UNIX timestamp as date/time', function (): void {
        $template = '{{ 1770134949 | ordinalize: "%A, %B <<ordinal_day>>, %Y" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('Tuesday, February 3rd, 2026');
    });

    it('answers day long month day short and year', function (): void {
        $template = '{{ "2025-10-02" | ordinalize: "%A, %B <<ordinal_day>>, %Y" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('Thursday, October 2nd, 2025');
    });

    it('answers day long month and date short', function (): void {
        $template = '{{ "2025-12-31 16:50:38 -0400" | ordinalize: "%A, %b <<ordinal_day>>" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('Wednesday, Dec 31st');
    });

    it('inlines a liquid error when the value has no time information', function (): void {
        $template = '{{ "aspernatur" | ordinalize: "%B <<ordinal_day>>" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('Liquid error: no time information in "aspernatur"');
    });

    it('answers ordinal suffixes for representative days', function (): void {
        $cases = [
            ['2025-01-01', '1st'],
            ['2025-01-02', '2nd'],
            ['2025-01-03', '3rd'],
            ['2025-01-04', '4th'],
            ['2025-01-11', '11th'],
            ['2025-01-12', '12th'],
            ['2025-01-13', '13th'],
            ['2025-01-21', '21st'],
            ['2025-01-22', '22nd'],
            ['2025-01-23', '23rd'],
            ['2025-01-24', '24th'],
        ];

        foreach ($cases as [$date, $expected]) {
            $template = '{{ "'.$date.'" | ordinalize: "<<ordinal_day>>" }}';
            $content = $this->environment->parseString($template)->render(new RenderContext(
                environment: $this->environment
            ));

            expect(trim($content))->toBe($expected);
        }
    });
});
