<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid;

use Bnussbau\TrmnlLiquid\Liquid\FileSystems\MemoryFileSystem;
use Bnussbau\TrmnlLiquid\Liquid\Filters\CoercingStandardFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\CollectionFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\DataFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\DateFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\LocalizationFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\MarkdownFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\NumberFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\QrCodeFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\StringFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\UniquenessFilters;
use Bnussbau\TrmnlLiquid\Liquid\Filters\UrlEncodeFilter;
use Bnussbau\TrmnlLiquid\Liquid\Support\TrmnlConditionOperators;
use Bnussbau\TrmnlLiquid\Liquid\Tags\PluginRenderTag;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TemplateTag;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TrmnlAssignTag;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TrmnlForTag;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TrmnlIfTag;
use Bnussbau\TrmnlLiquid\Liquid\Tags\TrmnlUnlessTag;
use Keepsuit\LaravelLiquid\Filters\DebugFilters;
use Keepsuit\Liquid\Contracts\LiquidErrorHandler;
use Keepsuit\Liquid\Environment;
use Keepsuit\Liquid\ErrorHandlers\DefaultErrorHandler;
use Keepsuit\Liquid\ErrorHandlers\RethrowErrorHandler;
use Keepsuit\Liquid\Extensions\StandardExtension;

class TrmnlLiquid
{
    public function new(): Environment
    {
        return $this->buildEnvironment(new DefaultErrorHandler);
    }

    public function newStrict(): Environment
    {
        return $this->buildEnvironment(new RethrowErrorHandler);
    }

    private function buildEnvironment(LiquidErrorHandler $errorHandler): Environment
    {
        TrmnlConditionOperators::register();

        $environment = new TrmnlEnvironment(
            fileSystem: new MemoryFileSystem,
            errorHandler: $errorHandler,
            extensions: [new StandardExtension],
        );

        foreach ([
            TemplateTag::class,
            TrmnlAssignTag::class,
            TrmnlIfTag::class,
            TrmnlUnlessTag::class,
            TrmnlForTag::class,
            PluginRenderTag::class,
        ] as $tag) {
            $environment->tagRegistry->register($tag);
        }

        foreach ([
            DataFilters::class,
            CollectionFilters::class,
            NumberFilters::class,
            StringFilters::class,
            MarkdownFilters::class,
            DateFilters::class,
            UniquenessFilters::class,
            LocalizationFilters::class,
            QrCodeFilters::class,
            UrlEncodeFilter::class,
            DebugFilters::class,
            CoercingStandardFilters::class,
        ] as $filters) {
            $environment->filterRegistry->register($filters);
        }

        return $environment;
    }
}
