<?php

declare(strict_types=1);

namespace MacPaw\ComposerAuthenticatedRepositoryPlugin\Tests;

use Composer\IO\IOInterface;
use PHPUnit\Framework\TestCase;
use MacPaw\ComposerAuthenticatedRepositoryPlugin\Repository\AuthenticatedHttpDownloader;

class AuthenticatedRepositoryTest extends TestCase
{
    public function testAuthenticatedHttpDownloaderCreation(): void
    {
        $mockDownloader = $this->createMock(\Composer\Util\HttpDownloader::class);

        $downloader = new AuthenticatedHttpDownloader(
            $mockDownloader,
            'test-token',
            ['username', 'password'],
            [
                [
                    'url' => 'https://api.github.com',
                    'name' => 'some-repo',
                    'owner' => 'some-org',
                ],
            ],
            $this->createMock(IOInterface::class),
        );

        $this->assertInstanceOf(AuthenticatedHttpDownloader::class, $downloader);
    }

    public function testGitHubUrlDetection(): void
    {
        $mockDownloader = $this->createMock(\Composer\Util\HttpDownloader::class);

        $downloader = new AuthenticatedHttpDownloader(
            $mockDownloader,
            'test-token',
            null,
            [
                [
                    'url' => 'https://api.github.com',
                    'name' => 'some-repo',
                    'owner' => 'some-org',
                ],
            ],
            $this->createMock(IOInterface::class),
        );

        // Test GitHub URL detection using reflection
        $reflection = new \ReflectionClass($downloader);
        $method = $reflection->getMethod('isGitHubUrl');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($downloader, 'https://api.github.com/repos/test'));
        $this->assertTrue($method->invoke($downloader, 'https://github.com/test/repo'));
        $this->assertFalse($method->invoke($downloader, 'https://example.com/test'));
    }

    public function testAuthenticationHeaders(): void
    {
        $mockDownloader = $this->createMock(\Composer\Util\HttpDownloader::class);

        $downloader = new AuthenticatedHttpDownloader(
            $mockDownloader,
            'test-token',
            ['username', 'password'],
            [
                [
                    'url' => 'https://api.github.com',
                    'name' => 'some-repo',
                    'owner' => 'some-org',
                ],
            ],
            $this->createMock(IOInterface::class),
        );

        // Test authentication headers using reflection
        $reflection = new \ReflectionClass($downloader);
        $method = $reflection->getMethod('addAuthenticationHeaders');
        $method->setAccessible(true);

        $options = [];
        /** @var array<string, string|int|array{http: array{header: string[]}}> $result */
        $result = $method->invoke(
            $downloader,
            'https://api.github.com/repos/some-org/some-repo/release/some-release/release.zip',
            $options,
        );

        $this->assertArrayHasKey('http', $result);
        // @phpstan-ignore-next-line
        $this->assertArrayHasKey('header', $result['http']);
        $this->assertIsArray($result['http']);
        // @phpstan-ignore-next-line
        $this->assertContains('Authorization: token test-token', $result['http']['header']);
        // @phpstan-ignore-next-line
        $this->assertContains('Authorization: Basic ' . base64_encode('user:pass'), $result['http']['header']);
    }
}
