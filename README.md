# Laravel filesystem OSS

![GitHub License](https://img.shields.io/github/license/overtrue/laravel-filesystem-oss?style=flat-square)

[Alibaba Cloud OSS](https://www.aliyun.com/product/oss) storage for Laravel, built on [overtrue/flysystem-oss](https://github.com/overtrue/flysystem-oss).

[![Sponsor me](https://github.com/overtrue/overtrue/blob/master/sponsor-me-button-s.svg?raw=true)](https://github.com/sponsors/overtrue)

## Requirements

- PHP `^8.3`
- Laravel `^12.0` or `^13.0`

## Installation

```shell
composer require overtrue/laravel-filesystem-oss
```

The package auto-registers `Overtrue\LaravelFilesystem\Oss\OssStorageServiceProvider` via Laravel package discovery.

## Configuration

Add an `oss` disk to `config/filesystems.php`:

```php
<?php

return [
    'disks' => [
        'oss' => [
            'driver' => 'oss',

            'access_key_id' => env('OSS_ACCESS_KEY_ID'),
            'access_key_secret' => env('OSS_ACCESS_KEY_SECRET'),
            'bucket' => env('OSS_BUCKET'),
            'region' => env('OSS_REGION', 'cn-hangzhou'),

            // Optional: custom endpoint or internal endpoint
            'endpoint' => env('OSS_ENDPOINT'),
            'internal' => env('OSS_INTERNAL', false),

            // Optional: STS session token
            'security_token' => env('OSS_SECURITY_TOKEN'),

            // Optional: CDN or custom domain (recommended for public URLs)
            'domain' => env('OSS_DOMAIN'),
            'cdn_domain' => env('OSS_CDN_DOMAIN'),

            // Optional: CNAME mode
            'cname' => env('OSS_CNAME', false),

            // Optional: global path prefix
            'prefix' => env('OSS_PREFIX'),
            'root' => env('OSS_ROOT'),

            'schema' => env('OSS_SCHEMA', 'https'),
            'use_path_style' => env('OSS_USE_PATH_STYLE', false),
            'read_from_cdn' => env('OSS_READ_FROM_CDN', false),
        ],
    ],
];
```

Legacy aliases `access_key`, `secret_key`, `is_cname`, `use_internal_endpoint`, `cdn_domain`, and `root` are normalized by the upstream adapter.

`root` and `prefix` on the disk are merged into the Flysystem adapter prefix so object keys, `url()`, and `temporaryUrl()` stay consistent.

## Usage

```php
use Illuminate\Support\Facades\Storage;

$disk = Storage::disk('oss');

// Write & read
$disk->put('avatars/user.png', $binary);
$contents = $disk->get('avatars/user.png');

// Public URL (uses CDN/custom domain when configured)
$url = $disk->url('avatars/user.png');

// Signed temporary URL
$signed = $disk->temporaryUrl('avatars/user.png', now()->addMinutes(30));

// Image processing via x-oss-process
$thumb = $disk->temporaryUrl('photos/cat.jpg', now()->addHour(), [
    'x-oss-process' => 'image/resize,w_200',
]);

// Access the underlying Flysystem adapter or OSS SDK client
/** @var \Overtrue\Flysystem\Oss\OssAdapter $adapter */
$adapter = $disk->getAdapter();
$client = $adapter->getClient();
```

See the [Flysystem API](https://flysystem.thephpleague.com/docs/) and [overtrue/flysystem-oss](https://github.com/overtrue/flysystem-oss) for adapter capabilities such as checksums and visibility.

## Development

```shell
composer install
composer check-style
composer test
composer audit
```

## License

MIT