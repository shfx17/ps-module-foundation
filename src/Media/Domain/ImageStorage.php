<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

interface ImageStorage
{
    public function put(string $fileName, string $contents): void;

    public function delete(string $fileName): void;

    /**
     * @return string|null null when the file does not exist
     */
    public function url(string $fileName): ?string;
}
