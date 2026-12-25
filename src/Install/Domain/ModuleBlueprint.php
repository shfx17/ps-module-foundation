<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;

/**
 * Everything a module adds to the shop when it is installed.
 */
final class ModuleBlueprint
{
    /**
     * @param list<TableDefinition> $tables
     * @param list<TabDefinition> $tabs parents must be listed before their children
     * @param list<string> $hooks
     */
    public function __construct(
        public readonly array $tables = [],
        public readonly array $tabs = [],
        public readonly array $hooks = [],
    ) {
        self::assertUnique('table', array_map(static fn(TableDefinition $table): string => $table->name, $tables));
        self::assertUnique('tab', array_map(static fn(TabDefinition $tab): string => $tab->className, $tabs));
        self::assertUnique('hook', $hooks);
    }

    /**
     * @param list<string> $names
     */
    private static function assertUnique(string $kind, array $names): void
    {
        foreach (array_count_values(array_map(strtolower(...), $names)) as $name => $count) {
            if ($count > 1) {
                throw new InvalidDefinition(sprintf('The %s "%s" is declared more than once.', $kind, $name));
            }
        }
    }
}
