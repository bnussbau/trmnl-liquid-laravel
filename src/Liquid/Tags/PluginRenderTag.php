<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Tags;

use Keepsuit\Liquid\Exceptions\SyntaxException;
use Keepsuit\Liquid\Nodes\VariableLookup;
use Keepsuit\Liquid\Parse\TagParseContext;
use Keepsuit\Liquid\Parse\TokenType;
use Keepsuit\Liquid\Render\RenderContext;
use Keepsuit\Liquid\Support\MissingValue;
use Keepsuit\Liquid\Tags\RenderTag;

/**
 * Render tag that injects plugin context (trmnl, size, data, config) into partials
 * so shared templates can use variables like trmnl.user.name without passing them explicitly.
 *
 * Additionally accepts Shopify-style `{% render 'x' with a: b, c: d %}` (keyword args after `with`),
 * which stock Keepsuit parses as `with` + single expression and rejects the `:` token.
 */
class PluginRenderTag extends RenderTag
{
    /**
     * Root-level keys from the plugin render context that should be available in partials.
     *
     * @var list<string>
     */
    private const array PARENT_CONTEXT_KEYS = ['trmnl', 'size', 'data', 'config'];

    public function parse(TagParseContext $context): static
    {
        $this->isForLoop = false;
        $this->variableNameExpression = null;
        $this->aliasName = null;

        $context->getParseContext()->nested(fn () => $this->parseParams($context));

        return $this;
    }

    protected function buildPartialContext(RenderContext $rootContext, string $templateName, array $variables = []): RenderContext
    {
        $partialContext = $rootContext->newIsolatedSubContext($templateName);

        foreach (self::PARENT_CONTEXT_KEYS as $key) {
            $value = $rootContext->get($key);
            if ($value !== null && ! $value instanceof MissingValue) {
                $partialContext->set($key, $value);
            }
        }

        $partialContext->merge($variables);

        foreach ($this->attributes as $key => $value) {
            $partialContext->set($key, $rootContext->evaluate($value));
        }

        return $partialContext;
    }

    private function parseParams(TagParseContext $context): void
    {
        $this->parseTemplateName($context);
        $this->parseForOrWithClause($context);
        $this->parseAsAlias($context);
        $this->parseTrailingAttributes($context);

        $context->params->assertEnd();

        if (is_string($this->templateNameExpression)) {
            $context->getParseContext()->loadPartial($this->templateNameExpression);
        }
    }

    private function parseTemplateName(TagParseContext $context): void
    {
        $context->params->consumeOrFalse(TokenType::Colon);

        $expression = $context->params->expression();

        $this->templateNameExpression = match (true) {
            is_string($expression) => $expression,
            $this->allowDynamicPartials() && $expression instanceof VariableLookup => $expression,
            default => throw new SyntaxException('Template name must be a string'),
        };
    }

    private function parseForOrWithClause(TagParseContext $context): void
    {
        if ($context->params->idOrFalse('for')) {
            $this->isForLoop = true;
            $this->variableNameExpression = $context->params->expression();

            return;
        }

        if (! $context->params->idOrFalse('with')) {
            return;
        }

        if ($this->looksLikeKeywordArguments($context)) {
            do {
                $this->parseColonAttributePair($context);
            } while ($this->consumeAttributeSeparator($context));

            return;
        }

        $this->variableNameExpression = $context->params->expression();
    }

    private function parseAsAlias(TagParseContext $context): void
    {
        if (! $context->params->idOrFalse('as')) {
            return;
        }

        $aliasName = $context->params->expression();

        $this->aliasName = match (true) {
            is_string($aliasName), $aliasName instanceof VariableLookup => (string) $aliasName,
            default => throw new SyntaxException('Alias name must be a valid variable name'),
        };
    }

    private function parseTrailingAttributes(TagParseContext $context): void
    {
        while ($this->consumeAttributeSeparator($context)) {
            $this->parseColonAttributePair($context);
        }
    }

    /**
     * Consume a comma between keyword arguments, allowing a trailing comma before `%}`,
     * a colon after the template name (`{% render "x": a: 1 %}`), and omitting commas
     * entirely (`a: 1 b: 2`).
     */
    private function consumeAttributeSeparator(TagParseContext $context): bool
    {
        if ($context->params->isEnd()) {
            return false;
        }

        if ($context->params->look(TokenType::Comma)) {
            $context->params->consume(TokenType::Comma);

            return ! $context->params->isEnd();
        }

        if ($context->params->look(TokenType::Colon) && ! $this->looksLikeKeywordArguments($context)) {
            $context->params->consume(TokenType::Colon);

            return ! $context->params->isEnd();
        }

        return $this->looksLikeKeywordArguments($context);
    }

    /**
     * After `with`, detect `name: value` pairs (first token is identifier, second is `:`).
     */
    private function looksLikeKeywordArguments(TagParseContext $context): bool
    {
        return $context->params->look(TokenType::Identifier, 0)
            && $context->params->look(TokenType::Colon, 1);
    }

    /**
     * Parse a single `identifier: expression` attribute pair.
     */
    private function parseColonAttributePair(TagParseContext $context): void
    {
        $attributeName = $context->params->expression();
        if (! is_string($attributeName) && ! $attributeName instanceof VariableLookup) {
            throw new SyntaxException('Attribute name must be a valid variable name');
        }

        if (! $context->params->consumeOrFalse(TokenType::Colon) && ! $context->params->consumeOrFalse(TokenType::Equals)) {
            $context->params->consume(TokenType::Colon);
        }

        $this->attributes[(string) $attributeName] = $context->params->variable();
    }
}
