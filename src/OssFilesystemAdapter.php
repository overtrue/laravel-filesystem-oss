<?php

namespace Overtrue\LaravelFilesystem\Oss;

use Illuminate\Filesystem\FilesystemAdapter;
use League\Flysystem\Config;
use League\Flysystem\FilesystemAdapter as FlysystemAdapter;
use League\Flysystem\FilesystemOperator;
use Overtrue\Flysystem\Oss\OssAdapter;

class OssFilesystemAdapter extends FilesystemAdapter
{
    public function __construct(FilesystemOperator $driver, FlysystemAdapter $adapter, array $config = [])
    {
        $config['directory_separator'] = '/';

        parent::__construct($driver, $adapter, $config);
    }

    /**
     * Get the URL for the file at the given path.
     */
    public function url($path)
    {
        if ($this->adapter instanceof OssAdapter) {
            return $this->adapter->getUrl($path);
        }

        return parent::url($path);
    }

    /**
     * Determine if temporary URLs can be generated.
     */
    public function providesTemporaryUrls()
    {
        return $this->adapter instanceof OssAdapter;
    }

    /**
     * Get a temporary URL for the file at the given path.
     */
    public function temporaryUrl($path, $expiration, array $options = [])
    {
        if ($this->adapter instanceof OssAdapter) {
            return $this->adapter->temporaryUrl($path, $expiration, new Config($options));
        }

        return parent::temporaryUrl($path, $expiration, $options);
    }
}
