<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Ordering;

use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Ordering\Application\PositionManager;
use Shfx17\PsModule\Foundation\Tests\Support\InMemoryPositionStore;

final class PositionManagerTest extends TestCase
{
    public function testNextPosition(): void
    {
        self::assertSame(0, (new PositionManager(new InMemoryPositionStore()))->next());
        self::assertSame(8, (new PositionManager(new InMemoryPositionStore([1 => 0, 2 => 7])))->next());
    }

    public function testOnlyChangedRowsAreSaved(): void
    {
        $store = new InMemoryPositionStore([10 => 0, 11 => 1, 12 => 2, 13 => 3]);

        (new PositionManager($store))->rearrange(10, 12, 11, 13);

        self::assertSame([12 => 1, 11 => 2], $store->lastSaved);
    }

    public function testRowsOnOtherPagesKeepTheirPlaces(): void
    {
        $store = new InMemoryPositionStore([1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4]);

        // The second page shows entities 3 and 4 only.
        (new PositionManager($store))->rearrange(4, 3);

        self::assertSame([1 => 0, 2 => 1, 3 => 3, 4 => 2, 5 => 4], $store->positions);
    }

    public function testFilteredRowsSwapAmongTheirOwnPlaces(): void
    {
        $store = new InMemoryPositionStore([1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4]);

        (new PositionManager($store))->rearrange(5, 1, 3);

        self::assertSame([1 => 2, 2 => 1, 3 => 4, 4 => 3, 5 => 0], $store->positions);
    }

    public function testGapsAndDuplicatesAreRepaired(): void
    {
        $store = new InMemoryPositionStore([1 => 5, 2 => 5, 3 => 9]);

        (new PositionManager($store))->compact();

        self::assertSame([1 => 0, 2 => 1, 3 => 2], $store->positions);
    }

    public function testUnknownAndRepeatedIdsAreIgnored(): void
    {
        $store = new InMemoryPositionStore([1 => 0, 2 => 1]);

        (new PositionManager($store))->rearrange(2, 99, 2, 1);

        self::assertSame([1 => 1, 2 => 0], $store->positions);
    }
}
