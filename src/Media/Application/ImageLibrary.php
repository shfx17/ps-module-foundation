<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Application;

use Shfx17\PsModule\Foundation\Media\Domain\ImageFormat;
use Shfx17\PsModule\Foundation\Media\Domain\ImageProcessor;
use Shfx17\PsModule\Foundation\Media\Domain\ImageSlot;
use Shfx17\PsModule\Foundation\Media\Domain\ImageStorage;
use Shfx17\PsModule\Foundation\Media\Domain\SourceImage;

final class ImageLibrary
{
    public function __construct(
        private readonly ImageProcessor $processor,
        private readonly ImageStorage $storage,
    ) {}

    /**
     * All formats are generated before the first file is written,
     * so an image that cannot be processed leaves the previous one intact.
     */
    public function store(ImageSlot $slot, int $entityId, SourceImage $image): void
    {
        $target = $image->dimensions->fitWithin($slot->maxWidth, $slot->maxHeight);

        foreach ($this->processor->process($image, $target, $slot->formats) as $format => $contents) {
            $this->storage->put($slot->fileName($entityId, ImageFormat::from($format)), $contents);
        }
    }

    /**
     * Every known format is removed, including those the slot no longer generates.
     */
    public function delete(ImageSlot $slot, int $entityId): void
    {
        foreach (ImageFormat::cases() as $format) {
            $this->storage->delete($slot->fileName($entityId, $format));
        }
    }

    /**
     * @param ImageFormat|null $format defaults to the first format of the slot
     */
    public function url(ImageSlot $slot, int $entityId, ?ImageFormat $format = null): ?string
    {
        return $this->storage->url($slot->fileName($entityId, $format ?? $slot->formats[0]));
    }
}
