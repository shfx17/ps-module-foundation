<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

/**
 * An uploaded file that has been verified to be a supported image.
 */
final class SourceImage
{
    /**
     * @param Dimensions $dimensions as displayed, with the rotation applied
     * @param int $rotation degrees, counter-clockwise, needed to display the image upright
     */
    public function __construct(
        public readonly string $path,
        public readonly Dimensions $dimensions,
        public readonly int $rotation = 0,
    ) {}
}
