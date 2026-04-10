<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Tags;

use Keepsuit\Liquid\Condition\ConditionOperator;
use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Nodes\RangeLookup;
use Keepsuit\Liquid\Nodes\Variable;
use Keepsuit\Liquid\Nodes\VariableLookup;
use Keepsuit\Liquid\Parse\TagParseContext;
use Keepsuit\Liquid\Parse\Token;
use Keepsuit\Liquid\Parse\TokenType;
use Keepsuit\Liquid\Render\RenderContext;
use Keepsuit\Liquid\Tags\AssignTag;

/**
 * Assign tag that accepts TRMNL/Shopify-adjacent RHS forms Keepsuit rejects:
 * colon lookups (`foo:bar`), `||` as `|`, parenthesized filter groups, and comparisons.
 */
class TrmnlAssignTag extends AssignTag
{
    private const array LITERALS = ['nil', 'null', 'true', 'false', 'blank', 'empty'];

    protected ?string $comparisonOperator = null;

    protected ?Variable $comparisonRight = null;

    /** @var list<Variable>|null */
    protected ?array $arrayElements = null;

    public function parse(TagParseContext $context): static
    {
        try {
            $to = $context->params->expression();
            $this->to = match (true) {
                $to instanceof VariableLookup, is_string($to) => (string) $to,
                default => throw new SyntaxException('assign target must be a variable'),
            };

            $context->params->consume(TokenType::Equals);

            if ($this->looksLikeDynamicBracketLookup($context)) {
                $this->from = $this->parseSource($context);
            } elseif ($context->params->look(TokenType::OpenSquare)) {
                $this->arrayElements = $this->parseArrayLiteral($context);
            } else {
                $this->from = $this->parseSource($context);

                if ($context->params->look(TokenType::Comparison)) {
                    $this->comparisonOperator = $context->params->consume(TokenType::Comparison)->data;
                    $this->comparisonRight = $this->parseSource($context);
                }
            }

            $context->params->assertEnd();
        } catch (SyntaxException $syntaxException) {
            throw SyntaxException::tagSyntaxException('assign', 'assign <var> = <source>', $syntaxException);
        }

        return $this;
    }

    public function render(RenderContext $context): string
    {
        if ($this->arrayElements !== null) {
            $value = array_map(
                fn (Variable $element): mixed => $element->evaluate($context),
                $this->arrayElements,
            );
            $context->setToActiveScope($this->to, $value);

            return '';
        }

        if ($this->comparisonOperator !== null && $this->comparisonRight instanceof Variable) {
            $value = ConditionOperator::parse($this->comparisonOperator)->evaluate(
                $this->from->evaluate($context),
                $this->comparisonRight->evaluate($context),
            );
            $context->setToActiveScope($this->to, $value);

            return '';
        }

        $value = $this->from->evaluate($context);

        if (is_string($value) && str_starts_with($value, 'Liquid error:')) {
            $value = null;
        }

        $context->setToActiveScope($this->to, $value);
        $context->resourceLimits->incrementAssignScore(static::computeAssignScore($value));

        return '';
    }

    public function parseTreeVisitorChildren(): array
    {
        if ($this->arrayElements !== null) {
            return $this->arrayElements;
        }

        $children = [$this->from];

        if ($this->comparisonRight instanceof Variable) {
            $children[] = $this->comparisonRight;
        }

        return $children;
    }

    /**
     * @return list<Variable>
     */
    private function parseArrayLiteral(TagParseContext $context): array
    {
        $context->params->consume(TokenType::OpenSquare);

        $elements = [];

        if (! $context->params->look(TokenType::CloseSquare)) {
            do {
                $elements[] = $this->parseSource($context);
            } while ($context->params->consumeOrFalse(TokenType::Comma));
        }

        $context->params->consume(TokenType::CloseSquare);

        return $elements;
    }

    private function parseSource(TagParseContext $context): Variable
    {
        if ($context->params->look(TokenType::OpenRound)) {
            return $this->parseGroupedOrRange($context);
        }

        if ($this->isBareLiteral($context)) {
            return $this->parseFilteredVariable($context);
        }

        if ($context->params->look(TokenType::Identifier)) {
            $lookup = $this->parseColonAwareLookup($context);

            return new Variable($lookup, $this->parseFilterList($context));
        }

        return $this->parseFilteredVariable($context);
    }

    private function parseGroupedOrRange(TagParseContext $context): Variable
    {
        $context->params->consume(TokenType::OpenRound);
        $inner = $this->parseSource($context);

        if ($context->params->consumeOrFalse(TokenType::DotDot)) {
            $end = $context->params->expression();
            $context->params->consume(TokenType::CloseRound);

            return new Variable(new RangeLookup($inner->name, $end), $inner->filters);
        }

        $context->params->consume(TokenType::CloseRound);

        return new Variable($inner->name, [...$inner->filters, ...$this->parseFilterList($context)]);
    }

