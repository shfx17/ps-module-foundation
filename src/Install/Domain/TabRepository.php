<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

interface TabRepository
{
    /**
     * @return string|null name of the owning module, '' for core tabs, null when the tab does not exist
     */
    public function ownerOf(string $className): ?string;

    public function add(TabDefinition $tab, string $moduleName): void;

    public function remove(string $className): void;
}
