<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Nodes;

use Keepsuit\Liquid\Contracts\CanBeEvaluated;
use Keepsuit\Liquid\Contracts\IsContextAware;
use Keepsuit\Liquid\Nodes\BracketKey;
use Keepsuit\Liquid\Nodes\VariableLookup;
use Keepsuit\Liquid\Render\RenderContext;
use Keepsuit\Liquid\Support\MissingValue;
use Keepsuit\Liquid\Support\UndefinedVariable;

class TrmnlVariableLookup extends VariableLookup
{
    public function __construct(
        string $name,
        array $lookups = [],
        public readonly mixed $dynamicName = null,
    ) {
        parent::__construct($name, $lookups);
    }

    public function evaluate(RenderContext $context): mixed
    {
        if ($this->dynamicName !== null) {
            $name = $context->evaluate($this->dynamicName);
            $name = is_string($name) ? $name : (is_scalar($name) || $name === null ? (string) $name : '');

            return new self($name, $this->lookups)->evaluate($context);
        }

        if ($this->lookups === []) {
            $variable = $context->findVariable($this->name);

            return $variable instanceof MissingValue
                ? $this->undefined($context)
                : $variable;
        }

        $override = $context->findPathOverride($this->name, $this->lookups);

        if ($override !== null) {
            [$object, $remaining] = $override;

            if ($remaining === []) {
                return $object;
            }

            $result = $this->walkLookups($context, $object, $remaining);
        } else {
            $variable = $context->findVariable($this->name);

            if ($variable instanceof MissingValue) {
                return $this->undefined($context);
            }

            $result = $this->walkLookups($context, $variable, $this->lookups);
        }

        return $result instanceof MissingValue ? $this->undefined($context) : $result;
    }

    /**
     * @param  array<int, mixed>  $lookups
     */
    protected function walkLookups(RenderContext $context, mixed $object, array $lookups): mixed
    {
        if ($object instanceof CanBeEvaluated) {
            $object = $context->evaluate($object);
        }

        if ($object instanceof \Generator) {
            $object = iterator_to_array($object, preserve_keys: false);
        }

        foreach ($lookups as $lookup) {
            $key = match (true) {
                is_string($lookup), is_int($lookup) => $lookup,
                $lookup instanceof BracketKey => $lookup->value,
                default => $context->evaluate($lookup),
            };
            $key = $this->normalizeKey($key);

            if (! is_string($key) && ! is_int($key)) {
                return new MissingValue;
            }

            if (is_int($key) && $key < 0 && is_array($object) && array_is_list($object)) {
                $key += count($object);
            }

            $nextObject = $context->internalContextLookup($object, $key);

            if ($nextObject instanceof CanBeEvaluated) {
                $nextObject = $context->evaluate($nextObject);
            }

            if ($nextObject instanceof MissingValue) {
                if ($this->lookupIsFilterMethod($object, $lookup)) {
                    $nextObject = $context->applyFilter($lookup, $object);
                } else {
                    return $nextObject;
                }
            }

            $object = $nextObject;
            if ($object instanceof IsContextAware) {
                $object->setContext($context);
            }
        }

        return $object;
    }

    private function undefined(RenderContext $context): ?UndefinedVariable
    {
        return $context->options->strictVariables ? new UndefinedVariable($this->toString()) : null;
    }

    private function normalizeKey(mixed $key): mixed
    {
        if (is_float($key) || is_bool($key)) {
            return (int) $key;
        }

        return $key;
    }

    /**
     * Ruby Liquid exposes size, first, and last on arrays, and size on strings.
     * Bracket notation stores those names as {@see BracketKey} and stays a plain key.
     */
    private function lookupIsFilterMethod(mixed $object, mixed $lookup): bool
    {
        if (! is_string($lookup) || ! in_array($lookup, self::FILTER_METHODS, true)) {
            return false;
        }

        if (is_iterable($object)) {
            return true;
        }

        return is_string($object) && $lookup === 'size';
    }
}
