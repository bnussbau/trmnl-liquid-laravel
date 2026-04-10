<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Illuminate\Support\Str;
use Keepsuit\Liquid\Condition\Condition;
use Keepsuit\Liquid\Filters\FiltersProvider;
use Keepsuit\Liquid\Parse\TokenStream;
use Keepsuit\Liquid\Parse\TokenType;
use Keepsuit\Liquid\Render\RenderContext;

class DataFilters extends FiltersProvider
{
    private const int JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public function where_exp(mixed $input, string $variable, string $expression): mixed
    {
        if (is_array($input) && ! array_is_list($input)) {
            $input = array_values($input);
        }

        if (! is_iterable($input)) {
            return $input;
        }

        try {
            $tokenStream = $this->context->environment->newParseContext()->tokenize(Str::wrap($expression, '{{ ', ' }}'));

            $tokenStream->consume(TokenType::VariableStart);

            $condition = $this->parseBinaryComparison($tokenStream);

            if (! $tokenStream->look(TokenType::VariableEnd)) {
                throw new \RuntimeException('Invalid expression');
            }

            $result = [];
            foreach ($input as $object) {
                $this->context->stack(function (RenderContext $context) use ($object, $variable, $condition, &$result): void {
                    $context->set($variable, $object);
                    if ($condition->evaluate($context)) {
                        $result[] = $object;
                    }
                });
            }

            return $result;
        } catch (\Throwable) {
            return $input;
        }
    }

    protected function parseBinaryComparison(TokenStream $params): Condition
    {
        $condition = $this->parseComparison($params);
        $firstCondition = $condition;

        while ($operator = $params->idOrFalse('and') ?: $params->idOrFalse('or')) {
            $childCondition = $this->parseComparison($params);
            $condition->{$operator->data}($childCondition);
            $condition = $childCondition;
        }

        return $firstCondition;
    }

    protected function parseComparison(TokenStream $params): Condition
    {
        $a = $params->expression();

        if ($operator = $params->consumeOrFalse(TokenType::Comparison)) {
            $b = $params->expression();

            return new Condition($a, $operator->data, $b);
        }

        return new Condition($a);
    }

    public function json(mixed $value): string
    {
        $encoded = json_encode($value, self::JSON_FLAGS);

        return $encoded === false ? '' : $encoded;
    }

    public function parse_json(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return json_decode($value, true);
    }
}