    private function parseColonAwareLookup(TagParseContext $context): VariableLookup
    {
        $name = $context->params->consume(TokenType::Identifier)->data;
        $lookups = [];

        while (true) {
            if ($context->params->consumeOrFalse(TokenType::Dot) || $context->params->consumeOrFalse(TokenType::Colon)) {
                $lookups[] = $context->params->consume(TokenType::Identifier)->data;

                continue;
            }

            if ($context->params->consumeOrFalse(TokenType::OpenSquare)) {
                $lookups[] = $context->params->expression();
                $context->params->consume(TokenType::CloseSquare);

                if ($this->looksLikeMissingDotProperty($context->params)) {
                    $lookups[] = $context->params->consume(TokenType::Identifier)->data;
                }

                continue;
            }

            break;
        }

        return new VariableLookup($name, $lookups);
    }

    /**
     * @return list<array{0:string, 1:array, 2:array<string, mixed>}>
     */
    private function parseFilterList(TagParseContext $context): array
    {
        $filters = [];

        while ($context->params->consumeOrFalse(TokenType::Pipe)) {
            $context->params->consumeOrFalse(TokenType::Pipe);

            if ($context->params->isEnd() || ! $context->params->look(TokenType::Identifier)) {
                break;
            }

            $filterName = $context->params->consume(TokenType::Identifier)->data;
            $filterArgs = $context->params->consumeOrFalse(TokenType::Colon) || $this->looksLikeFilterArgument($context)
                ? $this->parseFilterArgs($context)
                : [];

            $filters[] = $this->parseFilterExpressions($filterName, $filterArgs);
        }

        return $filters;
    }

    /**
     * @return list<mixed>
     */
    private function parseFilterArgs(TagParseContext $context): array
    {
        $filterArgs = [$context->params->argument()];
        $this->skipStrayArgumentTokens($context);

        while ($context->params->consumeOrFalse(TokenType::Comma)) {
            $filterArgs[] = $context->params->argument();
            $this->skipStrayArgumentTokens($context);
        }

        return $filterArgs;
    }

    /**
     * Ruby lax mode keeps only the first token of each filter argument, so
     * `default: Esthio Schoolmenu` reads as `default: Esthio`.
     */
    private function skipStrayArgumentTokens(TagParseContext $context): void
    {
        $count = 0;

        while ($context->params->look(TokenType::Identifier, $count)
            || $context->params->look(TokenType::Number, $count)
            || $context->params->look(TokenType::String, $count)) {
            $count++;
        }

        if ($count === 0) {
            return;
        }

        $context->params->jump($count);

        if (! $context->params->isEnd()
            && ! $context->params->look(TokenType::Comma)
            && ! $context->params->look(TokenType::Pipe)) {
            $context->params->jump(-$count);
        }
    }

    /**
     * @param  list<mixed>  $filterArgs
     * @return array{0:string, 1:array, 2:array<string, mixed>}
     */
    private function parseFilterExpressions(string $filterName, array $filterArgs): array
    {
        $parsedArgs = [];
        $parsedNamedArgs = [];

        foreach ($filterArgs as $arg) {
            if (is_array($arg)) {
                foreach ($arg as $key => $value) {
                    $parsedNamedArgs[$key] = $value;
                }
            } else {
                $parsedArgs[] = $arg;
            }
        }

        return [$filterName, $parsedArgs, $parsedNamedArgs];
    }

    private function parseFilteredVariable(TagParseContext $context): Variable
    {
        $variable = $context->params->variable();

        return new Variable($variable->name, [...$variable->filters, ...$this->parseFilterList($context)]);
    }

    /**
     * `[idx].rss` is a dynamic lookup, not an array literal.
     */
    private function looksLikeDynamicBracketLookup(TagParseContext $context): bool
    {
        return $context->params->look(TokenType::OpenSquare)
            && $context->params->look(TokenType::Identifier, 1)
            && $context->params->look(TokenType::CloseSquare, 2)
            && (
                $context->params->look(TokenType::Dot, 3)
                || $context->params->look(TokenType::OpenSquare, 3)
                || $this->looksLikeMissingDotProperty($context->params, 3)
            );
    }

    private function looksLikeMissingDotProperty(mixed $params, int $offset = 0): bool
    {
        if (! $params->look(TokenType::Identifier, $offset)) {
            return false;
        }

        if ($offset !== 0) {
            $params->jump($offset);
        }

        $data = $params->current()?->data;

        if ($offset !== 0) {
            $params->jump(-$offset);
        }

        return ! in_array($data, ['and', 'or', 'contains', 'in'], true);
    }

    private function looksLikeFilterArgument(TagParseContext $context): bool
    {
        return $context->params->look(TokenType::Number)
            || $context->params->look(TokenType::String)
            || $context->params->look(TokenType::Identifier)
            || $context->params->look(TokenType::OpenRound)
            || $context->params->look(TokenType::OpenSquare);
    }

    private function isBareLiteral(TagParseContext $context): bool
    {
        if (! $context->params->look(TokenType::Identifier)) {
            return false;
        }

        $token = $context->params->current();
        if (! $token instanceof Token || ! in_array($token->data, self::LITERALS, true)) {
            return false;
        }

        return ! $context->params->look(TokenType::Colon, 1)
            && ! $context->params->look(TokenType::Dot, 1)
            && ! $context->params->look(TokenType::OpenSquare, 1);
    }
}
