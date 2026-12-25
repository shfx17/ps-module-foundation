<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Support;

use Shfx17\PsModule\Foundation\Install\Application\Operation;

final class RecordingOperation implements Operation
{
    /**
     * @param \ArrayObject<int, string> $log
     */
    public function __construct(
        private readonly string $name,
        private readonly \ArrayObject $log,
        private readonly bool $changes = true,
        private readonly bool $failsToExecute = false,
        private readonly bool $failsToUndo = false,
    ) {}

    public function describe(): string
    {
        return $this->name;
    }

    public function execute(): bool
    {
        if ($this->failsToExecute) {
            throw new \RuntimeException('execute failed.');
        }

        $this->log->append('+' . $this->name);

        return $this->changes;
    }

    public function undo(): void
    {
        if ($this->failsToUndo) {
            throw new \RuntimeException('undo failed.');
        }

        $this->log->append('-' . $this->name);
    }
}
