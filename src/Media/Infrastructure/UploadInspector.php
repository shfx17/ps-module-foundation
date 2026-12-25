<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Infrastructure;

use Shfx17\PsModule\Foundation\Media\Domain\Dimensions;
use Shfx17\PsModule\Foundation\Media\Domain\ImageFormat;
use Shfx17\PsModule\Foundation\Media\Domain\ImageRejected;
use Shfx17\PsModule\Foundation\Media\Domain\ImageSlot;
use Shfx17\PsModule\Foundation\Media\Domain\RejectionReason;
use Shfx17\PsModule\Foundation\Media\Domain\SourceImage;

/**
 * Turns an entry of $_FILES into a verified image. The client-supplied name and MIME type are ignored.
 */
final class UploadInspector
{
    /** @var \Closure(string): bool */
    private readonly \Closure $isUploadedFile;

    /**
     * @param (\Closure(string): bool)|null $isUploadedFile
     */
    public function __construct(?\Closure $isUploadedFile = null)
    {
        $this->isUploadedFile = $isUploadedFile ?? is_uploaded_file(...);
    }

    /**
     * @param array<string, mixed>|null $file
     *
     * @return SourceImage|null null when no file was sent
     *
     * @throws ImageRejected
     */
    public function inspect(?array $file, ImageSlot $slot): ?SourceImage
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new ImageRejected(RejectionReason::TooLarge);
        }

        $path = $file['tmp_name'] ?? null;

        if ($error !== UPLOAD_ERR_OK || !is_string($path) || !($this->isUploadedFile)($path)) {
            throw new ImageRejected(RejectionReason::UploadFailed);
        }

        if (filesize($path) > $slot->maxBytes) {
            throw new ImageRejected(RejectionReason::TooLarge);
        }

        $format = ImageFormat::fromMimeType((string) mime_content_type($path));
        $size = $format === null ? false : @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw new ImageRejected(RejectionReason::UnsupportedFormat);
        }

        $dimensions = new Dimensions($size[0], $size[1]);

        // Checked before decoding: a tiny file can expand to gigabytes of pixels.
        if ($dimensions->pixels() > $slot->maxPixels) {
            throw new ImageRejected(RejectionReason::TooLarge);
        }

        $rotation = $format === ImageFormat::Jpeg ? $this->rotationOf($path) : 0;

        return new SourceImage($path, $rotation % 180 === 0 ? $dimensions : $dimensions->rotated(), $rotation);
    }

    private function rotationOf(string $path): int
    {
        if (!function_exists('exif_read_data')) {
            return 0;
        }

        $exif = @exif_read_data($path);

        return match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
    }
}
