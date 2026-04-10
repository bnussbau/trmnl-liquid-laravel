<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Liquid\Tags\TrmnlForTag;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TrmnlIfTag;
use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Parse\ParseTreeVisitor;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

it('registers TrmnlIfTag and TrmnlForTag over stock tags', function (): void {
    expect($this->environment->tagRegistry->get('if'))->toBe(TrmnlIfTag::class);
    expect($this->environment->tagRegistry->get('for'))->toBe(TrmnlForTag::class);
});

it('assigns a comparison result', function (): void {
    $tpl = "{% assign ok = flag == 'true' %}{{ ok }}";
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['flag' => 'true'],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('true');
});

it('assigns colon-separated nested lookups with default', function (): void {
    $tpl = "{% assign name = user:profile:handle | default: 'anon' %}{{ name }}";
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['user' => ['profile' => ['handle' => 'ada']]],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('ada');
});

it('assigns parenthesized filter groups', function (): void {
    $tpl = '{% assign n = (value | plus: 1) | plus: 2 %}{{ n }}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['value' => 3],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('6');
});

it('treats double pipes as a filter separator in assign', function (): void {
    $tpl = "{% assign units = missing || default: 'us' %}{{ units }}";
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('us');
});

it('assigns a single-element array literal', function (): void {
    $tpl = '{% assign wrapped = [name] %}{{ wrapped[0] }}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['name' => 'ada'],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('ada');
});

it('parses if conditions with a filter on the right-hand side', function (): void {
    $tpl = <<<'LIQUID'
{% assign a = 0 %}
{% assign b = 3 %}
{% if a == b | minus: 3 %}yes{% else %}no{% endif %}
LIQUID;

    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('yes');
});

it('evaluates parenthesized and/or groups in if conditions', function (): void {
    $tpl = <<<'LIQUID'
{% if diff >= 0 and (closest_diff == nil or diff < closest_diff) %}yes{% else %}no{% endif %}
LIQUID;

    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['diff' => 4, 'closest_diff' => null],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('yes');
});

it('compares numeric strings with integers', function (): void {
    $tpl = '{% if cache_age < 300 %}fresh{% else %}stale{% endif %}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['cache_age' => '12'],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('fresh');
});

it('iterates a for loop when limit and offset are separated by a pipe', function (): void {
    $tpl = '{% for x in items limit: 1 | offset: 1 %}{{ x }}{% endfor %}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['items' => ['a', 'b', 'c']],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('b');
});

it('renders the else branch when for iterates a non-array', function (): void {
    $tpl = '{% for x in missing %}{{ x }}{% else %}empty{% endfor %}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('empty');
});

it('looks up a variable whose name is in brackets', function (): void {
    $tpl = <<<'LIQUID'
{% assign idx = "IDX_0" %}
{% if [idx].title %}{{ [idx].title }}{% endif %}
LIQUID;

    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['IDX_0' => ['title' => 'Ada']],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('Ada');
});

it('looks up numeric property names', function (): void {
    $tpl = '{{ reading.1h }} {{ fields.12or24 }}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: [
            'reading' => ['1h' => '0.4'],
            'fields' => ['12or24' => '24'],
        ],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('0.4 24');
});

it('allows a missing dot after a bracket lookup', function (): void {
    $tpl = '{{ item[0]enclosure.url }}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['item' => [['enclosure' => ['url' => 'https://img']]]],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('https://img');
});

it('does not treat and after a bracket as a missing-dot lookup', function (): void {
    $tpl = '{% if items[0] and items[0].title %}{{ items[0].title }}{% endif %}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['items' => [['title' => 'Ada']]],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('Ada');
});

it('assigns a missing-dot property after a bracket lookup', function (): void {
    $tpl = '{% assign title = stories[i]storyTitle %}{{ title }}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['stories' => [['storyTitle' => 'Hello']], 'i' => 0],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('Hello');
});

it('assigns a dynamic bracket lookup with further properties', function (): void {
    $tpl = <<<'LIQUID'
{% assign idx = "IDX_0" %}
{% assign title = [idx].rss.channel.title %}{{ title }}
LIQUID;

    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['IDX_0' => ['rss' => ['channel' => ['title' => 'News']]]],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('News');
});

it('iterates a for loop when the collection uses a filter', function (): void {
    $tpl = <<<'LIQUID'
{% assign xs = "a,b,c,d" | split: "," %}
{% for x in xs | slice: 0, 2 %}{{ x }}{% endfor %}
LIQUID;

    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('ab');
});

