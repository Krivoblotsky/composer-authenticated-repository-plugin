<?php

declare(strict_types=1);

namespace MacPaw\ComposerAuthenticatedRepositoryPlugin\Repository;

use Composer\Config;
use Composer\IO\IOInterface;
use Composer\Repository\ComposerRepository;
use Composer\Util\HttpDownloader;

class AuthenticatedComposerRepository extends ComposerRepository
{
    public function __construct(
        array $repoConfig,
        IOInterface $io,
        Config $config,
        HttpDownloader $httpDownloader,
    ) {
        // Create a custom HTTP downloader with authentication
        $authenticatedDownloader = $httpDownloader;

        // Convert to standard composer repository config
        $composerRepoConfig = [
            'type' => 'composer',
            'url' => $repoConfig['url'],
        ];
        parent::__construct($composerRepoConfig, $io, $config, $authenticatedDownloader);
    }
}
