<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Application\Operation;

use Shfx17\PsModule\Foundation\Install\Application\Operation;
use Shfx17\PsModule\Foundation\Install\Domain\TableDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TableRepository;

final class CreateTable implements Operation
{
    public function __construct(
        private readonly TableRepository $tables,
        private readonly TableDefinition $table,
    ) {}

    public function describe(): string
    {
        return sprintf('table "%s"', $this->table->name);
    }

    public function execute(): bool
    {
        if ($this->tables->exists($this->table->name)) {
            return false;
        }

        $this->tables->create($this->table);

        return true;
    }

    public function undo(): void
    {
        $this->tables->drop($this->table->name);
    }
}
