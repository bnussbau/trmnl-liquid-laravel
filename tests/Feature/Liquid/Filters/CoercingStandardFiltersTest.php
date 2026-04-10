<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->newStrict();
});

it('coerces null to zero for plus', function (): void {
    expect(renderCoerced($this->environment, '{{ missing | plus: 2 }}'))->toBe('2');
});

it('coerces numeric strings for plus', function (): void {
    expect(renderCoerced($this->environment, '{{ "5" | plus: 1 }}'))->toBe('6');
});

it('coerces non-numeric strings to zero for plus', function (): void {
    expect(renderCoerced($this->environment, '{{ "foo" | plus: 1 }}'))->toBe('1');
});

it('coerces string operands for modulo', function (): void {
    expect(renderCoerced($this->environment, '{{ 10 | modulo: "3" }}'))->toBe('1')
        ->and(renderCoerced($this->environment, '{{ "10" | modulo: "3" }}'))->toBe('1');
});

it('coerces null for round, times, and divided_by', function (): void {
    expect(renderCoerced($this->environment, '{{ missing | round }}'))->toBe('0')
        ->and(renderCoerced($this->environment, '{{ missing | times: 2 }}'))->toBe('0')
        ->and(renderCoerced($this->environment, '{{ missing | divided_by: 2 }}'))->toBe('0');
});

it('returns zero when dividing by a coerced zero', function (): void {
    expect(renderCoerced($this->environment, '{{ 10 | divided_by: missing }}'))->toBe('0');
});

it('appends when either side is null', function (): void {
    expect(renderCoerced($this->environment, '{{ "hi" | append: missing }}'))->toBe('hi')
        ->and(renderCoerced($this->environment, '{{ missing | append: "x" }}'))->toBe('x');
});

it('appends when the input is an array', function (): void {
    expect(renderCoerced($this->environment, '{{ items | append: "!" }}', ['items' => ['a', 'b']]))->toBe('ab!');
});

it('returns empty results for first last join map and where on null', function (): void {
    expect(renderCoerced($this->environment, '{{ missing | first }}'))->toBe('')
        ->and(renderCoerced($this->environment, '{{ missing | last }}'))->toBe('')
        ->and(renderCoerced($this->environment, '{{ missing | join: "," }}'))->toBe('')
        ->and(renderCoerced($this->environment, '{{ missing | map: "name" }}'))->toBe('')
        ->and(renderCoerced($this->environment, '{{ missing | where: "on" }}'))->toBe('');
});

it('accepts filter arguments without a colon', function (): void {
    expect(renderCoerced($this->environment, '{{ price | default 0 }}'))->toBe('0');
});

it('treats a colon as a filter separator', function (): void {
    expect(renderCoerced(
        $this->environment,
        '{{ names: join, ", " }}',
        ['names' => ['Ada', 'Ben']],
    ))->toBe('Ada, Ben');
});

it('coerces null for ceil', function (): void {
    expect(renderCoerced($this->environment, '{{ missing | ceil }}'))->toBe('0');
});

it('ignores a trailing empty filter pipe', function (): void {
    expect(renderCoerced($this->environment, '{% assign xs = items | %}{{ xs | join: "," }}', ['items' => ['a', 'b']]))->toBe('a,b');
});

it('treats nbsp after a pipe as whitespace', function (): void {
    $template = "{{ missing |\u{00A0}default: 'ok' }}";

    expect(renderCoerced($this->environment, $template))->toBe('ok');
});

it('replaces when the replacement is null', function (): void {
    expect(renderCoerced($this->environment, '{{ "ab" | replace: "b", missing }}'))->toBe('a');
});

it('formats ruby no-pad date directives', function (): void {
    expect(renderCoerced($this->environment, '{{ "2026-10-08 01:13:00" | date: "%b %-d" }}'))->toBe('Oct 8')
        ->and(renderCoerced($this->environment, '{{ "2026-10-08 01:13:00" | date: "%-I:%M %p" }}'))->toBe('1:13 AM')
        ->and(renderCoerced($this->environment, '{{ "2026-10-08 01:13:00" | date: "%a, %b %-e" }}'))->toBe('Thu, Oct 8');
});

it('returns the original input when date cannot parse it', function (): void {
    expect(renderCoerced($this->environment, '{{ "officia" | date: "%Y-%m-%d" }}'))->toBe('officia');
});

it('returns an integer from round so it can index arrays', function (): void {
    expect(renderCoerced($this->environment, '{{ 5.4 | round }}'))->toBe('5');
});

it('indexes arrays with a float key from divided_by', function (): void {
    $tpl = <<<'LIQUID'
{% assign dirs = "N,E,S,W" | split: "," %}
{% assign i = 22.5 | divided_by: 22.5 %}
{{ dirs[i] }}
LIQUID;

    expect(trim(renderCoerced($this->environment, $tpl)))->toBe('E');
});

it('sorts hashes by a missing property without throwing', function (): void {
    expect(renderCoerced(
        $this->environment,
        '{{ items | sort: "name" | map: "name" | join: "," }}',
        ['items' => ['alpha', 'beta']],
    ))->toBe(',');
});

it('keeps a whole float when at_least does not raise it', function (): void {
    expect(renderCoerced($this->environment, '{{ 0.0 | at_least: 0 | at_most: 100 }}'))->toBe('0.0');
});

it('takes first and last characters of a string', function (): void {
    expect(renderCoerced($this->environment, '{{ "ab" | first }}'))->toBe('a')
        ->and(renderCoerced($this->environment, '{{ "ab" | last }}'))->toBe('b');
});

it('returns the absolute value', function (): void {
    expect(renderCoerced($this->environment, '{{ -4 | abs }}'))->toBe('4');
});

