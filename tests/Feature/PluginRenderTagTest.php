<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Liquid\FileSystems\MemoryFileSystem;
use Bnussbau\TrmnlLiquid\Liquid\Tags\PluginRenderTag;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TemplateTag;
use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\EnvironmentFactory;
use Keepsuit\Liquid\Exceptions\FileSystemException;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Render\RenderContext;
use Keepsuit\Liquid\Tags\RenderTag;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

it('registers PluginRenderTag as the render tag on TrmnlLiquid environment', function (): void {
    expect($this->environment->tagRegistry->get('render'))->toBe(PluginRenderTag::class);
});

it('injects trmnl, size, data, and config from the parent context into partials', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'plugin_ctx_partial',
        '{{ trmnl.label }}|{{ size }}|{{ data }}|{{ config }}'
    );

    $main = "{% render 'plugin_ctx_partial' %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [
            'trmnl' => ['label' => 'plugin'],
            'size' => 'full',
            'data' => 'payload',
            'config' => 'cfg',
        ],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('plugin|full|payload|cfg');
});

it('accepts render with keyword arguments after the with keyword', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'partial',
        '{{ label }}:{{ n }}'
    );

    $main = "{% render 'partial' with label: 'ok', n: 7 %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('ok:7');
});

it('still passes render keyword arguments into the partial', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'greet_partial',
        'Hello, {{ name }} ({{ trmnl.id }})'
    );

    $main = "{% render 'greet_partial', name: 'Ada' %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [
            'trmnl' => ['id' => 't1'],
        ],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('Hello, Ada (t1)');
});

it('accepts trailing commas and newlines in render keyword arguments', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'weather_partial',
        '{{ location }}:{{ count }}'
    );

    $main = <<<'LIQUID'
{% render 'weather_partial',
  location: 'Oslo',
  count: 7,
%}
LIQUID;

    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('Oslo:7');
});

it('accepts a trailing comma after render with keyword arguments', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'with_partial',
        '{{ label }}:{{ n }}'
    );

    $main = "{% render 'with_partial' with label: 'ok', n: 7, %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('ok:7');
});

it('accepts a colon after the template name before keyword arguments', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'sentence',
        '{{ word }}'
    );

    $main = "{% render 'sentence': word: 'hello' %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('hello');
});

it('accepts equals instead of colon in render keyword arguments', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'qr_partial',
        '{{ qrDetail }}'
    );

    $main = "{% render 'qr_partial', qrDetail = 'fixed' %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('fixed');
});

it('accepts a colon before the render template name', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'directionIcon',
        '{{ size }}'
    );

    $main = "{% render : 'directionIcon', size: 16 %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('16');
});

it('applies filters on render keyword argument values', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'icon',
        '{{ id }}'
    );

    $main = "{% render 'icon', id: value | upcase %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: ['value' => 'n'],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('N');
});

it('treats semicolons as commas in render keyword arguments', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'facts',
        '{{ IDX_0 }}:{{ factSize }}'
    );

    $main = "{% render 'facts', IDX_0: 'a'; factSize = 300 %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('a:300');
});

it('accepts render keyword arguments without commas between pairs', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'calendar_partial',
        '{{ a }}:{{ b }}'
    );

    $main = <<<'LIQUID'
{% render 'calendar_partial',
  a: 'one'
  b: 'two',
%}
LIQUID;

    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('one:two');
});

it('does not copy missing or null parent plugin keys', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register(
        'sparse_partial',
        'trmnl={{ trmnl }} size={{ size }}'
    );

    $main = "{% render 'sparse_partial' %}";
    $content = $this->environment->parseString($main)->render(new RenderContext(
        data: [
            'size' => 'half',
        ],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('trmnl= size=half');
});

it('uses stock RenderTag when PluginRenderTag is not registered so parent trmnl is not visible in partials', function (): void {
    $fs = new MemoryFileSystem;
    $fs->register('no_inherit', '{{ trmnl }}');

    $environment = EnvironmentFactory::new()
        ->setFileSystem($fs)
        ->registerTag(TemplateTag::class)
        ->setLazyParsing(true)
        ->build();

    expect($environment->tagRegistry->get('render'))->toBe(RenderTag::class);

    $content = $environment->parseString("{% render 'no_inherit' %}")->render(new RenderContext(
        data: ['trmnl' => 'from-parent'],
        environment: $environment
    ));

    expect(trim($content))->toBe('');
});

it('renders a partial for each item', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register('row', '{{ row }}');

    $content = $this->environment->parseString("{% render 'row' for items %}")->render(new RenderContext(
        data: ['items' => ['a', 'b']],
        environment: $this->environment
    ));

    expect($content)->toBe('ab');
});

it('renders a partial with one value', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register('row', '{{ row }}');

    $content = $this->environment->parseString("{% render 'row' with product %}")->render(new RenderContext(
        data: ['product' => 'ada'],
        environment: $this->environment
    ));

    expect($content)->toBe('ada');
});

it('renders a partial under an alias', function (): void {
    assert($this->environment->fileSystem instanceof MemoryFileSystem);
    $this->environment->fileSystem->register('aliased', '{{ item }}');

    $content = $this->environment->parseString("{% render 'aliased' with product as item %}")->render(new RenderContext(
        data: ['product' => 'ada'],
        environment: $this->environment
    ));

    expect($content)->toBe('ada');
});

it('records the partial name when the render target is missing', function (): void {
    expect(fn () => $this->environment->parseString("{% render 'missing-partial' %}")->render(new RenderContext(
        environment: $this->environment
    )))->toThrow(function (FileSystemException $exception): void {
        expect($exception->templateName)->toBe('missing-partial');
    });
});

it('rejects a render template name that is not a string', function (): void {
    expect(fn () => $this->environment->parseString('{% render name %}'))->toThrow(SyntaxException::class);
});

it('rejects an alias that is not a variable name', function (): void {
    expect(fn () => $this->environment->parseString("{% render 'row' for items as 1 %}"))->toThrow(SyntaxException::class);
});

it('rejects an attribute name that is not a variable name', function (): void {
    expect(fn () => $this->environment->parseString("{% render 'row', 1: 2 %}"))->toThrow(SyntaxException::class);
});

it('rejects an attribute that has no separator', function (): void {
    expect(fn () => $this->environment->parseString("{% render 'row', name value %}"))->toThrow(SyntaxException::class);
});
