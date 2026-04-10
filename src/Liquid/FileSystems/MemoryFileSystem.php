<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\FileSystems;

use Keepsuit\Liquid\Contracts\LiquidFileSystem;
use Keepsuit\Liquid\Exceptions\FileSystemException;

class MemoryFileSystem implements LiquidFileSystem
{
    /** @var array<string, string> */
    protected array $templates = [];

    public function readTemplateFile(string $templateName): string
    {
        if (! isset($this->templates[$templateName])) {
            throw new FileSystemException("Template not found: $templateName");
        }

        return $this->templates[$templateName];
    }

    public function register(string $name, string $body): void
    {
        $this->templates[$name] = $body;
    }
}
