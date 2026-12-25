<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;

final class TableDefinition
{
    /**
     * @param string $name table name without the shop prefix
     * @param non-empty-list<string> $definitions columns and keys, as written in CREATE TABLE
     */
    public function __construct(
        public readonly string $name,
        public readonly array $definitions,
    ) {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1) {
            throw new InvalidDefinition(sprintf('"%s" is not a valid table name.', $name));
        }
    }
}
