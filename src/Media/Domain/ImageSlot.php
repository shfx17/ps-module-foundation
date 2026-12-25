<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;

/**
 * A place for one image of an entity, for example "cover", and the rules it has to follow.
 */
final class ImageSlot
{
    /**
     * @param non-empty-list<ImageFormat> $formats formats to generate, the first one is used for previews
     */
    public function __construct(
        public readonly string $name,
        public readonly array $formats = [ImageFormat::Webp, ImageFormat::Jpeg],
        public readonly ?int $maxWidth = null,
        public readonly ?int $maxHeight = null,
        public readonly int $maxBytes = 8_388_608,
        public readonly int $maxPixels = 40_000_000,
    ) {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1) {
            throw new InvalidDefinition(sprintf('"%s" is not a valid image slot name.', $name));
        }

        if (min($maxWidth ?? 1, $maxHeight ?? 1, $maxBytes, $maxPixels) < 1) {
            throw new InvalidDefinition(sprintf('Limits of image slot "%s" must be positive.', $name));
        }
    }

    public function fileName(int $entityId, ImageFormat $format): string
    {
        return $entityId . '_' . $this->name . '.' . $format->value;
    }
}
