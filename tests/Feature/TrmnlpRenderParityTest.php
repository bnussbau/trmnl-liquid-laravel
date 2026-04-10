<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->newStrict();
});

function renderParity(mixed $environment, string $template, array $data = []): string
{
    return $environment->parseString($template)->render(new RenderContext(
        data: $data,
        environment: $environment,
    ));
}

it('prints the ruby day of the year', function (): void {
    expect(renderParity($this->environment, '{{ "2026-10-08" | date: "%j" }}'))->toBe('281')
        ->and(renderParity($this->environment, '{{ "2026-01-01" | date: "%j" }}'))->toBe('001')
        ->and(renderParity($this->environment, '{{ "2024-12-31" | date: "%j" }}'))->toBe('366');
});

it('coerces a day-of-year string into the year progress percent', function (): void {
    $template = <<<'LIQUID'
{% assign day_of_year = "2026-10-08" | date: "%j" | plus: 0 %}
{% assign year_progress = day_of_year | times: 100.0 | divided_by: 365 | round %}
{{ year_progress }}
LIQUID;

    expect(trim(renderParity($this->environment, $template)))->toBe('77');
});

it('prints an assigned whole float with its decimal', function (): void {
    $template = '{% assign hero_dot_scale = 30.0 %}{{ hero_dot_scale }}';

    expect(renderParity($this->environment, $template))->toBe('30.0');
});

it('keeps a zero float through at_least and at_most', function (): void {
    $template = '{{ 0.0 | times: 100.0 | divided_by: 15 | at_least: 0 | at_most: 100 }}';

    expect(renderParity($this->environment, $template))->toBe('0.0');
});

it('leaves a word unchanged when the date filter cannot parse it', function (): void {
    expect(renderParity($this->environment, '{{ "officia" | date: "%Y-%m-%d" }}'))->toBe('officia');
});

it('prints an unpadded month day', function (): void {
    expect(renderParity($this->environment, '{{ "2026-10-08" | date: "%b %-d" }}'))->toBe('Oct 8');
});

it('inlines a liquid error for an unparseable localized date', function (): void {
    expect(renderParity($this->environment, '{{ "officia" | l_date: "%b %e %Y" }}'))
        ->toBe('Liquid error: no time information in "officia"');
});

it('drops a liquid error when the localized date is assigned', function (): void {
    $template = <<<'LIQUID'
{% assign time = "officia" | l_date: "%H:%M" %}[{{ time }}]
LIQUID;

    expect(trim(renderParity($this->environment, $template)))->toBe('[]');
});

it('reads an output nested in tag markup like ruby lax mode', function (): void {
    $template = <<<'LIQUID'
{% assign a = {{trmnl.columns}} %}[{{ a }}]{% assign b = {{ trmnl.columns }} %}[{{ b }}]{% assign c = {{trmnl.columns}} | plus: 1 %}[{{ c }}]{% if {{trmnl.columns}} == 3 %}yes{% endif %}
LIQUID;

    expect(renderParity($this->environment, $template, ['trmnl' => ['columns' => 3]]))->toBe('[3][][4]yes');
});

it('keeps only the first word of an unquoted filter argument like ruby lax mode', function (): void {
    $template = <<<'LIQUID'
[{{ name | default: Esthio Schoolmenu }}][{{ missing | default: Esthio Schoolmenu }}][{{ missing | default: Esthio Schoolmenu | upcase }}][{{ name | replace: Esthio x, "y" }}]{% assign v = missing | default: Esthio Schoolmenu %}[{{ v }}]{% assign w = name | default: foo bar baz %}[{{ w }}]
LIQUID;

    expect(renderParity($this->environment, $template, ['name' => 'Inst', 'Esthio' => 'E']))
        ->toBe('[Inst][E][E][Inst][E][Inst]');
});

it('iterates a hash as key and value pairs like ruby', function (): void {
    $template = <<<'LIQUID'
{% for item in h %}[{{ item[0] }}:{{ item[1].n }}]{% endfor %}{% for item in h limit: 1 %}L{{ item[0] }}{% endfor %}{% for item in h reversed %}R{{ item[0] }}{% endfor %}{% assign total = 0 %}{% for item in h %}{% if item[1] != empty and item[1].n %}{% assign total = total | plus: item[1].n %}{% endif %}{% endfor %}={{ total }}
LIQUID;

    expect(renderParity($this->environment, $template, ['h' => ['a' => ['n' => 1], 'b' => [], 'c' => ['n' => 3]]]))
        ->toBe('[a:1][b:][c:3]LaRcRbRa=4');
});