it('treats a missing comparison operand as false', function (): void {
    $content = $this->environment->parseString('{% if missing > 1 %}yes{% else %}no{% endif %}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('no');
});

it('compares a string with a number', function (): void {
    $content = $this->environment->parseString('{% if label > 1 %}yes{% else %}no{% endif %}')->render(new RenderContext(
        data: ['label' => 'b'],
        environment: $this->environment
    ));

    expect($content)->toBe('yes');
});

it('compares numbers with greater than', function (): void {
    $content = $this->environment->parseString('{% if 3 > 1 %}yes{% else %}no{% endif %}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('yes');
});

it('compares numbers with less than or equal', function (): void {
    $content = $this->environment->parseString('{% if 1 <= 2 %}yes{% else %}no{% endif %}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('yes');
});

it('rejects an assign target that is not a variable', function (): void {
    expect(fn () => $this->environment->parseString('{% assign 1 = 2 %}'))->toThrow(SyntaxException::class);
});

it('assigns a bare literal', function (): void {
    $content = $this->environment->parseString('{% assign flag = true %}{{ flag }}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('true');
});

it('assigns a parenthesized range', function (): void {
    $content = $this->environment->parseString('{% assign nums = (1..3) %}{% for n in nums %}{{ n }}{% endfor %}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('123');
});

it('assigns a filter with two arguments', function (): void {
    $content = $this->environment->parseString('{% assign value = "ab" | replace: "a", "b" %}{{ value }}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('bb');
});

it('rejects a for loop without an in clause', function (): void {
    expect(fn () => $this->environment->parseString('{% for item items %}{{ item }}{% endfor %}'))->toThrow(SyntaxException::class);
});

it('rejects a for loop whose collection is not a variable', function (): void {
    expect(fn () => $this->environment->parseString('{% for item in true %}{{ item }}{% endfor %}'))->toThrow(SyntaxException::class);
});

it('rejects an unknown for loop attribute', function (): void {
    expect(fn () => $this->environment->parseString('{% for item in items foo: 1 %}{{ item }}{% endfor %}'))->toThrow(SyntaxException::class);
});

it('reverses a for loop', function (): void {
    $content = $this->environment->parseString('{% for item in items reversed %}{{ item }}{% endfor %}')->render(new RenderContext(
        data: ['items' => ['a', 'b']],
        environment: $this->environment
    ));

    expect($content)->toBe('ba');
});

it('drops blank strings from an otherwise empty for body', function (): void {
    $content = $this->environment->parseString("{% for item in items %}\n {% endfor %}")->render(new RenderContext(
        data: ['items' => ['a']],
        environment: $this->environment
    ));

    expect($content)->toBe('');
});

it('iterates an iterator', function (): void {
    $content = $this->environment->parseString('{% for item in items %}{{ item }}{% endfor %}')->render(new RenderContext(
        data: ['items' => new ArrayIterator(['a', 'b'])],
        environment: $this->environment
    ));

    expect($content)->toBe('ab');
});

it('continues a for loop from the previous offset', function (): void {
    $template = <<<'LIQUID'
{% for item in items limit: 1 %}{{ item }}{% endfor %}
{% for item in items offset: continue %}{{ item }}{% endfor %}
LIQUID;

    $content = $this->environment->parseString($template)->render(new RenderContext(
        data: ['items' => ['a', 'b']],
        environment: $this->environment
    ));

    expect($content)->toContain('a')->toContain('b');
});

it('visits assign, for, and template nodes', function (): void {
    $template = $this->environment->parseString(<<<'LIQUID'
{% assign ok = 1 == 1 %}
{% assign wrapped = [1, 2] %}
{% for item in items limit: 1 %}{{ item }}{% endfor %}
{% template card %}hello{% endtemplate %}
LIQUID);

    expect(ParseTreeVisitor::for($template)->visit())->toBeArray();
});

it('keeps conditional and loop syntax after a filter argument', function (): void {
    $tpl = '{% if a | default: b and c %}yes{% endif %}{% for i in list | sort: "n" reversed %}{{ i.n }}{% endfor %}';
    $content = $this->environment->parseString($tpl)->render(new RenderContext(
        data: ['b' => true, 'c' => true, 'list' => [['n' => 1], ['n' => 2]]],
        environment: $this->environment
    ));

    expect($content)->toBe('yes21');
});
