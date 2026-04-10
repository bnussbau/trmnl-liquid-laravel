<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Contracts\CanBeEvaluated;
use Keepsuit\Liquid\Contracts\IsContextAware;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

it('reads the first item through the first filter', function (): void {
    $content = $this->environment->parseString('{{ items.first }}')->render(new RenderContext(
        data: ['items' => ['a', 'b']],
        environment: $this->environment
    ));

    expect($content)->toBe('a');
});

it('renders nothing when a bracket key is not a string or integer', function (): void {
    $content = $this->environment->parseString('{{ items[key] }}')->render(new RenderContext(
        data: ['items' => ['a' => 1], 'key' => ['nope']],
        environment: $this->environment
    ));

    expect($content)->toBe('');
});

it('evaluates a lookup target before walking its properties', function (): void {
    $box = new class implements CanBeEvaluated
    {
        public function evaluate(RenderContext $context): mixed
        {
            return ['name' => 'ada'];
        }
    };

    $content = $this->environment->parseString('{{ box.name }}')->render(new RenderContext(
        data: ['box' => $box],
        environment: $this->environment
    ));

    expect($content)->toBe('ada');
});

it('evaluates a property value that can be evaluated', function (): void {
    $inner = new class implements CanBeEvaluated
    {
        public function evaluate(RenderContext $context): mixed
        {
            return 'ada';
        }
    };

    $content = $this->environment->parseString('{{ box.name }}')->render(new RenderContext(
        data: ['box' => ['name' => $inner]],
        environment: $this->environment
    ));

    expect($content)->toBe('ada');
});

it('counts characters when size is read from a string', function (): void {
    $setup = "Why don't programmers like nature?";

    $content = $this->environment->parseString('{{ setup.size }}')->render(new RenderContext(
        data: ['setup' => $setup],
        environment: $this->environment
    ));

    expect($content)->toBe((string) mb_strlen($setup));
});

it('compares a string size with a number', function (string $setup, string $expected): void {
    $content = $this->environment->parseString('{% if setup.size < 50 %}large{% else %}small{% endif %}')->render(new RenderContext(
        data: ['setup' => $setup],
        environment: $this->environment
    ));

    expect($content)->toBe($expected);
})->with([
    'shorter than the limit' => ["Why don't programmers like nature?", 'large'],
    'at the limit' => [str_repeat('a', 50), 'small'],
]);

it('counts a generator with the size filter', function (): void {
    $generator = (function () {
        yield 'a';
        yield 'b';
    })();

    $content = $this->environment->parseString('{{ items.size }}')->render(new RenderContext(
        data: ['items' => $generator],
        environment: $this->environment
    ));

    expect($content)->toBe('2');
});

it('gives a context-aware value its render context', function (): void {
    $aware = new class implements IsContextAware
    {
        public bool $seen = false;

        public function setContext(RenderContext $context): void
        {
            $this->seen = true;
        }
    };

    $content = $this->environment->parseString('{% if box.item %}yes{% endif %}')->render(new RenderContext(
        data: ['box' => ['item' => $aware]],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('yes')
        ->and($aware->seen)->toBeTrue();
});

it('rejects a bracket lookup that is not a variable or integer', function (string $template): void {
    expect(fn () => $this->environment->parseString($template))->toThrow(SyntaxException::class);
})->with([
    '{{ data[true] }}',
    '{{ data[nil] }}',
    '{{ data[blank] }}',
    '{{ data[(1..2)] }}',
    '{{ data[1.2] }}',
]);
