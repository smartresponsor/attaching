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
            $contents = file_get_contents($root.'/'.$file);
            self::assertIsString($contents);
            $manifest = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($manifest);
            self::assertIsArray($manifest['autoload'] ?? null);
            self::assertIsArray($manifest['autoload']['psr-4'] ?? null);
            $loader = new ClassLoader();
            foreach ($manifest['autoload']['psr-4'] as $prefix => $paths) {
                self::assertIsString($prefix);
                $resolved = [];
                foreach (is_array($paths) ? $paths : [$paths] as $path) {
                    self::assertIsString($path);
                    $resolved[] = $root.'/'.$path;
                }
                $loader->addPsr4($prefix, $resolved);
            }

            self::assertFalse($loader->findFile(\App\Kernel::class));
            self::assertNotFalse($loader->findFile(\App\Attaching\AttachingBundle::class));
        }

        self::assertFileExists($root.'/app/Kernel.php');
        foreach (['bin/console', 'public/index.php'] as $entry) {
            $contents = file_get_contents($root.'/'.$entry);
            self::assertIsString($contents);
            self::assertStringContainsString("'/app/Kernel.php'", $contents);
        }
    }
}
