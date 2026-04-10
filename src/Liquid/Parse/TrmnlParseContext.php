<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Parse;

use Keepsuit\Liquid\Exceptions\LiquidException;
use Keepsuit\Liquid\Parse\ParseContext;
use Keepsuit\Liquid\Parse\TokenStream;
use Keepsuit\Liquid\Template;

class TrmnlParseContext extends ParseContext
{
    public function tokenize(string $markup): TokenStream
    {
        $markup = TrmnlMarkupNormalizer::normalize($markup);
        $stream = parent::tokenize($markup);

        return new TrmnlTokenStream($stream->toArray(), $markup);
    }

    public function loadPartial(string $templateName): Template
    {
        $partialParseContext = new TrmnlParseContext(environment: $this->environment);
        $partialParseContext->partial = true;
        $partialParseContext->depth = $this->depth;

        try {
            $template = $partialParseContext->parseTemplate($templateName);

            $this->outputs->merge($partialParseContext->outputs);

            if (! in_array($templateName, $this->partials, true)) {
                $this->partials[] = $templateName;
            }

            return $template;
        } catch (LiquidException $liquidException) {
            $liquidException->templateName = $templateName;

            throw $liquidException;
        }
    }
}
