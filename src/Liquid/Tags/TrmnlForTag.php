<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Tags;

use Keepsuit\Liquid\Exceptions\InvalidArgumentException;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Nodes\BodyNode;
use Keepsuit\Liquid\Nodes\Range;
use Keepsuit\Liquid\Nodes\RangeLookup;
use Keepsuit\Liquid\Nodes\Variable;
use Keepsuit\Liquid\Nodes\VariableLookup;
use Keepsuit\Liquid\Parse\TagParseContext;
use Keepsuit\Liquid\Parse\TokenType;
use Keepsuit\Liquid\Render\RenderContext;
use Keepsuit\Liquid\Support\Arr;
use Keepsuit\Liquid\Tags\ForTag;
use Traversable;

/**
 * For tag that allows filter chains on the collection (e.g. `{% for x in items | limit: n %}`).
 *
 * A hash is iterated as `[key, value]` pairs, like Ruby.
 *
 * When filters are present, the parsed {@see Variable} is kept in {@see $collectionVariable}
 * and evaluated at render time. Without filters, behaviour matches the parent {@see ForTag}.
 */
class TrmnlForTag extends ForTag
{
    /**
     * Parsed collection expression when the `in` clause includes filters.
     * When null, the stock parent evaluation path is used.
     */
    protected ?Variable $collectionVariable = null;

    public function parseTreeVisitorChildren(): array
    {
        return Arr::compact([
            ...$this->children(),
            $this->limit,
            $this->from,
            $this->collectionVariable ?? $this->collection,
        ]);
    }

    protected function collectionSegment(RenderContext $context): array
    {
        $collection = $this->evaluateFilteredCollection($context);
        $offsets = $this->readForOffsets($context);
        $offset = $this->resolveOffset($context, $offsets);
        $length = $this->resolveLimit($context);

        $segment = array_slice($collection, $offset, $length);
        if ($this->reversed) {
            $segment = array_reverse($segment);
        }

        $offsets[$this->name] = $offset + count($segment);
        $context->setRegister('for', $offsets);

        return $segment;
    }

    protected function parseForBlock(TagParseContext $context): void
    {
        assert($context->body instanceof BodyNode);
        $this->forBlock = $context->body;

        $this->variableName = $this->parseLoopVariableName($context);

        if (! $context->params->idOrFalse('in')) {
            throw new SyntaxException("For loops require an 'in' clause");
        }

        $this->parseCollectionExpression($context);

        $this->name = sprintf('%s-%s', $this->variableName, $this->collection);
        $this->reversed = $context->params->idOrFalse('reversed') !== false;

        $this->parseLimitAndOffsetAttributes($context);

        $context->params->assertEnd();

        if ($this->forBlock->blank()) {
            $this->forBlock->removeBlankStrings();
        }
    }

    private function parseLoopVariableName(TagParseContext $context): string
    {
        $expression = $context->params->expression();

        return match (true) {
            $expression instanceof VariableLookup, is_string($expression) => (string) $expression,
            default => throw new SyntaxException('Invalid variable name'),
        };
    }

    /**
     * Populates either {@see $collection} (no filters) or {@see $collectionVariable} (has filters).
     */
    private function parseCollectionExpression(TagParseContext $context): void
    {
        $variable = $context->params->variable();

        if ($variable->filters !== []) {
            $this->collectionVariable = $variable;
            // `$this->collection` is still used for the offset-register key, so give it a stable label.
            $this->collection = new VariableLookup($variable->debugLabel() ?? 'col');

            return;
        }

        $this->collectionVariable = null;
        $inner = $variable->name;
        $this->collection = match (true) {
            $inner instanceof VariableLookup, $inner instanceof RangeLookup, is_string($inner) => $inner,
            default => throw new SyntaxException('Invalid collection'),
        };
    }

    private function parseLimitAndOffsetAttributes(TagParseContext $context): void
    {
        while (
            $context->params->look(TokenType::Comma)
            || $context->params->look(TokenType::Pipe)
            || $context->params->look(TokenType::Identifier)
        ) {
            $context->params->consumeOrFalse(TokenType::Comma);
            $context->params->consumeOrFalse(TokenType::Pipe);

            $attribute = $context->params->idOrFalse('limit') ?: $context->params->idOrFalse('offset');
            if (! $attribute) {
                throw new SyntaxException('Invalid attribute in for loop. Valid attributes are limit and offset');
            }

            $context->params->consume(TokenType::Colon);
            $this->setAttribute($attribute->data, $context->params);
        }
    }

    /**
     * @return array<mixed>
     */
    private function evaluateFilteredCollection(RenderContext $context): array
    {
        $collection = $this->collectionVariable instanceof Variable
            ? $context->evaluate($this->collectionVariable)
            : $context->evaluate($this->collection);

        $collection ??= [];

        return match (true) {
            $collection instanceof Range => $collection->toArray(),
            $collection instanceof Traversable => iterator_to_array($collection),
            is_array($collection) => $this->hashToPairs($collection),
            default => [],
        };
    }

    /**
     * Ruby iterates a hash as `[key, value]` pairs, so `item[0]` is the key and `item[1]` the value.
     *
     * @param  array<mixed>  $collection
     * @return list<mixed>
     */
    private function hashToPairs(array $collection): array
    {
        if (array_is_list($collection)) {
            return $collection;
        }

        return array_map(
            static fn (int|string $key, mixed $value): array => [(string) $key, $value],
            array_keys($collection),
            $collection,
        );
    }

    /**
     * @return array<string, int>
     */
    private function readForOffsets(RenderContext $context): array
    {
        $offsets = $context->getRegister('for') ?? [];
        assert(is_array($offsets));

        return $offsets;
    }

    /**
     * @param  array<string, int>  $offsets
     */
    private function resolveOffset(RenderContext $context, array $offsets): int
    {
        if ($this->from === 'continue') {
            return $offsets[$this->name];
        }

        $fromValue = $context->evaluate($this->from);

        return match (true) {
            $fromValue === null => 0,
            is_numeric($fromValue) => (int) $fromValue,
            default => throw new InvalidArgumentException('Invalid integer'),
        };
    }

    private function resolveLimit(RenderContext $context): ?int
    {
        $limitValue = $context->evaluate($this->limit);

        return match (true) {
            $limitValue === null => null,
            is_numeric($limitValue) => (int) $limitValue,
            default => throw new InvalidArgumentException('Invalid integer'),
        };
    }
}
