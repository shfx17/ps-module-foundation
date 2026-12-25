<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Support;

use Shfx17\PsModule\Foundation\Install\Domain\TabDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TabRepository;

final class InMemoryTabRepository implements TabRepository
{
    /**
     * @param array<string, string> $owners module names indexed by tab class name
     */
    public function __construct(public array $owners = []) {}

    public function ownerOf(string $className): ?string
    {
        return $this->owners[$className] ?? null;
    }

    public function add(TabDefinition $tab, string $moduleName): void
    {
        $this->owners[$tab->className] = $moduleName;
    }

    public function remove(string $className): void
    {
        unset($this->owners[$className]);
    }
}
