<?php

declare(strict_types=1);

namespace App\Attaching\Service\Storage\Attachment;

use App\Attaching\Enum\Classification\Attachment\AttachmentType;
use App\Attaching\ServiceInterface\Storage\Attachment\AttachmentPathGeneratorInterface;

final class AttachmentPathGenerator implements AttachmentPathGeneratorInterface
{
    public function generate(AttachmentType $type, string $checksum, ?string $extension = null): string
    {
        if (1 !== preg_match('/^[a-f0-9]{12}/', $checksum)) {
            throw new \InvalidArgumentException('Attachment checksum prefix must be 12 hexadecimal characters.');
        }

        $suffix = '';
        if (null !== $extension && '' !== $extension) {
            if (1 !== preg_match('/\A[A-Za-z0-9]{1,16}\z/', $extension)) {
                throw new \InvalidArgumentException('Attachment extension must contain only letters and digits.');
            }

            $suffix = '.'.$extension;
        }

        $now = new \DateTimeImmutable();
        $randomSuffix = bin2hex(random_bytes(8));

        return sprintf(
            '%s/%s/%s/%s/%s-%s%s',
            $type->value,
            $now->format('Y'),
            $now->format('m'),
            $now->format('d'),
            $randomSuffix,
            substr($checksum, 0, 12),
            $suffix,
        );
    }
}
