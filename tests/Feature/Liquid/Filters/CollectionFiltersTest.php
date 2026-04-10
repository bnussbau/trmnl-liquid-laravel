<?php

declare(strict_types=1);

use Bnussbau\TrmnlLiquid\TrmnlLiquid;
use Keepsuit\Liquid\Render\RenderContext;

beforeEach(function (): void {
    $this->environment = (new TrmnlLiquid)->new();
});

describe('sample', function (): void {
    it('answers null for an empty array', function (): void {
        $template = '{{ empty_items | sample }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['empty_items' => []],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('');
    });

    it('answers random number', function (): void {
        $template = '{{ data | split: "," | sample }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => '1,2,3,4,5'],
            environment: $this->environment
        ));

        expect($content)->toMatch('/\A(1|2|3|4|5)\Z/');
    });

    it('answers random word', function (): void {
        $template = '{{ data | split: "," | sample }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => 'one,two,three'],
            environment: $this->environment
        ));

        expect($content)->toMatch('/\A(one|two|three)\Z/');
    });

    it('strips whitespace after split and sample when values had spaces', function (): void {
        $template = '{{ data | split: "," | sample | strip }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['data' => '9781473205321, 9781473205338, 9781473200203, 9781473200104'],
            environment: $this->environment
        ));

        expect($content)->toMatch('/\A9781473205321|9781473205338|9781473200203|9781473200104\Z/');
    });

    it('returns a string unchanged', function (): void {
        $content = $this->environment->parseString('{{ "nope" | sample }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('nope');
    });
});

describe('group_by', function (): void {
    it('supports group_by', function (): void {
        $collection = [
            ['name' => 'Ryan', 'age' => 35],
            ['name' => 'Sara', 'age' => 29],
            ['name' => 'Jimbob', 'age' => 29],
        ];

        $template = "{% assign grouped = collection | group_by: 'age' %}{% for group in grouped %}{{ group[0] }}: {% for item in group[1] %}{{ item.name }} {% endfor %}{% endfor %}";
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['collection' => $collection],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('35: Ryan 29: Sara Jimbob');
    });

    it('encodes groups as a JSON object keyed by group', function (): void {
        $content = $this->environment->parseString("{{ collection | group_by: 'age' | json }}")->render(new RenderContext(
            data: ['collection' => [
                ['name' => 'Ryan', 'age' => 35],
                ['name' => 'Sara', 'age' => 29],
                ['name' => 'Jimbob', 'age' => 29],
            ]],
            environment: $this->environment
        ));

        expect($content)->toBe('{"35":[{"name":"Ryan","age":35}],"29":[{"name":"Sara","age":29},{"name":"Jimbob","age":29}]}');
    });

    it('indexes groups as key and items pairs', function (): void {
        $content = $this->environment->parseString("{% assign grouped = collection | group_by: 'age' %}{{ grouped[1][0] }}={{ grouped[1][1].size }} {{ grouped.size }}")->render(new RenderContext(
            data: ['collection' => [
                ['name' => 'Ryan', 'age' => 35],
                ['name' => 'Sara', 'age' => 29],
                ['name' => 'Jimbob', 'age' => 29],
            ]],
            environment: $this->environment
        ));

        expect($content)->toBe('29=2 2');
    });

    it('returns a string unchanged', function (): void {
        $content = $this->environment->parseString('{{ "nope" | group_by: "name" }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('nope');
    });

    it('groups objects by a public property', function (): void {
        $item = new class
        {
            public string $name = 'Ada';
        };

        $content = $this->environment->parseString('{{ items | group_by: "name" | first | first }}')->render(new RenderContext(
            data: ['items' => [$item]],
            environment: $this->environment
        ));

        expect($content)->toBe('Ada');
    });

    it('groups values that have no property together', function (): void {
        $content = $this->environment->parseString('{{ items | group_by: "name" | size }}')->render(new RenderContext(
            data: ['items' => ['a', 'b']],
            environment: $this->environment
        ));

        expect($content)->toBe('1');
    });
});

describe('find_by', function (): void {
    $collection = [
        ['name' => 'Ryan', 'age' => 35],
        ['name' => 'Sara', 'age' => 29],
        ['name' => 'Jimbob', 'age' => 29],
    ];

    it('finds by name', function () use ($collection): void {
        $template = "{{ collection | find_by: 'name', 'Ryan' | map: 'name' }}";
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['collection' => $collection],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('Ryan');
    });

    it('answers fallback when not found', function () use ($collection): void {
        $template = "{{ collection | find_by: 'name', 'ronak', 'Not Found' }}";
        $content = $this->environment->parseString($template)->render(new RenderContext(
            data: ['collection' => $collection],
            environment: $this->environment
        ));

        expect(trim($content))->toBe('Not Found');
    });

    it('returns the fallback when the input is not a collection', function (): void {
        $content = $this->environment->parseString('{{ "nope" | find_by: "name", "Ada", "fallback" }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('fallback');
    });
});

describe('where_exp with map_to_i', function (): void {
    it('answers content which matches equation', function (): void {
        $template = '{% assign nums = "1,2,3,4,5" | split: "," | map_to_i %}{{ nums | where_exp: "n", "n >= 3" | join: "" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect(trim($content))->toBe('345');
    });
});

describe('map_to_i', function (): void {
    it('answers characters as zeros', function (): void {
        $template = '{% assign nums = "a, b, c, d, e" | split: ", " | map_to_i %}{{ nums | join: "" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('00000');
    });

    it('answers numbers as numbers', function (): void {
        $template = '{% assign nums = "5, 4, 3, 2, 1" | split: ", " | map_to_i %}{{ nums | join: "" }}';
        $content = $this->environment->parseString($template)->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('54321');
    });

    it('returns a string unchanged', function (): void {
        $content = $this->environment->parseString('{{ "nope" | map_to_i }}')->render(new RenderContext(
            environment: $this->environment
        ));

        expect($content)->toBe('nope');
    });
});