it('returns zero when modulo divides by zero', function (): void {
    expect(renderCoerced($this->environment, '{{ 5 | modulo: 0 }}'))->toBe('0');
});

it('uses floating point modulo', function (): void {
    expect(renderCoerced($this->environment, '{{ 5.5 | modulo: 2 }}'))->toBe('1.5');
});

it('prepends a string', function (): void {
    expect(renderCoerced($this->environment, '{{ "b" | prepend: "a" }}'))->toBe('ab');
});

it('floors a number', function (): void {
    expect(renderCoerced($this->environment, '{{ 1.9 | floor }}'))->toBe('1');
});

it('replaces the first match', function (): void {
    expect(renderCoerced($this->environment, '{{ "abab" | replace_first: "a", "X" }}'))->toBe('Xbab');
});

it('replaces the last match', function (): void {
    expect(renderCoerced($this->environment, '{{ "abab" | replace_last: "a", "X" }}'))->toBe('abXb');
});

it('returns an empty date input unchanged', function (): void {
    expect(renderCoerced($this->environment, '{{ "" | date: "%Y" }}'))->toBe('');
});

it('returns the input when the date format is empty', function (): void {
    expect(renderCoerced($this->environment, '{{ "2020-01-01" | date: "" }}'))->toBe('2020-01-01');
});

it('formats a unix timestamp', function (): void {
    expect(renderCoerced($this->environment, '{{ 1609459200 | date: "%Y" }}'))->toBe(date('Y', 1609459200));
});

it('returns a list unchanged when date cannot parse it', function (): void {
    expect(renderCoerced($this->environment, '{{ items | date: "%Y" | join: "," }}', ['items' => ['a', 'b']]))->toBe('a,b');
});

it('sorts nothing when the input is missing', function (): void {
    expect(renderCoerced($this->environment, '{{ missing | sort | join: "," }}'))->toBe('');
});

it('sorts an iterator', function (): void {
    expect(renderCoerced($this->environment, '{{ items | sort | join: "," }}', ['items' => new ArrayIterator(['b', 'a'])]))->toBe('a,b');
});

it('sorts false as an empty list', function (): void {
    expect(renderCoerced($this->environment, '{{ false | sort | join: "," }}'))->toBe('');
});

it('sorts strings', function (): void {
    expect(renderCoerced($this->environment, '{{ items | sort | join: "," }}', ['items' => ['b', 'a']]))->toBe('a,b');
});

it('sorts numbers', function (): void {
    expect(renderCoerced($this->environment, '{{ items | sort | join: "," }}', ['items' => [3, 1, 2]]))->toBe('1,2,3');
});

it('sorts null properties last', function (): void {
    expect(renderCoerced($this->environment, '{{ items | sort: "name" | map: "name" | join: "," }}', ['items' => [
        ['name' => 'b'],
        ['name' => null],
        ['name' => 'a'],
    ]]))->toBe('a,b,');
});

it('returns nothing for first on an associative array', function (): void {
    expect(renderCoerced($this->environment, '{{ hash | first }}', ['hash' => ['a' => 1]]))->toBe('');
});

it('coerces true to one for plus', function (): void {
    expect(renderCoerced($this->environment, '{{ true | plus: 1 }}'))->toBe('2');
});

it('coerces blank strings to zero for plus', function (): void {
    expect(renderCoerced($this->environment, '{{ "   " | plus: 1 }}'))->toBe('1');
});

it('coerces decimal strings for plus', function (): void {
    expect(renderCoerced($this->environment, '{{ "1.50" | plus: 1 }}'))->toBe('2.5');
});

it('appends after concatenating an array that contains an object', function (): void {
    expect(renderCoerced($this->environment, '{{ items | append: "!" }}', ['items' => ['a', new stdClass]]))->toBe('a!');
});

it('appends to an object as an empty string', function (): void {
    expect(renderCoerced($this->environment, '{{ obj | append: "x" }}', ['obj' => new stdClass]))->toBe('x');
});

it('joins an iterator', function (): void {
    expect(renderCoerced($this->environment, '{{ items | join: "," }}', ['items' => new ArrayIterator(['a', 'b'])]))->toBe('a,b');
});

it('returns nothing for first on an object', function (): void {
    expect(renderCoerced($this->environment, '{{ obj | first }}', ['obj' => new stdClass]))->toBe('');
});

it('maps a missing property on an object to empty', function (): void {
    expect(renderCoerced($this->environment, '{{ items | map: "name" | join: "," }}', ['items' => [new stdClass]]))->toBe('');
});

it('maps an object property', function (): void {
    $named = new class
    {
        public string $name = 'Ada';
    };

    expect(renderCoerced($this->environment, '{{ items | map: "name" | join: "," }}', ['items' => [$named]]))->toBe('Ada');
});

it('filters where the property is truthy', function (): void {
    expect(renderCoerced($this->environment, '{{ items | where: "on" | map: "name" | join: "," }}', ['items' => [
        ['name' => 'a', 'on' => true],
        ['name' => 'b', 'on' => false],
        ['name' => 'c', 'on' => ''],
    ]]))->toBe('a');
});

it('filters where the property equals a value', function (): void {
    expect(renderCoerced($this->environment, '{{ items | where: "name", "b" | map: "name" | join: "," }}', ['items' => [
        ['name' => 'a'],
        ['name' => 'b'],
    ]]))->toBe('b');
});

it('ignores a trailing filter pipe in output', function (): void {
    expect(renderCoerced($this->environment, '{{ name | }}', ['name' => 'ada']))->toBe('ada');
});

function renderCoerced(mixed $environment, string $template, array $data = []): string
{
    return $environment->parseString($template)->render(new RenderContext(
        data: $data,
        environment: $environment
    ));
}
