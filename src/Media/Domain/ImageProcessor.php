<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

interface ImageProcessor
{
    /**
     * @param non-empty-list<ImageFormat> $formats
     *
     * @return array<string, string> encoded images indexed by format value
     */
    public function process(SourceImage $image, Dimensions $target, array $formats): array;
}
