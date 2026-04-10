<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Keepsuit\Liquid\Filters\FiltersProvider;
use League\CommonMark\CommonMarkConverter;

class MarkdownFilters extends FiltersProvider
{
    public function markdown_to_html(?string $markdown): string
    {
        if ($markdown === null || $markdown === '') {
            return '';
        }

        $converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);

        return $converter->convert($markdown)->getContent();
    }
}
