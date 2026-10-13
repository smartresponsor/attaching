<?php

declare(strict_types=1);

namespace App\Attaching\Tests\Unit\Service\Storage\Attachment;

use App\Attaching\Exception\Storage\Attachment\AttachmentStorageException;
use App\Attaching\Service\Storage\Attachment\AttachmentLocalStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AttachmentLocalStorageTest extends TestCase
{
    public function testItResolvesAComponentGeneratedRelativePathInsideTheStorageRoot(): void
    {
        $storage = new AttachmentLocalStorage('C:\\storage\\attachment');

        self::assertSame(
            'C:\\storage\\attachment'.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.'2026'.DIRECTORY_SEPARATOR.'09'.DIRECTORY_SEPARATOR.'file.png',
            $storage->resolveAbsolutePath('media/2026/09/file.png'),
        );
    }

    public function testItReadsAttachmentBytesWithoutTextModeConversion(): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'attaching-binary-'.bin2hex(random_bytes(8));
        mkdir($root);
        $file = $root.DIRECTORY_SEPARATOR.'payload.bin';
        $payload = "\x00\x0D\x0A\xFF";
        file_put_contents($file, $payload);

        try {
            $stream = (new AttachmentLocalStorage($root))->readStream('payload.bin');

            try {
                self::assertSame($payload, stream_get_contents($stream));
            } finally {
                fclose($stream);
            }
        } finally {
            unlink($file);
            rmdir($root);
        }
    }

    public function testItRejectsMissingFileWithStorageException(): void
    {
        $storage = new AttachmentLocalStorage(sys_get_temp_dir());

        $this->expectException(AttachmentStorageException::class);
        $storage->readStream('missing-'.bin2hex(random_bytes(8)).'.bin');
    }

    public function testItRejectsSymlinkedStorageDescendants(): void
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            self::markTestSkipped('Windows symlink permissions vary; this regression is exercised on Unix CI.');
        }

        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'attaching-root-'.bin2hex(random_bytes(8));
        $outside = sys_get_temp_dir().DIRECTORY_SEPARATOR.'attaching-outside-'.bin2hex(random_bytes(8));
        mkdir($root);
        mkdir($outside);
        $link = $root.DIRECTORY_SEPARATOR.'linked';

        try {
            if (!@symlink($outside, $link)) {
                self::markTestSkipped('Creating directory symlinks is not permitted on this runtime.');
            }

            $storage = new AttachmentLocalStorage($root);
            $this->expectException(AttachmentStorageException::class);
            $storage->resolveAbsolutePath('linked/attachment.bin');
        } finally {
            if (is_link($link)) {
                unlink($link);
            }
            rmdir($outside);
            rmdir($root);
        }
    }

    #[DataProvider('unsafePathProvider')]
    public function testItRejectsPathsThatCanEscapeOrBypassTheStorageRoot(string $path): void
    {
        $storage = new AttachmentLocalStorage('C:\\storage\\attachment');

        $this->expectException(AttachmentStorageException::class);
        $storage->resolveAbsolutePath($path);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsafePathProvider(): iterable
    {
        yield 'parent traversal with slash' => ['../outside.txt'];
        yield 'nested parent traversal' => ['media/../../outside.txt'];
        yield 'parent traversal with backslash' => ['media\\..\\outside.txt'];
        yield 'unix absolute path' => ['/etc/passwd'];
        yield 'windows absolute path' => ['C:\\outside.txt'];
        yield 'windows drive-relative path' => ['C:outside.txt'];
        yield 'windows alternate data stream' => ['media/file.txt:stream'];
        yield 'empty segment' => ['media//file.png'];
        yield 'current directory segment' => ['media/./file.png'];
        yield 'null byte' => ["media/file.png\0.txt"];
        yield 'empty path' => [''];
    }
}
