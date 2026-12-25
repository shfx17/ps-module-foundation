<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Ordering\Domain;

interface PositionStore
{
    /**
     * @return array<int, int> positions indexed by entity id
     */
    public function all(): array;

    public function highest(): ?int;

    /**
     * @param array<int, int> $positions positions indexed by entity id
     */
    public function save(array $positions): void;
}
