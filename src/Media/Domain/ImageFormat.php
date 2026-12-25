<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

enum ImageFormat: string
{
    case Jpeg = 'jpg';
    case Png = 'png';
    case Webp = 'webp';
    case Gif = 'gif';

    public static function fromMimeType(string $mimeType): ?self
    {
        return match ($mimeType) {
            'image/jpeg' => self::Jpeg,
            'image/png' => self::Png,
            'image/webp' => self::Webp,
            'image/gif' => self::Gif,
            default => null,
        };
    }

    public function supportsAlpha(): bool
    {
        return $this === self::Png || $this === self::Webp;
    }
}
