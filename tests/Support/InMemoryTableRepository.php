<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Support;

use Shfx17\PsModule\Foundation\Install\Domain\TableDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TableRepository;

final class InMemoryTableRepository implements TableRepository
{
    /**
     * @param list<string> $names
     */
    public function __construct(public array $names = []) {}

    public function exists(string $name): bool
    {
        return in_array($name, $this->names, true);
    }

    public function create(TableDefinition $table): void
    {
        $this->names[] = $table->name;
    }

    public function drop(string $name): void
    {
        $this->names = array_values(array_diff($this->names, [$name]));
    }
}
