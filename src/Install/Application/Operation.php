<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Application;

/**
 * One reversible change made to the shop during installation.
 */
interface Operation
{
    public function describe(): string;

    /**
     * @return bool false when the shop already was in the desired state, so there is nothing to roll back
     */
    public function execute(): bool;

    /**
     * Must be safe to call when the change is not present.
     */
    public function undo(): void;
}
