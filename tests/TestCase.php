<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Tests;

use Bnussbau\TrmnlLiquid\TrmnlLiquidServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            TrmnlLiquidServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        config()->set('database.default', 'testing');
    }
}
