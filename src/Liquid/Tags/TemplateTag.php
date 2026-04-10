<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Tags;

use Bnussbau\TrmnlLiquid\Liquid\FileSystems\MemoryFileSystem;
use Keepsuit\Liquid\Nodes\BodyNode;
use Keepsuit\Liquid\Nodes\Raw;
use Keepsuit\Liquid\Nodes\Text;
use Keepsuit\Liquid\Parse\TagParseContext;
use Keepsuit\Liquid\Render\RenderContext;
use Keepsuit\Liquid\TagBlock;

class TemplateTag extends TagBlock
{
    protected string $name;

    protected BodyNode|Raw $body;

    protected const NAME_PATTERN = '/\A[a-zA-Z0-9_\/]+\z/';

    public static function tagName(): string
    {
        return 'template';
    }

    public static function hasRawBody(): bool
    {
        return true;
    }

    public function parse(TagParseContext $context): static
    {
        assert($context->body instanceof BodyNode);
        $this->body = $context->body;

        $this->name = (string) $context->params->expression();

        $environment = $context->getParseContext()->environment;
        $source = $this->staticTemplateBodySource();

        if (
            $source !== null
            && $environment->fileSystem instanceof MemoryFileSystem
            && preg_match(self::NAME_PATTERN, $this->name) === 1
        ) {
            $environment->fileSystem->register($this->name, $source);
            $environment->templatesCache->remove($this->name);
        }

        return $this;
    }

    public function render(RenderContext $context): string
    {
        if (! preg_match(self::NAME_PATTERN, $this->name)) {
            return sprintf('Liquid error: invalid template name "%s" - template names must contain only letters, numbers, underscores, and slashes', $this->name);
        }

        $fileSystem = $context->environment->fileSystem;

        if ($fileSystem instanceof MemoryFileSystem) {
            $bodyContent = $this->body instanceof Raw ? $this->body->value : $this->body->render($context);
            $fileSystem->register($this->name, trim($bodyContent));

            $context->environment->templatesCache->remove($this->name);
        }

        return '';
    }

    public function parseTreeVisitorChildren(): array
    {
        return [$this->body];
    }

    /**
     * Source of the block body for registration before render.
     *
     * Keepsuit's `{% render %}` loads string-named partials during parsing, so inline
     * `{% template %}` definitions must be visible on the filesystem at parse time.
     *
     * Raw-body blocks yield {@see Raw} or {@see Text} nodes only; otherwise registration
     * falls back to {@see render()}.
     */
    private function staticTemplateBodySource(): ?string
    {
        if ($this->body instanceof Raw) {
            return trim($this->body->value);
        }

        $buffer = '';
        foreach ($this->body->children() as $node) {
            if ($node instanceof Raw) {
                $buffer .= $node->value;
            } elseif ($node instanceof Text) {
                $buffer .= $node->value;
            } else {
                return null;
            }
        }

        return trim($buffer);
    }
}
