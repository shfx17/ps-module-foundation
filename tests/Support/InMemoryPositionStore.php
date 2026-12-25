<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Support;

use Shfx17\PsModule\Foundation\Ordering\Domain\PositionStore;

final class InMemoryPositionStore implements PositionStore
{
    /** @var array<int, int> */
    public array $lastSaved = [];

    /**
     * @param array<int, int> $positions
     */
    public function __construct(public array $positions = []) {}

    public function all(): array
    {
        return $this->positions;
    }

    public function highest(): ?int
    {
        return $this->positions === [] ? null : max($this->positions);
    }

    public function save(array $positions): void
    {
        $this->lastSaved = $positions;
        $this->positions = array_replace($this->positions, $positions);
    }
}
