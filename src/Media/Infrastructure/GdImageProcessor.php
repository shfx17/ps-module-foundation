<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Infrastructure;

use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Media\Domain\Dimensions;
use Shfx17\PsModule\Foundation\Media\Domain\ImageFormat;
use Shfx17\PsModule\Foundation\Media\Domain\ImageProcessor;
use Shfx17\PsModule\Foundation\Media\Domain\SourceImage;

/**
 * Decodes and resizes the source once, then encodes it to every requested format.
 *
 * \ImageManager is not used on purpose: it decodes the file again for each format, and
 * PrestaShop 8.0 may write PNG data to other files depending on the shop's image settings.
 */
final class GdImageProcessor implements ImageProcessor
{
    public function __construct(
        private readonly int $jpegQuality = 90,
        private readonly int $webpQuality = 80,
        private readonly int $pngCompression = 7,
    ) {}

    public function process(SourceImage $image, Dimensions $target, array $formats): array
    {
        $resized = $this->resize($this->decode($image), $target);
        $encoded = [];

        foreach ($formats as $format) {
            $encoded[$format->value] = $this->encode($format->supportsAlpha() ? $resized : $this->flatten($resized), $format);
        }

        return $encoded;
    }

    private function decode(SourceImage $image): \GdImage
    {
        $source = @imagecreatefromstring((string) file_get_contents($image->path));

        if ($source === false) {
            throw new PersistenceFailed('The image could not be decoded.');
        }

        if ($image->rotation === 0) {
            return $source;
        }

        $rotated = imagerotate($source, $image->rotation, 0);

        return $rotated === false ? throw new PersistenceFailed('The image could not be rotated.') : $rotated;
    }

    private function resize(\GdImage $source, Dimensions $target): \GdImage
    {
        $canvas = $this->canvas($target->width, $target->height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $target->width,
            $target->height,
            imagesx($source),
            imagesy($source),
        );

        return $canvas;
    }

    /**
     * Puts the image on a white background, for formats without transparency.
     */
    private function flatten(\GdImage $image): \GdImage
    {
        $canvas = $this->canvas(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $canvas;
    }

    private function canvas(int $width, int $height): \GdImage
    {
        return imagecreatetruecolor(max(1, $width), max(1, $height))
            ?: throw new PersistenceFailed('Not enough memory to process the image.');
    }

    private function encode(\GdImage $image, ImageFormat $format): string
    {
        ob_start();

        try {
            $succeeded = match ($format) {
                ImageFormat::Jpeg => imagejpeg($image, null, $this->jpegQuality),
                ImageFormat::Png => imagepng($image, null, $this->pngCompression),
                ImageFormat::Webp => function_exists('imagewebp') && imagewebp($image, null, $this->webpQuality),
                ImageFormat::Gif => imagegif($image),
            };
        } finally {
            $contents = (string) ob_get_clean();
        }

        if (!$succeeded || $contents === '') {
            throw new PersistenceFailed(sprintf('The image could not be saved as %s.', $format->value));
        }

        return $contents;
    }
}
