<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Media;

use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Media\Application\ImageLibrary;
use Shfx17\PsModule\Foundation\Media\Domain\Dimensions;
use Shfx17\PsModule\Foundation\Media\Domain\ImageFormat;
use Shfx17\PsModule\Foundation\Media\Domain\ImageRejected;
use Shfx17\PsModule\Foundation\Media\Domain\ImageSlot;
use Shfx17\PsModule\Foundation\Media\Domain\RejectionReason;
use Shfx17\PsModule\Foundation\Media\Domain\SourceImage;
use Shfx17\PsModule\Foundation\Media\Infrastructure\GdImageProcessor;
use Shfx17\PsModule\Foundation\Media\Infrastructure\LocalImageStorage;
use Shfx17\PsModule\Foundation\Media\Infrastructure\UploadInspector;

final class ImageLibraryTest extends TestCase
{
    private string $directory;
    private ImageLibrary $library;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/foundation-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
        $this->library = new ImageLibrary(new GdImageProcessor(), new LocalImageStorage($this->directory . '/img', '/img'));
    }

    protected function tearDown(): void
    {
        foreach ([$this->directory . '/img', $this->directory] as $directory) {
            array_map(unlink(...), array_filter(glob($directory . '/{,.}*', GLOB_BRACE) ?: [], is_file(...)));
            @rmdir($directory);
        }
    }

    public function testStoresEveryFormatWithinTheLimits(): void
    {
        $slot = new ImageSlot('cover', [ImageFormat::Webp, ImageFormat::Jpeg, ImageFormat::Png, ImageFormat::Gif], maxWidth: 100);

        $this->library->store($slot, 7, $this->inspect($this->png(400, 200), $slot));

        foreach (['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'] as $extension => $mimeType) {
            $size = getimagesize($this->directory . '/img/7_cover.' . $extension);
            self::assertIsArray($size);
            self::assertSame([100, 50, $mimeType], [$size[0], $size[1], $size['mime']]);
        }

        self::assertMatchesRegularExpression('#^/img/7_cover\.webp\?v=\d+$#', (string) $this->library->url($slot, 7));
        self::assertCount(4, glob($this->directory . '/img/{,.}[!.]*', GLOB_BRACE) ?: []);
    }

    public function testTransparencyIsKeptOrPutOnWhite(): void
    {
        $slot = new ImageSlot('cover', [ImageFormat::Png, ImageFormat::Jpeg]);
        $this->library->store($slot, 1, $this->inspect($this->png(20, 20, transparent: true), $slot));

        $png = imagecreatefrompng($this->directory . '/img/1_cover.png');
        $jpeg = imagecreatefromjpeg($this->directory . '/img/1_cover.jpg');
        self::assertNotFalse($png);
        self::assertNotFalse($jpeg);
        self::assertSame(127, (imagecolorat($png, 5, 5) >> 24) & 0x7F);
        self::assertGreaterThan(0xFAFAFA, imagecolorat($jpeg, 5, 5) & 0xFFFFFF);
    }

    public function testPhotosAreTurnedUpright(): void
    {
        if (!function_exists('exif_read_data')) {
            self::markTestSkipped('The exif extension is not available.');
        }

        $slot = new ImageSlot('cover', [ImageFormat::Png]);
        $image = $this->inspect($this->rotatedJpeg(), $slot);
        self::assertSame([20, 40], [$image->dimensions->width, $image->dimensions->height]);

        $this->library->store($slot, 1, $image);
        $stored = imagecreatefrompng($this->directory . '/img/1_cover.png');
        self::assertNotFalse($stored);
        self::assertSame([20, 40], [imagesx($stored), imagesy($stored)]);
        // The left, red half of the sensor image is the top of the upright photo.
        self::assertGreaterThan(200, (imagecolorat($stored, 10, 5) >> 16) & 0xFF);
        self::assertLessThan(60, (imagecolorat($stored, 10, 35) >> 16) & 0xFF);
    }

    public function testDeleteRemovesAllFormatsOfOneEntityOnly(): void
    {
        $slot = new ImageSlot('cover', [ImageFormat::Png, ImageFormat::Gif]);
        $image = $this->inspect($this->png(10, 10), $slot);
        $this->library->store($slot, 1, $image);
        $this->library->store($slot, 11, $image);

        $this->library->delete(new ImageSlot('cover', [ImageFormat::Webp]), 1);

        self::assertSame(['11_cover.gif', '11_cover.png'], array_map(basename(...), glob($this->directory . '/img/*') ?: []));
        self::assertNull($this->library->url($slot, 1));
    }

    public function testDamagedFileLeavesThePreviousImageIntact(): void
    {
        $slot = new ImageSlot('cover', [ImageFormat::Png]);
        $this->library->store($slot, 1, $this->inspect($this->png(10, 10), $slot));
        $before = md5_file($this->directory . '/img/1_cover.png');
        file_put_contents($this->directory . '/broken', 'not an image');

        try {
            $this->library->store($slot, 1, new SourceImage($this->directory . '/broken', new Dimensions(1, 1)));
            self::fail('The image should have been refused.');
        } catch (PersistenceFailed) {
            self::assertSame($before, md5_file($this->directory . '/img/1_cover.png'));
        }
    }

    public function testMissingUploadIsNotAnError(): void
    {
        $inspector = new UploadInspector();

        self::assertNull($inspector->inspect(null, new ImageSlot('cover')));
        self::assertNull($inspector->inspect(['error' => UPLOAD_ERR_NO_FILE], new ImageSlot('cover')));
    }

    public function testRejectsUploadsThatBreakTheRules(): void
    {
        $script = $this->directory . '/image.png';
        file_put_contents($script, '<?php echo 1;');
        $png = $this->png(100, 100);
        $sent = static fn(string $path, int $error = UPLOAD_ERR_OK): array => ['tmp_name' => $path, 'error' => $error, 'type' => 'image/png'];

        self::assertSame(RejectionReason::UnsupportedFormat, $this->rejection($sent($script), new ImageSlot('cover')));
        self::assertSame(RejectionReason::TooLarge, $this->rejection($sent($png), new ImageSlot('cover', maxBytes: 10)));
        self::assertSame(RejectionReason::TooLarge, $this->rejection($sent($png), new ImageSlot('cover', maxPixels: 9_999)));
        self::assertSame(RejectionReason::TooLarge, $this->rejection($sent('', UPLOAD_ERR_INI_SIZE), new ImageSlot('cover')));
        self::assertSame(RejectionReason::UploadFailed, $this->rejection($sent('', UPLOAD_ERR_PARTIAL), new ImageSlot('cover')));
        self::assertSame(RejectionReason::UploadFailed, $this->rejection(['tmp_name' => [$png], 'error' => [0]], new ImageSlot('cover')));
        self::assertSame(
            RejectionReason::UploadFailed,
            $this->rejection($sent($png), new ImageSlot('cover'), new UploadInspector()),
            'A path that is not an uploaded file must be refused.',
        );
    }

    /**
     * @param array<string, mixed> $file
     */
    private function rejection(array $file, ImageSlot $slot, ?UploadInspector $inspector = null): ?RejectionReason
    {
        try {
            ($inspector ?? new UploadInspector(static fn(): bool => true))->inspect($file, $slot);
        } catch (ImageRejected $exception) {
            return $exception->reason;
        }

        return null;
    }

    private function inspect(string $path, ImageSlot $slot): SourceImage
    {
        $image = (new UploadInspector(static fn(): bool => true))->inspect(['tmp_name' => $path, 'error' => UPLOAD_ERR_OK], $slot);
        self::assertNotNull($image);

        return $image;
    }

    /**
     * @param int<1, max> $width
     * @param int<1, max> $height
     */
    private function png(int $width, int $height, bool $transparent = false): string
    {
        $path = $this->directory . '/source.png';
        $image = imagecreatetruecolor($width, $height);
        self::assertNotFalse($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 0, 0, 255, $transparent ? 127 : 0));
        imagepng($image, $path);

        return $path;
    }

    /**
     * A 40x20 JPEG, red on the left and black on the right, with EXIF orientation 6.
     */
    private function rotatedJpeg(): string
    {
        $path = $this->directory . '/photo.jpg';
        $image = imagecreatetruecolor(40, 20);
        self::assertNotFalse($image);
        imagefilledrectangle($image, 0, 0, 19, 19, (int) imagecolorallocate($image, 255, 0, 0));
        imagejpeg($image, $path, 100);
        $jpeg = (string) file_get_contents($path);
        $tiff = "II*\0" . pack('V', 8) . pack('v', 1) . pack('vvVvv', 0x0112, 3, 1, 6, 0) . pack('V', 0);
        $segment = "Exif\0\0" . $tiff;
        file_put_contents($path, substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($segment) + 2) . $segment . substr($jpeg, 2));

        return $path;
    }
}
