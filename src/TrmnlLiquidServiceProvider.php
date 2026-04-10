<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class TrmnlLiquidServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('trmnl-liquid-laravel')
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations();
    }
}
