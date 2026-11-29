<?php

declare(strict_types=1);

namespace App\Attaching\Tests\Integration;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\TestCase;

final class StandaloneKernelIsolationTest extends TestCase
{
    public function testStandaloneKernelIsNotExportedToConsumers(): void
    {
        $root = dirname(__DIR__, 2);
        foreach (['composer.json', 'composer.prod.json'] as $file) {
            $manifest = json_decode(file_get_contents($root.'/'.$file), true, 512, JSON_THROW_ON_ERROR);
            $loader = new ClassLoader();
            foreach ($manifest['autoload']['psr-4'] as $prefix => $paths) {
                $loader->addPsr4($prefix, array_map(static fn (string $path): string => $root.'/'.$path, (array) $paths));
            }

            self::assertFalse($loader->findFile(\App\Kernel::class));
            self::assertNotFalse($loader->findFile(\App\Attaching\AttachingBundle::class));
        }

        self::assertFileExists($root.'/app/Kernel.php');
        foreach (['bin/console', 'public/index.php'] as $entry) {
            self::assertStringContainsString("'/app/Kernel.php'", file_get_contents($root.'/'.$entry));
        }
    }
}
