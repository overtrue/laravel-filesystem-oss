<?php

namespace Overtrue\LaravelFilesystem\Oss\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Overtrue\LaravelFilesystem\Oss\OssStorageServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [OssStorageServiceProvider::class];
    }
}
