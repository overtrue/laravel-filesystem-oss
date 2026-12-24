<?php

namespace Overtrue\LaravelFilesystem\Oss;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;
use Overtrue\Flysystem\Oss\OssAdapter;

class OssStorageServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Storage::extend('oss', function ($app, array $config) {
            $adapter = new OssAdapter(OssStorageServiceProvider::resolveAdapterConfig($config));

            $laravelConfig = Arr::except($config, ['prefix', 'root']);

            return new OssFilesystemAdapter(
                new Filesystem($adapter, $laravelConfig),
                $adapter,
                $laravelConfig
            );
        });
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function resolveAdapterConfig(array $config): array
    {
        $adapterConfig = Arr::except($config, [
            'driver',
            'prefix',
            'root',
            'throw',
            'report',
        ]);

        $pathPrefix = trim(implode('/', array_filter([
            $config['root'] ?? '',
            $config['prefix'] ?? '',
        ])), '/');

        if ($pathPrefix !== '') {
            $adapterConfig['prefix'] = $pathPrefix;
        }

        return $adapterConfig;
    }
}
