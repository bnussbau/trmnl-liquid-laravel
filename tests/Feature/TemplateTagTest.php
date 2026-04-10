<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\Liquid\FileSystems\MemoryFileSystem;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TemplateTag;
use Keepsuit\Liquid\EnvironmentFactory;
use Keepsuit\Liquid\Exceptions\FileSystemException;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->fileSystem = new MemoryFileSystem;
    $this->environment = EnvironmentFactory::new()
        ->setFileSystem($this->fileSystem)
        ->registerTag(TemplateTag::class)
        ->setLazyParsing(true)
        ->build();
});

it('allows render in the same document as an inline template block', function (): void {
    $template = <<<'LIQUID'
{% template my_template %}Hello, {{ name }}{% endtemplate %}
{% render 'my_template', name: 'world' %}
LIQUID;

    $content = $this->environment->parseString($template)->render(new RenderContext(
        data: [],
        environment: $this->environment
    ));

    expect(trim($content))->toBe('Hello, world');
});

it('answers content for registered template', function (): void {
    $template = <<<'LIQUID'
{% template my_template %}Hello, {{ name }}{% endtemplate %}
LIQUID;

    $this->environment->parseString($template)->render(new RenderContext(
        data: ['name' => 'George'],
        environment: $this->environment
    ));

    $render = "{% render 'my_template', name: 'world' %}";
    $content = $this->environment->parseString($render)->render(new RenderContext(
        environment: $this->environment
    ));

    expect(trim($content))->toBe('Hello, world');
});

it('answers content with template contents stripped', function (): void {
    $template = 'abc {% template my_template %}Hello, {{ name }}{% endtemplate %} 123';

    $content = $this->environment->parseString($template)->render(new RenderContext(environment: $this->environment));

    expect($content)->toBe('abc  123');
});

it('answers error with invalid template name', function (): void {
    $template = '{% template Danger! %}Hello, world!{% endtemplate %}';

    expect(fn () => $this->environment->parseString($template))->toThrow(SyntaxException::class);
});

it('renders an error when the template name contains a hyphen', function (): void {
    $content = $this->environment->parseString('{% template "foo-bar" %}hi{% endtemplate %}')->render(new RenderContext(
        environment: $this->environment
    ));

    expect($content)->toBe('Liquid error: invalid template name "foo-bar" - template names must contain only letters, numbers, underscores, and slashes');
});

it('answers error for undefined template', function (): void {
    $template = "{% render 'bogus' %}";

    expect(fn () => $this->environment->parseString($template)->render(new RenderContext($this->environment)))
        ->toThrow(FileSystemException::class);
});
