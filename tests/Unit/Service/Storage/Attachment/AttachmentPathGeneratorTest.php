<?php

declare(strict_types=1);

namespace App\Attaching\Tests\Unit\Service\Storage\Attachment;

use App\Attaching\Enum\Classification\Attachment\AttachmentType;
use App\Attaching\Service\Storage\Attachment\AttachmentPathGenerator;
use PHPUnit\Framework\TestCase;

final class AttachmentPathGeneratorTest extends TestCase
{
    public function testItBuildsATypeScopedStoragePath(): void
    {
        $generator = new AttachmentPathGenerator();
        $path = $generator->generate(AttachmentType::Media, str_repeat('a', 64), 'png');

        self::assertStringStartsWith('media/', $path);
        self::assertStringEndsWith('.png', $path);
        self::assertMatchesRegularExpression('#\Amedia/\d{4}/\d{2}/\d{2}/[a-f0-9]{16}-a{12}\.png\z#', $path);
        self::assertStringNotContainsString('..', $path);
    }

    public function testUnsafeExtensionOrChecksumDoesNotEscapeTheDatedDirectory(): void
    {
        $generator = new AttachmentPathGenerator();

        foreach (['png/../../secret', '..', '.png', 'png.php', str_repeat('a', 17), "png\n", "png\r\n", "png\t", "PNG\n"] as $extension) {
            try {
                $generator->generate(AttachmentType::Document, str_repeat('b', 64), $extension);
                self::fail('Expected an unsafe extension to be rejected.');
            } catch (\InvalidArgumentException $exception) {
                self::assertSame('Attachment extension must contain only letters and digits.', $exception->getMessage());
            }
        }

        try {
            $generator->generate(AttachmentType::Media, '../../secret-path', 'png');
            self::fail('Expected an unsafe checksum to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('Attachment checksum prefix must be 12 hexadecimal characters.', $exception->getMessage());
        }

        $withoutExtension = $generator->generate(AttachmentType::Media, str_repeat('c', 64), '');
        self::assertMatchesRegularExpression('#\Amedia/\d{4}/\d{2}/\d{2}/[a-f0-9]{16}-c{12}\z#', $withoutExtension);

        $nullExtension = $generator->generate(AttachmentType::Media, str_repeat('d', 64), null);
        self::assertMatchesRegularExpression('#\Amedia/\d{4}/\d{2}/\d{2}/[a-f0-9]{16}-d{12}\z#', $nullExtension);

        foreach (['png', 'PNG', 'p12'] as $extension) {
            $path = $generator->generate(AttachmentType::Document, str_repeat('e', 64), $extension);
            self::assertMatchesRegularExpression('#\Adocument/\d{4}/\d{2}/\d{2}/[a-f0-9]{16}-e{12}\.'.preg_quote($extension, '#').'\z#', $path);
        }
    }
}
