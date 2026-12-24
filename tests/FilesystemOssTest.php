<?php

namespace Overtrue\LaravelFilesystem\Oss\Tests;

use AlibabaCloud\Oss\V2\Client;
use AlibabaCloud\Oss\V2\Models;
use DateTimeImmutable;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Overtrue\Flysystem\Oss\Contracts\OssClientContract;
use Overtrue\Flysystem\Oss\OssAdapter;
use Overtrue\LaravelFilesystem\Oss\OssStorageServiceProvider;
use ReflectionProperty;

class FilesystemOssTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function baseDiskConfig(array $overrides = []): array
    {
        return array_merge([
            'driver' => 'oss',
            'access_key' => 'dummy-access-key',
            'secret_key' => 'dummy-secret-key',
            'bucket' => 'dummy-bucket',
            'region' => 'cn-hangzhou',
        ], $overrides);
    }

    private function configureDisk(array $overrides = []): FilesystemAdapter
    {
        config()->set('filesystems.disks.oss', $this->baseDiskConfig($overrides));

        $disk = Storage::disk('oss');

        $this->assertInstanceOf(FilesystemAdapter::class, $disk);

        return $disk;
    }

    public function test_service_provider_is_auto_discoverable(): void
    {
        /** @var array<string, mixed> $composer */
        $composer = json_decode((string) file_get_contents(dirname(__DIR__).'/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertContains(
            OssStorageServiceProvider::class,
            $composer['extra']['laravel']['providers'] ?? []
        );
    }

    public function test_it_registers_oss_filesystem_driver(): void
    {
        $disk = $this->configureDisk();

        $this->assertInstanceOf(OssAdapter::class, $disk->getAdapter());
    }

    public function test_it_propagates_normalized_configuration_to_the_adapter(): void
    {
        $config = $this->baseDiskConfig([
            'endpoint' => 'https://oss-cn-shanghai.aliyuncs.com',
            'domain' => 'cdn.example.com',
            'is_cname' => true,
            'root' => 'uploads',
            'security_token' => 'session-token',
        ]);

        config()->set('filesystems.disks.oss', $config);

        $disk = Storage::disk('oss');

        $expectedDiskConfig = $config;
        unset($expectedDiskConfig['root']);
        unset($expectedDiskConfig['prefix']);

        $diskConfig = $disk->getConfig();
        unset($diskConfig['directory_separator']);

        $this->assertSame($expectedDiskConfig, $diskConfig);

        /** @var OssAdapter $adapter */
        $adapter = $disk->getAdapter();
        $normalized = $adapter->getConfig();

        $this->assertSame('dummy-access-key', $normalized['access_key_id']);
        $this->assertSame('dummy-secret-key', $normalized['access_key_secret']);
        $this->assertSame('dummy-bucket', $normalized['bucket']);
        $this->assertSame('cn-hangzhou', $normalized['region']);
        $this->assertSame('https://oss-cn-shanghai.aliyuncs.com', $normalized['endpoint']);
        $this->assertSame('cdn.example.com', $normalized['domain']);
        $this->assertTrue($normalized['cname']);
        $this->assertArrayNotHasKey('root', $disk->getConfig());
        $this->assertSame('uploads', $normalized['prefix']);
        $this->assertSame('session-token', $normalized['security_token']);
    }

    public function test_it_generates_public_urls_without_network_calls(): void
    {
        $disk = $this->configureDisk([
            'domain' => 'cdn.example.com',
            'prefix' => 'media',
        ]);

        $url = $disk->url('avatars/user.png');

        $this->assertSame(
            'https://cdn.example.com/media/avatars/user.png',
            $url
        );
    }

    public function test_it_delegates_temporary_url_generation_to_the_adapter(): void
    {
        $disk = $this->configureDisk();

        $client = Mockery::mock(OssClientContract::class);
        $client->shouldReceive('presign')->once()->with(
            Mockery::on(function (Models\GetObjectRequest $request): bool {
                return $request->process === 'image/resize,w_100';
            }),
            Mockery::type('array')
        )->andReturn(new Models\PresignResult(url: 'https://signed.example.com/object'));

        $this->injectOssClient($disk->getAdapter(), $client);

        $expiresAt = new DateTimeImmutable('+30 minutes');

        $this->assertSame(
            'https://signed.example.com/object',
            $disk->temporaryUrl('photos/cat.jpg', $expiresAt, [
                'x-oss-process' => 'image/resize,w_100',
            ])
        );
    }

    public function test_it_delegates_read_and_write_operations_to_the_adapter(): void
    {
        $disk = $this->configureDisk(['root' => 'uploads']);

        $client = Mockery::mock(OssClientContract::class);
        $client->shouldReceive('putObject')->once()->with(
            Mockery::on(function (Models\PutObjectRequest $request): bool {
                return $request->bucket === 'dummy-bucket'
                    && $request->key === 'uploads/hello.txt';
            }),
            Mockery::any()
        )->andReturn(new Models\PutObjectResult);

        $client->shouldReceive('getObject')->once()->with(
            Mockery::on(function (Models\GetObjectRequest $request): bool {
                return $request->bucket === 'dummy-bucket'
                    && $request->key === 'uploads/hello.txt';
            })
        )->andReturn(new Models\GetObjectResult(body: Utils::streamFor('hello-oss')));

        $this->injectOssClient($disk->getAdapter(), $client);

        $disk->put('hello.txt', 'hello-oss');
        $this->assertSame('hello-oss', $disk->get('hello.txt'));
    }

    public function test_it_exposes_the_underlying_sdk_client(): void
    {
        $disk = $this->configureDisk();

        /** @var OssAdapter $adapter */
        $adapter = $disk->getAdapter();

        $this->assertInstanceOf(Client::class, $adapter->getClient());
        $this->assertSame('dummy-bucket', $adapter->getBucket());
    }

    private function injectOssClient(OssAdapter $adapter, OssClientContract $client): void
    {
        $property = new ReflectionProperty(OssAdapter::class, 'client');
        $property->setAccessible(true);
        $property->setValue($adapter, $client);
    }
}
