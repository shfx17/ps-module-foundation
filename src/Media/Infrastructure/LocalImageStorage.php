<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Infrastructure;

use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Media\Domain\ImageStorage;

final class LocalImageStorage implements ImageStorage
{
    private readonly string $directory;
    private readonly string $baseUrl;

    public function __construct(string $directory, string $baseUrl)
    {
        $this->directory = rtrim($directory, '/') . '/';
        $this->baseUrl = rtrim($baseUrl, '/') . '/';
    }

    public function put(string $fileName, string $contents): void
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0o755, true) && !is_dir($this->directory)) {
            throw new PersistenceFailed(sprintf('Directory "%s" could not be created.', $this->directory));
        }

        // Written aside and renamed, so that visitors never receive half of a file.
        $temporary = $this->directory . '.' . bin2hex(random_bytes(8)) . '.tmp';

        if (@file_put_contents($temporary, $contents) !== strlen($contents) || !@rename($temporary, $this->directory . $fileName)) {
            @unlink($temporary);

            throw new PersistenceFailed(sprintf('File "%s" could not be written.', $fileName));
        }
    }

    public function delete(string $fileName): void
    {
        $path = $this->directory . $fileName;

        if (is_file($path) && !@unlink($path)) {
            throw new PersistenceFailed(sprintf('File "%s" could not be deleted.', $fileName));
        }
    }

    public function url(string $fileName): ?string
    {
        $modifiedAt = @filemtime($this->directory . $fileName);

        // The version makes browsers and CDNs drop the previous image after it is replaced.
        return $modifiedAt === false ? null : $this->baseUrl . $fileName . '?v=' . $modifiedAt;
    }
}
