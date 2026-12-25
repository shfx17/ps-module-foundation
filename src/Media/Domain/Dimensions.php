<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;

final class Dimensions
{
    public function __construct(
        public readonly int $width,
        public readonly int $height,
    ) {
        if ($width < 1 || $height < 1) {
            throw new InvalidDefinition(sprintf('%dx%d are not valid dimensions.', $width, $height));
        }
    }

    /**
     * Scales down proportionally until both limits are met. Never scales up.
     */
    public function fitWithin(?int $maxWidth, ?int $maxHeight): self
    {
        $ratio = min(
            1,
            $maxWidth === null ? 1 : $maxWidth / $this->width,
            $maxHeight === null ? 1 : $maxHeight / $this->height,
        );

        return new self(
            max(1, (int) round($this->width * $ratio)),
            max(1, (int) round($this->height * $ratio)),
        );
    }

    public function rotated(): self
    {
        return new self($this->height, $this->width);
    }

    public function pixels(): int
    {
        return $this->width * $this->height;
    }
}
