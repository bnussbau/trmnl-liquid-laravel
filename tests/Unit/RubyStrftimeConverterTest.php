<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Liquid\Support\RubyStrftimeConverter;

describe('RubyStrftimeConverter', function (): void {
    it('maps strftime tokens to PHP format', function (): void {
        expect(RubyStrftimeConverter::toPhpFormat('%Y-%m-%d'))->toBe('Y-m-d')
            ->and(RubyStrftimeConverter::toPhpFormat('%y %b'))->toBe('y M');
    });

    it('maps ordinal placeholder to jS', function (): void {
        expect(RubyStrftimeConverter::toPhpFormat('%B <<ordinal_day>>'))->toBe('F jS');
    });

    it('maps ruby no-pad flags', function (): void {
        expect(RubyStrftimeConverter::toPhpFormat('%-d'))->toBe('j')
            ->and(RubyStrftimeConverter::toPhpFormat('%-e'))->toBe('j')
            ->and(RubyStrftimeConverter::toPhpFormat('%-I'))->toBe('g')
            ->and(RubyStrftimeConverter::toPhpFormat('%b %-d'))->toBe('M j')
            ->and(RubyStrftimeConverter::toPhpFormat('%-I:%M %p'))->toBe('g:i A');
    });

    it('substitutes the ruby day of the year before php format letters', function (): void {
        $october = new DateTimeImmutable('2026-10-08');
        $newYear = new DateTimeImmutable('2026-01-01');
        $leapEnd = new DateTimeImmutable('2024-12-31');

        expect(RubyStrftimeConverter::phpFormat($october, '%j'))->toBe('281')
            ->and(RubyStrftimeConverter::phpFormat($newYear, '%j'))->toBe('001')
            ->and(RubyStrftimeConverter::phpFormat($leapEnd, '%j'))->toBe('366')
            ->and(RubyStrftimeConverter::phpFormat($october, '%Y-%j'))->toBe('Y-281');
    });

    it('formats ruby nanoseconds as nine digits seeded from the fractional second', function (): void {
        $whole = new DateTimeImmutable('2026-10-08 10:00:00');
        $fractional = new DateTimeImmutable('2026-10-08 10:00:00.123456');

        expect(RubyStrftimeConverter::phpFormat($whole, '%N'))->toBe('000000000')
            ->and(RubyStrftimeConverter::phpFormat($fractional, '%N'))->toMatch('/\\A123456\\d{3}\\z/')
            ->and(RubyStrftimeConverter::phpFormat($fractional, '%L'))->toBe('v');
    });
});
