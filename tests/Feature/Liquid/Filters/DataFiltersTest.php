<?php

declare(strict_types=1);

/**
 * php_impl test inventory (ported vs skipped):
 *
 * Ported from php_impl/tests/Filters/DataTest.php:
 * - json: scalars, unicode, nested, slashes (integration via TrmnlLiquid).
 * - parse_json: primitives and nested structures.
 * - url_encode: hash/array encoded as JSON then percent-encoded (UrlEncodeFilter).
 *
 * Skipped (incompatible or redundant):
 * - where_exp: php_impl used missing ExpressionUtils; package uses Keepsuit conditions (covered above).
 * - find_by / group_by / sample / map_to_i: live in CollectionFiltersTest with Shopify-style group_by.
 *
 * Not ported: php_impl/tests/Filters/NumbersTest.php (Illuminate Number::currency vs package NumberFilters).
 */

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('json', function (): void {
    it('converts an object to json', function (): void {
        $template = '{{ data | json }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => ['foo' => 'bar']],
            environment: $this->environment
        ));

        expect($content)->toBe('{"foo":"bar"}');
    });

    it('answers JSON for arrays', function (): void {
        $template = '{{ data | json }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => [['a' => 1, 'b' => 'c'], 'd']],
            environment: $this->environment
        ));

        expect($content)->toBe('[{"a":1,"b":"c"},"d"]');
    });

    it('answers JSON for string scalars', function (): void {
        $template = '{{ data | json }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => 'string'],
            environment: $this->environment
        ));

        expect($content)->toBe('"string"');
    });

    it('preserves a trailing zero on whole floats', function (): void {
        expect(trim($this->environment->parseString('{{ data | json }}')->render(new RenderContext(
            data: ['data' => 30.0],
            environment: $this->environment
        ))))->toBe('30.0');
    });

    it('answers JSON for numeric and boolean scalars', function (): void {
        expect(trim($this->environment->parseString('{{ data | json }}')->render(new RenderContext(
            data: ['data' => 123],
            environment: $this->environment
        ))))->toBe('123');

        expect(trim($this->environment->parseString('{{ data | json }}')->render(new RenderContext(
            data: ['data' => true],
            environment: $this->environment
        ))))->toBe('true');
    });

    it('preserves unicode without escaping to ASCII escapes', function (): void {
        $template = '{{ data | json }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => ['message' => 'Hello, 世界']],
            environment: $this->environment
        ));

        expect($content)->toBe('{"message":"Hello, 世界"}');
    });

    it('does not escape forward slashes in JSON', function (): void {
        $template = '{{ data | json }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => ['url' => 'https://example.com/path']],
            environment: $this->environment
        ));

        expect($content)->toBe('{"url":"https://example.com/path"}');
    });
});

describe('parse_json', function (): void {
    it('parses json', function (): void {
        $template = '{% assign parsed = data | parse_json %}{{ parsed.foo }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => '{"foo":"bar"}'],
            environment: $this->environment
        ));

        expect($content)->toBe('bar');
    });

    it('answers nested keys', function (): void {
        $template = '{% assign value = data | parse_json %}{{ value.a }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => '{"a":1,"b":"c"}'],
            environment: $this->environment
        ));

        expect($content)->toBe('1');
    });

    it('parses a json string nested in merge data then reads a nested key', function (): void {
        $template = '{% assign parsed = data.stuff | parse_json %}{{ parsed.num }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: [
                'data' => [
                    'stuff' => '{"num":5}',
                ],
            ],
            environment: $this->environment
        ));

        expect($content)->toBe('5');
    });

    it('parses JSON primitives from string literals', function (): void {
        $template = '{% assign v = data | parse_json %}{{ v }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => '"hello"'],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('hello');
    });

    it('parses numeric and boolean JSON literals', function (): void {
        expect(trim($this->environment->parseString('{% assign v = data | parse_json %}{{ v }}')->render(new RenderContext(
            data: ['data' => '123'],
            environment: $this->environment
        ))))->toBe('123');

        expect(trim($this->environment->parseString('{% assign v = data | parse_json %}{{ v }}')->render(new RenderContext(
            data: ['data' => 'true'],
            environment: $this->environment
        ))))->toBe('true');
    });

    it('parses nested JSON structures', function (): void {
        $template = '{% assign v = data | parse_json %}{{ v.total }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => '{"users":[{"id":1,"name":"Alice"}],"total":1}'],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('1');
    });

    it('returns a non-string unchanged', function (): void {
        $content = $this->environment->parseString('{% assign parsed = data | parse_json %}{{ parsed.a }}')->render(new RenderContext(
            data: ['data' => ['a' => 1]],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('1');
    });
});

describe('url_encode', function (): void {
    it('encodes a hash as JSON then percent encoding', function (): void {
        $template = '{{ payload | url_encode }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['payload' => ['foo' => 'bar', 'n' => 1]],
            environment: $this->environment
        ));

        expect($content)->toBe(urlencode('{"foo":"bar","n":1}'));
    });

    it('percent-encodes a string', function (): void {
        $content = $this->environment->parseString('{{ "a b" | url_encode }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('a+b');
    });
});

describe('where_exp', function (): void {
    it("answers original template when expression isn't applicable", function (): void {
        $template = '{{ "test" | where_exp: "la", "le" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('test');
    });

    it('answers content which matches or condition', function (): void {
        $template = '{{ towns | where_exp: "town", "town.label == \'Boulder\' or town.id < 2" | map: "label" | join: ", " }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['towns' => [['id' => 1, 'label' => 'Boulder'], ['id' => 2, 'label' => 'Bozeman']]],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('Boulder');
    });

    it('filters an associative array', function (): void {
        $content = $this->environment->parseString('{{ rows | where_exp: "item", "item.n > 1" | map: "n" | join: "," }}')->render(new RenderContext(
            data: ['rows' => ['a' => ['n' => 1], 'b' => ['n' => 3]]],
            environment: $this->environment
        ));

        expect($content)->toBe('3');
    });

    it('keeps truthy items when the expression has no comparison', function (): void {
        $content = $this->environment->parseString('{{ rows | where_exp: "item", "item" | size }}')->render(new RenderContext(
            data: ['rows' => ['a' => ['n' => 1], 'b' => ['n' => 3]]],
            environment: $this->environment
        ));

        expect($content)->toBe('2');
    });

    it('returns the input when the expression is invalid', function (): void {
        $content = $this->environment->parseString('{{ rows | where_exp: "item", "item ???" | size }}')->render(new RenderContext(
            data: ['rows' => ['a' => ['n' => 1], 'b' => ['n' => 3]]],
            environment: $this->environment
        ));

        expect($content)->toBe('2');
    });
});
