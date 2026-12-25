<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Media;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Media\Domain\Dimensions;

final class DimensionsTest extends TestCase
{
    /**
     * @return iterable<string, array{array{int, int}, array{int|null, int|null}, array{int, int}}>
     */
    public static function sizes(): iterable
    {
        yield 'no limits' => [[800, 600], [null, null], [800, 600]];
        yield 'width' => [[800, 600], [400, null], [400, 300]];
        yield 'height' => [[800, 600], [null, 300], [400, 300]];
        yield 'the stricter limit wins' => [[800, 600], [400, 100], [133, 100]];
        yield 'never scaled up' => [[80, 60], [400, 400], [80, 60]];
        yield 'never below one pixel' => [[2000, 1], [100, null], [100, 1]];
    }

    /**
     * @param array{int, int} $source
     * @param array{int|null, int|null} $limits
     * @param array{int, int} $expected
     */
    #[DataProvider('sizes')]
    public function testFitWithin(array $source, array $limits, array $expected): void
    {
        $result = (new Dimensions(...$source))->fitWithin(...$limits);

        self::assertSame($expected, [$result->width, $result->height]);
    }
}
