<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Ordering\Application;

use Shfx17\PsModule\Foundation\Ordering\Domain\PositionStore;
use Shfx17\PsModule\Foundation\Ordering\Domain\Sequence;

final class PositionManager
{
    public function __construct(private readonly PositionStore $store) {}

    public function next(): int
    {
        $highest = $this->store->highest();

        return $highest === null ? 0 : $highest + 1;
    }

    /**
     * @param int ...$visibleIds ids in the order the user arranged them
     */
    public function rearrange(int ...$visibleIds): void
    {
        $current = $this->store->all();
        $this->store->save(Sequence::fromPositions($current)->rearrange(...$visibleIds)->changesFrom($current));
    }

    /**
     * Closes gaps left by deleted entities and resolves duplicates.
     */
    public function compact(): void
    {
        $this->rearrange();
    }
}
