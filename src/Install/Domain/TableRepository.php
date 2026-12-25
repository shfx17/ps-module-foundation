<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

interface TableRepository
{
    public function exists(string $name): bool;

    public function create(TableDefinition $table): void;

    public function drop(string $name): void;
}
