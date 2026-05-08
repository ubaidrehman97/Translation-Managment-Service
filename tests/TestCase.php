<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->clearLaravelCachesForTesting();

        parent::setUp();
    }

    private function clearLaravelCachesForTesting(): void
    {
        if (env('APP_ENV') !== 'testing') {
            return;
        }

        $projectRoot = dirname(__DIR__);
        $cacheDir = $projectRoot.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache';

        $paths = [
            $cacheDir.DIRECTORY_SEPARATOR.'config.php',
            $cacheDir.DIRECTORY_SEPARATOR.'routes-v7.php',
            $cacheDir.DIRECTORY_SEPARATOR.'routes.php',
            $cacheDir.DIRECTORY_SEPARATOR.'events.php',
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
